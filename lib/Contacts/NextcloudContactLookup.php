<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Contacts;

use OCA\Fonzie\Model\PhoneNumber;
use OCA\Fonzie\Service\ContactLookup;
use OCP\Contacts\IManager;
use OCP\IUserSession;
use Override;

final class NextcloudContactLookup implements ContactLookup {
	/** @var array<array-key, string>|null */
	private ?array $names = null;

	public function __construct(
		private readonly IManager $contactsManager,
		private readonly IUserSession $userSession,
	) {
	}

	#[Override]
	public function nameFor(string $address): ?string {
		return $this->names()[$address] ?? null;
	}

	#[Override]
	public function all(): array {
		return $this->names();
	}

	/**
	 * Scans every contact with a phone number, once per request. Contacts
	 * store numbers however they were typed, so there's no way to ask the
	 * contacts backend for a normalized number directly.
	 *
	 * Only the session user's address books are searched, so one user never
	 * sees names from another user's contacts.
	 *
	 * @return array<array-key, string>
	 */
	private function names(): array {
		if ($this->names === null) {
			$this->names = [];
			if ($this->userSession->getUser() === null) {
				return $this->names;
			}

			foreach ($this->contactsManager->search('', ['TEL']) as $contact) {
				$name = $contact['FN'] ?? null;
				if ($name === null) {
					continue;
				}

				foreach ($contact['TEL'] ?? [] as $tel) {
					$this->names[PhoneNumber::normalize($tel)] = $name;
				}
			}
		}

		return $this->names;
	}
}
