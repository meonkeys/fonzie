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
	 * its phone ID makes every repeat a no-op.
	 *
	 * @param list<Message> $messages
	 * @return int how many were new
	 */
	public function ingest(string $userId, array $messages): int {
		$stored = 0;
		foreach ($messages as $message) {
			if ($this->repository->saveIfNew($userId, $message)) {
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
