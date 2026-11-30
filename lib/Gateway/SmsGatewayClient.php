<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Nct\Gateway;

use AndroidSmsGateway\Domain\InboxRefreshRequest;
use AndroidSmsGateway\Domain\IncomingMessageAttachment;
use AndroidSmsGateway\Domain\MessageBuilder;
use AndroidSmsGateway\Domain\MmsAttachment;
use AndroidSmsGateway\Domain\MmsMessage;
use AndroidSmsGateway\Domain\Webhook;
use AndroidSmsGateway\Enums\IncomingMessageType;
use AndroidSmsGateway\Enums\WebhookDelivery;
use AndroidSmsGateway\Enums\WebhookEvent;
use DateTimeImmutable;
use DateTimeInterface;
use OCA\Nct\Model\Attachment;
use OCA\Nct\Model\Message;
use OCA\Nct\Service\GatewayClient;
use OCP\IAppConfig;
use Override;
use Psr\Http\Client\NetworkExceptionInterface;
use RuntimeException;

/**
 * Talks to the phone's SMSGate local-server API (not the cloud API): base
 * URL is just the phone's own address, e.g. http://192.168.1.50:8080, since
 * the SDK appends /messages and /inbox directly to it.
 */
final class SmsGatewayClient implements GatewayClient {
	private const string APP_ID = 'nct';

	private ?RawSentMessagesClient $client = null;

	public function __construct(
		private readonly IAppConfig $config,
		private readonly IncomingMessageMapper $incomingMapper,
		private readonly SentMessageMapper $sentMapper,
	) {
	}

	/** @param list<Attachment> $attachments */
	#[Override]
	public function send(string $address, string $body, array $attachments = []): string {
		if ($attachments !== []) {
			$mms = new MmsMessage(
				null,
				$body !== '' ? $body : null,
				array_map(
					static fn (Attachment $a) => new MmsAttachment($a->contentType, $a->data ?? '', $a->name),
					$attachments,
				),
			);
			$message = (new MessageBuilder($mms, [$address]))->build();
		} else {
			$message = (new MessageBuilder($body, [$address]))->build();
		}

		try {
			return $this->client()->SendMessage($message)->ID();
		} catch (NetworkExceptionInterface $e) {
			throw new RuntimeException('SMSGate is unreachable', 0, $e);
		}
	}

	/** @return list<Message> */
	#[Override]
	public function fetchIncomingMessages(): array {
		$messages = [];
		foreach ($this->client()->ListInboxMessages(['includeAttachments' => true]) as $incoming) {
			// The carrier's "you have an MMS" notice. Its content arrives
			// separately as an MMS_DOWNLOADED message.
			if ($incoming->Type() === IncomingMessageType::MMS) {
				continue;
			}

			// Metadata only; MessageService downloads the bytes for new messages.
			$attachments = array_values(array_map(
				static fn (IncomingMessageAttachment $a) => new Attachment(
					$a->ContentType(),
					$a->Name(),
					null,
					$incoming->ID(),
					$a->PartId(),
				),
				$incoming->Attachments() ?? [],
			));
			$messages[] = $this->incomingMapper->toMessage($incoming, $attachments);
		}

		return $messages;
	}

	/** @return list<Message> */
	#[Override]
	public function fetchSentMessages(?DateTimeImmutable $since = null): array {
		$messages = [];
		foreach ($this->client()->listSentMessages($since) as $sent) {
			array_push($messages, ...$this->sentMapper->toMessages($sent));
		}

		return $messages;
	}

	#[Override]
	public function refreshInbox(DateTimeImmutable $since, DateTimeImmutable $until): void {
		// Webhooks off: the message sync on page load picks these up, and a
		// webhook per re-imported message would just duplicate that work.
		$request = new InboxRefreshRequest(
			null,
			$since->format(DateTimeInterface::RFC3339_EXTENDED),
			$until->format(DateTimeInterface::RFC3339_EXTENDED),
			[],
			WebhookDelivery::DISABLED(),
		);

		try {
			$this->client()->RefreshInbox($request);
		} catch (NetworkExceptionInterface $e) {
			throw new RuntimeException('SMSGate is unreachable', 0, $e);
		}
	}

	#[Override]
	public function downloadAttachmentBytes(string $gatewayMessageId, int $partId): string {
		try {
			return base64_encode($this->client()->DownloadAttachment($gatewayMessageId, $partId));
		} catch (NetworkExceptionInterface $e) {
			throw new RuntimeException('SMSGate is unreachable', 0, $e);
		}
	}

	/** @return array<string, string> */
	#[Override]
	public function registerWebhook(string $callbackUrl): array {
		$sms = $this->client()->RegisterWebhook(new Webhook(WebhookEvent::SMS_RECEIVED(), $callbackUrl));
		$mms = $this->client()->RegisterWebhook(new Webhook(WebhookEvent::MMS_DOWNLOADED(), $callbackUrl));

		return [
			WebhookEvent::SMS_RECEIVED => $sms->ID() ?? '',
			WebhookEvent::MMS_DOWNLOADED => $mms->ID() ?? '',
		];
	}

	private function client(): RawSentMessagesClient {
		if ($this->client !== null) {
			return $this->client;
		}

		$url = $this->config->getValueString(self::APP_ID, 'gateway_url');
		$login = $this->config->getValueString(self::APP_ID, 'gateway_login');
		$password = $this->config->getValueString(self::APP_ID, 'gateway_password');

		if ($url === '' || $login === '' || $password === '') {
			throw new RuntimeException('SMSGate is not configured; set gateway_url, gateway_login, gateway_password');
		}

		return $this->client = new RawSentMessagesClient($login, $password, $url);
	}
}
