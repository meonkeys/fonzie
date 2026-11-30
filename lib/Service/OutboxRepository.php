<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Service;

use OCA\Fonzie\Model\Attachment;
use OCA\Fonzie\Model\OutboxItem;
use OCA\Fonzie\Model\Participants;

interface OutboxRepository {
	/** @param list<Attachment> $attachments */
	public function add(string $userId, Participants $participants, string $body, array $attachments, int $createdAt): OutboxItem;

	/**
	 * Marks every queued item claimed, and returns them. Items another request
	 * claimed first are not returned, so nothing is handed out twice.
	 *
	 * @return list<OutboxItem>
	 */
	public function claimQueued(string $userId): array;

	public function find(string $userId, int $id): ?OutboxItem;

	/** @return list<OutboxItem> */
	public function findAll(string $userId): array;

	public function markFailed(string $userId, int $id, string $error): void;

	public function remove(string $userId, int $id): void;
}
