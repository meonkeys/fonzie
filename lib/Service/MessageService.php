<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Nct\Service;

use DateTimeImmutable;
use OCA\Nct\Model\Attachment;
use OCA\Nct\Model\Conversation;
use OCA\Nct\Model\ConversationGrouper;
use OCA\Nct\Model\Direction;
use OCA\Nct\Model\Message;
use OCA\Nct\Model\PhoneNumber;
use OCP\Lock\ILockingProvider;
use OCP\Lock\LockedException;

final class MessageService {
	private const string SYNC_LOCK = 'nct/sync';

	/** Covers clock differences between Nextcloud and the phone. */
	private const int SENT_SYNC_OVERLAP_SECONDS = 3600;

	public function __construct(
		private readonly MessageRepository $repository,
		private readonly GatewayClient $gateway,
		private readonly ILockingProvider $lock,
	) {
	}

	/** @return list<Conversation> */
	public function listConversations(): array {
		return ConversationGrouper::group($this->repository->findAll());
	}

	/**
	 * Pulls the gateway's incoming and sent messages and persists anything new.
	 * Skipped if another sync is already running: both would read the same
	 * "already stored" snapshot and save everything twice.
	 *
	 * @return int how many new messages were persisted
	 */
	public function syncMessages(): int {
		try {
			$this->lock->acquireLock(self::SYNC_LOCK, ILockingProvider::LOCK_EXCLUSIVE);
		} catch (LockedException) {
			return 0;
		}

		try {
			$stored = $this->repository->findAll();
			$known = $this->dedupeKeysOf($stored);
			$synced = 0;
			$fetched = [...$this->gateway->fetchIncomingMessages(), ...$this->gateway->fetchSentMessages($this->sentSyncStart($stored))];
			foreach ($fetched as $message) {
				if ($this->receiveIfNew($message, $known)) {
					$synced++;
				}
			}

			return $synced;
		} finally {
			$this->lock->releaseLock(self::SYNC_LOCK, ILockingProvider::LOCK_EXCLUSIVE);
		}
	}

	/** @return int how many messages were deleted */
	public function flushMessages(): int {
		return $this->repository->deleteAll();
	}

	public function refreshGatewayInbox(): void {
		$until = new DateTimeImmutable();
		$this->gateway->refreshInbox($until->modify('-48 hours'), $until);
	}

	/**
	 * Persists a single already-built message, e.g. one pushed by the
	 * webhook receiver. Dedupes the same way syncMessages() does.
	 */
	public function receiveMessage(Message $message): void {
		$known = $this->dedupeKeysOf($this->repository->findAll());
		$this->receiveIfNew($message, $known);
	}

	/** @param list<Attachment> $attachments */
	public function sendMessage(string $address, string $body, array $attachments = []): Message {
		$address = PhoneNumber::normalize($address);
		$gatewayId = $this->gateway->send($address, $body, $attachments);
		$message = new Message($address, $body, Direction::Outgoing, time(), $attachments, $gatewayId);
		$this->repository->save($message);
		return $message;
	}

	/**
	 * Re-fetching every sent message on each sync would re-download every
	 * sent MMS the phone still has.
	 *
	 * @param list<Message> $stored
	 */
	private function sentSyncStart(array $stored): ?DateTimeImmutable {
		$newest = null;
		foreach ($stored as $message) {
			if ($message->direction === Direction::Outgoing) {
				$newest = max($newest ?? $message->sentAt, $message->sentAt);
			}
		}

		return $newest === null ? null : (new DateTimeImmutable())->setTimestamp($newest - self::SENT_SYNC_OVERLAP_SECONDS);
	}

	/**
	 * @param list<Message> $messages
	 * @return array<string, true>
	 */
	private function dedupeKeysOf(array $messages): array {
		$known = [];
		foreach ($messages as $message) {
			$known[$this->dedupeKey($message)] = true;
		}

		return $known;
	}

	/**
	 * @param array<string, true> $known keyed by dedupeKey(), updated in place
	 */
	private function receiveIfNew(Message $message, array &$known): bool {
		$key = $this->dedupeKey($message);
		if (isset($known[$key])) {
			return false;
		}

		$this->repository->save($this->withAttachmentsDownloaded($message));
		$known[$key] = true;
		return true;
	}

	private function withAttachmentsDownloaded(Message $message): Message {
		$needsDownload = static fn (Attachment $a) => !$a->isDownloaded() && $a->gatewayMessageId !== null && $a->partId !== null;
		if (array_filter($message->attachments, $needsDownload) === []) {
			return $message;
		}

		$attachments = array_map(
			fn (Attachment $a) => $needsDownload($a)
				? new Attachment(
					$a->contentType,
					$a->name,
					$this->gateway->downloadAttachmentBytes($a->gatewayMessageId, $a->partId),
					$a->gatewayMessageId,
					$a->partId,
				)
				: $a,
			$message->attachments,
		);

		return new Message($message->address, $message->body, $message->direction, $message->sentAt, $attachments, $message->gatewayId);
	}

	private function dedupeKey(Message $message): string {
		// Nextcloud's and the phone's timestamps for the same sent message differ.
		if ($message->gatewayId !== null) {
			return "gateway|$message->gatewayId|$message->address";
		}

		// Folds attachments in too, so two distinct MMS with the same
		// timestamp/address and an empty text body don't collide. Prefers the
		// gateway's ID so a stored (downloaded) copy matches its inbox listing.
		$attachmentFingerprint = implode(',', array_map(
			static fn (Attachment $a) => $a->gatewayMessageId !== null ? "$a->gatewayMessageId:$a->partId" : md5($a->data ?? ''),
			$message->attachments,
		));

		return "$message->address|$message->sentAt|$message->body|$attachmentFingerprint";
	}
}
