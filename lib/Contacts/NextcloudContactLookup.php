<?php

declare(strict_types=1);

namespace OCA\Nct\Contacts;

use OCA\Nct\Service\ContactLookup;
use OCP\IAppConfig;
use Override;

final class NextcloudContactLookup implements ContactLookup {
	private const string APP_ID = 'nct';

	/** @var array<string, string>|null */
	private ?array $names = null;

	public function __construct(
		private readonly IAppConfig $config,
	) {
	}

	#[Override]
	public function nameFor(string $address): ?string {
		return $this->names()[$address] ?? null;
	}

	/**
	 * Reads the cache built by `occ nct:refresh-contacts` -- nothing here
	 * talks to the contacts app directly, so this stays cheap no matter how
	 * often or how many conversations a single request looks up.
	 *
	 * @return array<string, string>
	 */
	private function names(): array {
		if ($this->names === null) {
			$json = $this->config->getValueString(self::APP_ID, 'contact_names', '');
			$this->names = $json === '' ? [] : json_decode($json, true);
		}

		return $this->names;
	}
}
