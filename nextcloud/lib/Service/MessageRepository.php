<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Service;

use OCA\Fonzie\Model\Message;

interface MessageRepository {
	/**
	 * @return bool false if this user already has a message with the same phone ID
	 */
	public function saveIfNew(string $userId, Message $message): bool;

	public function findByPhoneId(string $userId, string $phoneId): ?Message;

	/** Overwrites the message with the same phone ID, attachments included. */
	public function replace(string $userId, Message $message): void;

	/** @return list<Message> */
	public function findAll(string $userId): array;
}
