<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Model;

/**
 * One MMS attachment. Immutable, like Message.
 */
final class Attachment {
	public function __construct(
		public readonly string $contentType,
		public readonly ?string $name,
		/**
		 * Base64-encoded bytes, same encoding SMSGate uses on the wire.
		 * Null in an inbox listing, before MessageService downloads it.
		 */
		public readonly ?string $data,
		/**
		 * Needed to download via GatewayClient::downloadAttachmentBytes().
		 * Set for incoming attachments.
		 */
		public readonly ?string $gatewayMessageId = null,
		public readonly ?int $partId = null,
	) {
	}

	public function isDownloaded(): bool {
		return $this->data !== null;
	}
}
