<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Nct\Tests\Unit\Service;

use Closure;
use DateTimeImmutable;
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
	public array $incomingToFetch = [];

	/** @var list<Message> */
	public array $sentToFetch = [];

	/** @var list<?DateTimeImmutable> the $since of each fetchSentMessages() call */
	public array $sentFetchesSince = [];

	public ?Throwable $fetchError = null;

	/** Runs once, mid-fetch, e.g. to simulate a concurrent request. */
	public ?Closure $duringFetch = null;

	/** @var list<array{since: DateTimeImmutable, until: DateTimeImmutable}> */
	public array $refreshes = [];

	/** @var array<string, string> gatewayMessageId:partId => base64 data to return */
	public array $attachmentBytes = [];

	/** @var list<string> gatewayMessageId:partId, in call order */
	public array $attachmentDownloads = [];

	#[Override]
	public function send(string $address, string $body, array $attachments = []): string {
		$this->sent[] = ['address' => $address, 'body' => $body, 'attachments' => $attachments];
		return 'gw-sent-' . count($this->sent);
	}

	#[Override]
	public function fetchIncomingMessages(): array {
		if ($this->fetchError !== null) {
			throw $this->fetchError;
		}
		if ($this->duringFetch !== null) {
			$duringFetch = $this->duringFetch;
			$this->duringFetch = null;
			$duringFetch();
		}
		return $this->incomingToFetch;
	}

	#[Override]
	public function fetchSentMessages(?DateTimeImmutable $since = null): array {
		if ($this->fetchError !== null) {
			throw $this->fetchError;
		}
		$this->sentFetchesSince[] = $since;
		return $this->sentToFetch;
	}

	#[Override]
	public function refreshInbox(DateTimeImmutable $since, DateTimeImmutable $until): void {
		if ($this->fetchError !== null) {
			throw $this->fetchError;
		}
		$this->refreshes[] = ['since' => $since, 'until' => $until];
	}

	#[Override]
	public function downloadAttachmentBytes(string $gatewayMessageId, int $partId): string {
		$this->attachmentDownloads[] = "$gatewayMessageId:$partId";
		return $this->attachmentBytes["$gatewayMessageId:$partId"] ?? '';
	}

	#[Override]
	public function registerWebhook(string $callbackUrl): array {
		return ['sms:received' => 'webhook-id-sms', 'mms:downloaded' => 'webhook-id-mms'];
	}
}
