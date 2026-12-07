<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Model;

/**
 * A message written in Nextcloud, waiting for the phone to send it.
 */
final class OutboxItem {
	public function __construct(
		public readonly int $id,
		public readonly Participants $participants,
		public readonly string $body,
		/** @var list<Attachment> */
		public readonly array $attachments,
		public readonly OutboxStatus $status,
		public readonly ?string $error,
		/** Unix time, milliseconds. */
		public readonly int $createdAt,
	) {
	}

	public function with(OutboxStatus $status, ?string $error = null): self {
		return new self($this->id, $this->participants, $this->body, $this->attachments, $status, $error, $this->createdAt);
	}
}
