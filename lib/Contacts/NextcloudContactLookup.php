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

		// An empty pattern makes Nextcloud's contacts backend skip its own
		// substring match and return every contact with a TEL property
		// instead -- its match is a literal substring against however the
		// number happens to be formatted (dashes, spaces, parens and all),
		// so searching with our stripped-digits $address would almost never
		// hit. We do the real matching below via PhoneNumber::normalize().
		foreach ($this->contactsManager->search('', ['TEL']) as $contact) {
			foreach ($contact['TEL'] ?? [] as $tel) {
				if (PhoneNumber::normalize($tel) === $address) {
					return $contact['FN'] ?? null;
				}
			}
		}

		return null;
	}
}
