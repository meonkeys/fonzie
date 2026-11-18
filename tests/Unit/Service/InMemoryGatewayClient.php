<?php

declare(strict_types=1);

namespace OCA\Nct\Tests\Unit\Service;

use OCA\Nct\Model\Message;
use OCA\Nct\Service\GatewayClient;

/**
 * Test double: no network, no phone.
 */
final class InMemoryGatewayClient implements GatewayClient {
	/** @var list<array{address: string, body: string}> */
	public array $sent = [];

	/** @var list<Message> */
	public array $toFetch = [];

	public function send(string $address, string $body): void {
		$this->sent[] = ['address' => $address, 'body' => $body];
	}

	public function fetchMessages(): array {
		return $this->toFetch;
	}
}
