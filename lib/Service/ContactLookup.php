<?php

declare(strict_types=1);

namespace OCA\Nct\Service;

interface ContactLookup {
	/**
	 * @param string $address normalized, e.g. +999999999999
	 */
	public function nameFor(string $address): ?string;

	/**
	 * @return array<string, string> normalized address => contact name
	 */
	public function all(): array;
}
