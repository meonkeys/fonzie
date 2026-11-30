<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Tests\Unit\Service;

use OCA\Fonzie\Model\OutboxItem;
use OCA\Fonzie\Model\OutboxStatus;
use OCA\Fonzie\Model\Participants;
use OCA\Fonzie\Service\OutboxRepository;
use Override;

/**
 * Test double: a real list, so service tests don't need a database.
 */
final class InMemoryOutboxRepository implements OutboxRepository {
	/** @var array<int, array{string, OutboxItem}> ID => [user ID, item] */
	private array $items = [];
	private int $nextId = 1;

	#[Override]
	public function add(string $userId, Participants $participants, string $body, array $attachments, int $createdAt): OutboxItem {
		$item = new OutboxItem($this->nextId++, $participants, $body, $attachments, OutboxStatus::Queued, null, $createdAt);
		$this->items[$item->id] = [$userId, $item];
		return $item;
	}

	#[Override]
	public function claimQueued(string $userId): array {
		$claimed = [];
		foreach ($this->findAll($userId) as $item) {
			if ($item->status === OutboxStatus::Queued) {
				$claimed[] = $this->items[$item->id][1] = $item->with(OutboxStatus::Claimed);
			}
		}

		return $claimed;
	}

	#[Override]
	public function find(string $userId, int $id): ?OutboxItem {
		[$owner, $item] = $this->items[$id] ?? [null, null];
		return $owner === $userId ? $item : null;
	}

	#[Override]
	public function findAll(string $userId): array {
		return array_values(array_map(
			static fn (array $entry) => $entry[1],
			array_filter($this->items, static fn (array $entry) => $entry[0] === $userId),
		));
	}

	#[Override]
	public function markFailed(string $userId, int $id, string $error): void {
		$item = $this->find($userId, $id);
		if ($item !== null) {
			$this->items[$id][1] = $item->with(OutboxStatus::Failed, $error);
		}
	}

	#[Override]
	public function remove(string $userId, int $id): void {
		if ($this->find($userId, $id) !== null) {
			unset($this->items[$id]);
		}
	}
}
