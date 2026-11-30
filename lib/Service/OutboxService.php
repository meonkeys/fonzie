<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Service;

use OCA\Fonzie\Model\Attachment;
use OCA\Fonzie\Model\Direction;
use OCA\Fonzie\Model\Message;
use OCA\Fonzie\Model\OutboxItem;
use OCA\Fonzie\Model\Participants;

/**
 * See OutboxStatus for an item's lifecycle.
 */
final class OutboxService {
	public function __construct(
		private readonly OutboxRepository $outbox,
		private readonly MessageRepository $messages,
	) {
	}

	/** @param list<Attachment> $attachments */
	public function enqueue(string $userId, Participants $participants, string $body, array $attachments = []): OutboxItem {
		return $this->outbox->add($userId, $participants, $body, $attachments, (int)(microtime(true) * 1000.0));
	}

	/** @return list<OutboxItem> */
	public function claim(string $userId): array {
		return $this->outbox->claimQueued($userId);
	}

	/** @return list<OutboxItem> queued, claimed, and failed: everything not yet sent */
	public function pending(string $userId): array {
		return $this->outbox->findAll($userId);
	}

	/**
	 * The phone may upload this same message itself later; the shared phone
	 * ID makes that a no-op. Without a phone ID (the phone couldn't tell
	 * which row it stored), that upload is the only copy we'll get.
	 */
	public function markSent(string $userId, int $id, ?string $phoneId, int $sentAt): void {
		$item = $this->find($userId, $id);
		if ($phoneId !== null) {
			$this->messages->saveIfNew($userId, new Message(
				$phoneId, $item->participants, Direction::Outgoing, null, $item->body, $sentAt, $item->attachments,
			));
		}
		$this->outbox->remove($userId, $id);
	}

	public function markFailed(string $userId, int $id, string $error): void {
		$this->find($userId, $id);
		$this->outbox->markFailed($userId, $id, $error);
	}

	private function find(string $userId, int $id): OutboxItem {
		return $this->outbox->find($userId, $id) ?? throw new NotFoundException("no outbox item $id");
	}
}
