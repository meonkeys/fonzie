<?php

declare(strict_types=1);

namespace OCA\Nct\Model;

/**
 * One SMS. Immutable: once built, nothing can change it.
 */
final class Message {
	public function __construct(
		/** The other party's phone number (not mine). */
		public readonly string $address,
		public readonly string $body,
		public readonly Direction $direction,
		/** Unix timestamp, seconds. */
		public readonly int $sentAt,
	) {
	}
}
