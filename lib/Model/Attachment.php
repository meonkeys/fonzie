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
		/** Base64-encoded bytes, as they travel in JSON. */
		public readonly string $data,
	) {
	}
}
