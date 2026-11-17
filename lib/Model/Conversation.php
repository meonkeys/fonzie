<?php

declare(strict_types=1);

namespace OCA\Nct\Model;

/**
 * All messages exchanged with one phone number, oldest first.
 */
final class Conversation {
	/**
	 * @param list<Message> $messages already sorted oldest first, never empty
	 */
	public function __construct(
		public readonly string $address,
		public readonly array $messages,
	) {
	}

	public function latest(): Message {
		return $this->messages[array_key_last($this->messages)];
	}
}
