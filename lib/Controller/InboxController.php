<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Controller;

use OCA\Fonzie\Model\Conversation;
use OCA\Fonzie\Service\ContactLookup;
use OCA\Fonzie\Service\MessageService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use Psr\Log\LoggerInterface;
use Throwable;

final class InboxController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly MessageService $service,
		private readonly ContactLookup $contacts,
		private readonly LoggerInterface $logger,
	) {
		parent::__construct($appName, $request);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/inbox')]
	public function index(): DataResponse {
		try {
			$this->service->syncMessages();
		} catch (Throwable $e) {
			$this->logger->warning('fonzie message sync failed, showing stored messages', ['app' => 'fonzie', 'exception' => $e]);
		}

		$conversations = array_map(
			fn (Conversation $c) => [
				'address' => $c->address,
				'name' => $this->contacts->nameFor($c->address),
				'messages' => $c->messages,
			],
			$this->service->listConversations(),
		);

		return new DataResponse($conversations);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/inbox/refresh')]
	public function refresh(): DataResponse {
		try {
			$this->service->refreshGatewayInbox();
		} catch (Throwable $e) {
			$this->logger->warning('fonzie gateway inbox refresh failed', ['app' => 'fonzie', 'exception' => $e]);
			return new DataResponse([], Http::STATUS_SERVICE_UNAVAILABLE);
		}

		return new DataResponse([]);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/contacts')]
	public function contacts(): DataResponse {
		$contacts = [];
		foreach ($this->contacts->all() as $address => $name) {
			$contacts[] = ['address' => $address, 'name' => $name];
		}

		return new DataResponse($contacts);
	}
}
