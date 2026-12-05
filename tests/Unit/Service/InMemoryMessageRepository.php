<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Tests\Unit\Service;

use OCA\Fonzie\Model\Message;
use OCA\Fonzie\Service\MessageRepository;
use Override;

/**
 * Test double: a real list, so service tests don't need a database.
 */
final class InMemoryMessageRepository implements MessageRepository {
	/** @var array<string, array<string, Message>> user ID => phone ID => message */
	private array $byUser = [];

	#[Override]
	public function saveIfNew(string $userId, Message $message): bool {
		if (isset($this->byUser[$userId][$message->phoneId])) {
			return false;
		}

		$this->byUser[$userId][$message->phoneId] = $message;
		return true;
	}

	#[Override]
	public function findByPhoneId(string $userId, string $phoneId): ?Message {
		return $this->byUser[$userId][$phoneId] ?? null;
	}

	#[Override]
	public function replace(string $userId, Message $message): void {
		$this->byUser[$userId][$message->phoneId] = $message;
	}

	#[Override]
	public function findAll(string $userId): array {
		return array_values($this->byUser[$userId] ?? []);
	}
}
