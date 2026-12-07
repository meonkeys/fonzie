<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Model;

use InvalidArgumentException;
use JsonSerializable;
use Override;

/**
 * The other people in a conversation (never me). Two conversations with the
 * same participants are the same conversation.
 */
final class Participants implements JsonSerializable {
	/**
	 * @param non-empty-list<string> $addresses normalized, unique, sorted
	 */
	private function __construct(
		public readonly array $addresses,
	) {
	}

	/** @param list<string> $raw addresses as the phone spelled them */
	public static function of(array $raw): self {
		$addresses = array_values(array_unique(array_filter(
			array_map(PhoneNumber::normalize(...), $raw),
			static fn (string $a) => $a !== '',
		)));
		if ($addresses === []) {
			throw new InvalidArgumentException('a conversation needs at least one other participant');
		}

		// SORT_STRING: by default PHP compares numeric-looking strings as
		// numbers, which isn't a consistent order once "AMAZON" is mixed in.
		sort($addresses, SORT_STRING);
		return new self($addresses);
	}

	/** Stable text form: what gets stored, and what the web UI uses as a conversation ID. */
	public function key(): string {
		return implode(',', $this->addresses);
	}

	public static function fromKey(string $key): self {
		return self::of(explode(',', $key));
	}

	/** @return non-empty-list<string> */
	#[Override]
	public function jsonSerialize(): array {
		return $this->addresses;
	}
}
