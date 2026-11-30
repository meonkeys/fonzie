<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Nct\Tests\Unit\Service;

use OCA\Nct\Model\Attachment;
use OCA\Nct\Model\Message;
use OCA\Nct\Service\GatewayClient;
use Override;
use Throwable;

/**
 * Test double: no network, no phone.
 */
final class InMemoryGatewayClient implements GatewayClient {
	/** @var list<array{address: string, body: string, attachments: list<Attachment>}> */
	public array $sent = [];

	/** @var list<Message> */
	public array $toFetch = [];

	public ?Throwable $fetchError = null;

	/** @var array<string, string> gatewayMessageId:partId => base64 data to return */
	public array $attachmentBytes = [];

	#[Override]
	public function send(string $address, string $body, array $attachments = []): void {
		$this->sent[] = ['address' => $address, 'body' => $body, 'attachments' => $attachments];
	}

	#[Override]
	public function fetchMessages(): array {
		if ($this->fetchError !== null) {
			throw $this->fetchError;
		}
		return $this->toFetch;
	}

	#[Override]
	public function downloadAttachmentBytes(string $gatewayMessageId, int $partId): string {
		return $this->attachmentBytes["$gatewayMessageId:$partId"] ?? '';
	}

	#[Override]
	public function registerWebhook(string $callbackUrl): array {
		return ['sms:received' => 'webhook-id-sms', 'mms:downloaded' => 'webhook-id-mms'];
	}
}
