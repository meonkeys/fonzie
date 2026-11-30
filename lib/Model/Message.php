<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Model;

/**
 * One SMS or MMS, as stored on the phone. Immutable: once built, nothing can change it.
 */
final class Message {
	public function __construct(
		/** The phone's own ID, e.g. "sms:7201" or "mms:7283". Unique per user. */
		public readonly string $phoneId,
		public readonly Participants $participants,
		public readonly Direction $direction,
		/** Normalized address of whoever wrote it; null when I did. */
		public readonly ?string $sender,
		public readonly string $body,
		/** Unix time, milliseconds. */
		public readonly int $sentAt,
		/** @var list<Attachment> */
		public readonly array $attachments = [],
	) {
	}
}
