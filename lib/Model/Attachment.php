<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Nct\Model;

/**
 * One MMS attachment. Immutable, like Message.
 */
final class Attachment {
	public function __construct(
		public readonly string $contentType,
		public readonly ?string $name,
		/**
		 * Base64-encoded bytes, same encoding SMSGate uses on the wire.
		 * Null when we only know this attachment exists (from an inbox
		 * listing) but haven't downloaded its bytes yet.
		 */
		public readonly ?string $data,
		/**
		 * Needed to download later via GatewayClient::downloadAttachmentBytes().
		 * Set whenever $data is null.
		 */
		public readonly ?string $gatewayMessageId = null,
		public readonly ?int $partId = null,
	) {
	}

	public function isDownloaded(): bool {
		return $this->data !== null;
	}
}
