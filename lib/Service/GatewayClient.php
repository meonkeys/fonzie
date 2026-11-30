<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Nct\Service;

use DateTimeImmutable;
use OCA\Nct\Model\Attachment;
use OCA\Nct\Model\Message;

interface GatewayClient {
	/**
	 * @param list<Attachment> $attachments
	 * @return string gateway-assigned message ID
	 */
	public function send(string $address, string $body, array $attachments = []): string;

	/** @return list<Message> */
	public function fetchIncomingMessages(): array;

	/**
	 * @param ?DateTimeImmutable $since only messages created at or after this; null for all
	 * @return list<Message> messages the phone sent, whether from NCT or not
	 */
	public function fetchSentMessages(?DateTimeImmutable $since = null): array;

	/**
	 * Asks the phone to re-import messages received in this window into the
	 * gateway's inbox, e.g. ones that arrived while SMSGate wasn't running.
	 */
	public function refreshInbox(DateTimeImmutable $since, DateTimeImmutable $until): void;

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
