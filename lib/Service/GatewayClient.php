<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Nct\Service;

use OCA\Nct\Model\Attachment;
use OCA\Nct\Model\Message;

interface GatewayClient {
	/** @param list<Attachment> $attachments */
	public function send(string $address, string $body, array $attachments = []): void;

	/** @return list<Message> incoming messages */
	public function fetchMessages(): array;

	/** @return string base64-encoded attachment bytes */
	public function downloadAttachmentBytes(string $gatewayMessageId, int $partId): string;

	/**
	 * Tells the phone to push "sms:received" and "mms:downloaded" events to
	 * $callbackUrl.
	 *
	 * @return array<string, string> webhook event => gateway-assigned webhook ID
	 */
	public function registerWebhook(string $callbackUrl): array;
}
