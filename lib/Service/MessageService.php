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

final class MessageService {
	public function __construct(
		private readonly MessageRepository $repository,
		private readonly GatewayClient $gateway,
	) {
	}

	/** @return list<Conversation> */
	public function listConversations(): array {
		return ConversationGrouper::group($this->repository->findAll());
	}

	/**
	 * Pulls the gateway's inbox and persists anything new.
	 *
	 * @return int how many new messages were persisted
	 */
	public function syncInbox(): int {
		$known = $this->dedupeKeysOfKnownMessages();
		$synced = 0;
		foreach ($this->gateway->fetchMessages() as $incoming) {
			if ($this->receiveIfNew($incoming, $known)) {
				$synced++;
			}
		}

		return $synced;
	}

	public function refreshGatewayInbox(): void {
		$until = new DateTimeImmutable();
		$this->gateway->refreshInbox($until->modify('-48 hours'), $until);
	}

	/**
	 * Persists a single already-built message, e.g. one pushed by the
	 * webhook receiver. Dedupes the same way syncInbox() does.
	 */
	public function receiveMessage(Message $message): void {
		$known = $this->dedupeKeysOfKnownMessages();
		$this->receiveIfNew($message, $known);
	}

	/** @param list<Attachment> $attachments */
	public function sendMessage(string $address, string $body, array $attachments = []): Message {
		$address = PhoneNumber::normalize($address);
		$this->gateway->send($address, $body, $attachments);
		$message = new Message($address, $body, Direction::Outgoing, time(), $attachments);
		$this->repository->save($message);
		return $message;
	}

	/**
	 * Fetches one attachment's bytes on demand (e.g. the user clicking
	 * "Download" on a placeholder left by the inbox poll) and persists them.
	 */
	public function downloadAttachment(string $gatewayMessageId, int $partId): void {
		$base64Data = $this->gateway->downloadAttachmentBytes($gatewayMessageId, $partId);
		$this->repository->updateAttachmentData($gatewayMessageId, $partId, $base64Data);
	}

	/** @return array<string, true> */
	private function dedupeKeysOfKnownMessages(): array {
		$known = [];
		foreach ($this->repository->findAll() as $message) {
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

		$this->repository->save($message);
		$known[$key] = true;
		return true;
	}

	private function dedupeKey(Message $message): string {
		// Folds attachment content in too, so two distinct MMS with the same
		// timestamp/address and an empty text body don't collide.
		$attachmentFingerprint = implode(',', array_map(
			static fn (Attachment $a) => $a->data !== null ? md5($a->data) : "$a->gatewayMessageId:$a->partId",
			$message->attachments,
		));

		return "$message->address|$message->sentAt|$message->body|$attachmentFingerprint";
	}
}
