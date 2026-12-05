<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Service;

use OCA\Fonzie\Model\Conversation;
use OCA\Fonzie\Model\ConversationGrouper;
use OCA\Fonzie\Model\Message;

final class MessageService {
	public function __construct(
		private readonly MessageRepository $repository,
	) {
	}

	/**
	 * The phone may upload a message more than once (retries, re-imports):
	 * same phone ID and time means a repeat, which is a no-op. Android
	 * reuses a deleted message's ID for the next one, so the same ID at a
	 * different time is a new message that replaces the deleted one.
	 *
	 * @param list<Message> $messages
	 * @return int how many were new
	 */
	public function ingest(string $userId, array $messages): int {
		$stored = 0;
		foreach ($messages as $message) {
			$existing = $this->repository->findByPhoneId($userId, $message->phoneId);
			if ($existing === null) {
				if ($this->repository->saveIfNew($userId, $message)) {
					$stored++;
				}
			} elseif ($existing->sentAt !== $message->sentAt) {
				$this->repository->replace($userId, $message);
				$stored++;
			}
		}

		return $stored;
	}

	/** @return list<Conversation> */
	public function listConversations(string $userId): array {
		return ConversationGrouper::group($this->repository->findAll($userId));
	}
}
