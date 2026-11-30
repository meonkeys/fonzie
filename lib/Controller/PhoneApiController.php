<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Controller;

use InvalidArgumentException;
use LogicException;
use OCA\Fonzie\Api\Payload;
use OCA\Fonzie\Service\MessageService;
use OCA\Fonzie\Service\NotFoundException;
use OCA\Fonzie\Service\OutboxService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\ApiRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCSController;
use OCP\IRequest;
use OCP\ISession;

/**
 * What the phone app talks to, at /ocs/v2.php/apps/fonzie/api/v1/...
 * The phone authenticates with the app password from Login Flow v2.
 */
final class PhoneApiController extends OCSController {
	private const int MAX_WAIT_SECONDS = 30;

	public function __construct(
		string $appName,
		IRequest $request,
		private readonly ISession $session,
		private readonly MessageService $messages,
		private readonly OutboxService $outbox,
		private readonly ?string $userId,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * @param list<mixed> $messages see Payload::message()
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/api/v1/messages')]
	public function upload(array $messages): DataResponse {
		$parsed = [];
		foreach ($messages as $i => $json) {
			try {
				$parsed[] = Payload::message($json);
			} catch (InvalidArgumentException $e) {
				return new DataResponse(['error' => "messages[$i]: {$e->getMessage()}"], Http::STATUS_BAD_REQUEST);
			}
		}

		return new DataResponse(['stored' => $this->messages->ingest($this->user(), $parsed)]);
	}

	/**
	 * Long-poll: answers as soon as there's something to send, or after
	 * $wait seconds with an empty list. Each wait ties up one PHP worker,
	 * which is fine for one phone per user.
	 */
	#[NoAdminRequired]
	#[ApiRoute(verb: 'GET', url: '/api/v1/outbox')]
	public function outbox(int $wait = 0): DataResponse {
		// Otherwise this user's other requests queue up behind the session lock.
		$this->session->close();

		$deadline = time() + max(0, min($wait, self::MAX_WAIT_SECONDS));
		while (($items = $this->outbox->claim($this->user())) === [] && time() < $deadline) {
			sleep(1);
		}

		return new DataResponse($items);
	}

	#[NoAdminRequired]
	#[ApiRoute(verb: 'POST', url: '/api/v1/outbox/{id}')]
	public function report(int $id, string $status, ?string $phoneId = null, ?int $sentAt = null, ?string $error = null): DataResponse {
		try {
			match ($status) {
				'sent' => $this->outbox->markSent(
					$this->user(), $id,
					$phoneId ?? throw new InvalidArgumentException('phoneId is required when sent'),
					$sentAt ?? throw new InvalidArgumentException('sentAt is required when sent'),
				),
				'failed' => $this->outbox->markFailed($this->user(), $id, $error ?? 'unknown error'),
				default => throw new InvalidArgumentException('status must be "sent" or "failed"'),
			};
		} catch (InvalidArgumentException $e) {
			return new DataResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		} catch (NotFoundException $e) {
			return new DataResponse(['error' => $e->getMessage()], Http::STATUS_NOT_FOUND);
		}

		return new DataResponse([]);
	}

	/** NoAdminRequired still requires a logged-in user, so this never throws in practice. */
	private function user(): string {
		return $this->userId ?? throw new LogicException('no user');
	}
}
