<?php

declare(strict_types=1);

namespace OCA\Nct\Gateway;

use AndroidSmsGateway\Client;
use AndroidSmsGateway\Domain\MessageBuilder;
use OCA\Nct\Model\Direction;
use OCA\Nct\Model\Message;
use OCA\Nct\Service\GatewayClient;
use OCP\IConfig;
use RuntimeException;

/**
 * Talks to the phone's SMSGate local-server API (not the cloud API): base
 * URL is just the phone's own address, e.g. http://192.168.1.50:8080, since
 * the SDK appends /messages and /inbox directly to it.
 */
class SmsGatewayClient implements GatewayClient {
	private const APP_ID = 'nct';

	private ?Client $client = null;

	public function __construct(
		private readonly IConfig $config,
	) {
	}

	public function send(string $address, string $body): void {
		$message = (new MessageBuilder($body, [$address]))->build();
		$this->client()->SendMessage($message);
	}

	/** @return list<Message> */
	public function fetchMessages(): array {
		return array_map(
			fn ($incoming) => new Message(
				$incoming->Sender(),
				$incoming->ContentPreview(),
				Direction::Incoming,
				strtotime($incoming->CreatedAt()),
			),
			$this->client()->ListInboxMessages(),
		);
	}

	private function client(): Client {
		if ($this->client !== null) {
			return $this->client;
		}

		$url = $this->config->getAppValue(self::APP_ID, 'gateway_url');
		$login = $this->config->getAppValue(self::APP_ID, 'gateway_login');
		$password = $this->config->getAppValue(self::APP_ID, 'gateway_password');

		if ($url === '' || $login === '' || $password === '') {
			throw new RuntimeException('SMSGate is not configured; set gateway_url, gateway_login, gateway_password');
		}

		return $this->client = new Client($login, $password, $url);
	}
}
