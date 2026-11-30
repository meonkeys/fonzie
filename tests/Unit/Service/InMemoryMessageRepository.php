<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Nct\Tests\Unit\Service;

use OCA\Nct\Model\Message;
use OCA\Nct\Service\MessageRepository;
use Override;

/**
 * Test double: a real list, so service tests don't need a database.
 */
final class InMemoryMessageRepository implements MessageRepository {
	/** @var list<Message> */
	public array $messages = [];

	/** @var list<array{gatewayMessageId: string, partId: int, base64Data: string}> */
	public array $attachmentDataUpdates = [];

	#[Override]
	public function save(Message $message): void {
		$this->messages[] = $message;
	}

	#[Override]
	public function findAll(): array {
		return $this->messages;
	}

	#[Override]
	public function updateAttachmentData(string $gatewayMessageId, int $partId, string $base64Data): void {
		$this->attachmentDataUpdates[] = [
			'gatewayMessageId' => $gatewayMessageId,
			'partId' => $partId,
			'base64Data' => $base64Data,
		];
	}
}
