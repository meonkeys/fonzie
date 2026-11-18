<?php

declare(strict_types=1);

namespace OCA\Nct\Contacts;

use OCA\Nct\Model\PhoneNumber;
use OCA\Nct\Service\ContactLookup;
use OCP\Contacts\IManager;
use Override;

final class NextcloudContactLookup implements ContactLookup {
	public function __construct(
		private readonly IManager $contactsManager,
	) {
	}

	#[Override]
	public function nameFor(string $address): ?string {
		if (!$this->contactsManager->isEnabled()) {
			return null;
		}

		foreach ($this->contactsManager->search($address, ['TEL']) as $contact) {
			foreach ($contact['TEL'] ?? [] as $tel) {
				if (PhoneNumber::normalize($tel) === $address) {
					return $contact['FN'] ?? null;
				}
			}
		}

		return null;
	}
}
