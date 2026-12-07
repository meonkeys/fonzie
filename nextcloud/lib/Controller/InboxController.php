<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Controller;

use LogicException;
use OCA\Fonzie\Model\Conversation;
use OCA\Fonzie\Service\ContactLookup;
use OCA\Fonzie\Service\MessageService;
use OCA\Fonzie\Service\OutboxService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

final class InboxController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly MessageService $messages,
		private readonly OutboxService $outbox,
		private readonly ContactLookup $contacts,
		private readonly ?string $userId,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Conversations are identified by their participants' key. Outbox items
	 * (not sent yet) are listed separately: some belong to conversations
	 * that have no messages yet.
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/inbox')]
	public function index(): DataResponse {
		$user = $this->userId ?? throw new LogicException('no user');
		$conversations = array_map(
			fn (Conversation $c) => [
				'key' => $c->participants->key(),
				'participants' => $c->participants,
				'names' => $this->namesFor($c->participants->addresses),
				'messages' => $c->messages,
			],
			$this->messages->listConversations($user),
		);

		return new DataResponse(['conversations' => $conversations, 'outbox' => $this->outbox->pending($user)]);
	}

	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/contacts')]
	public function contacts(): DataResponse {
		$contacts = [];
		foreach ($this->contacts->all() as $address => $name) {
			// PHP turns numeric-string keys (e.g. short codes) into ints.
			$contacts[] = ['address' => (string)$address, 'name' => $name];
		}

		return new DataResponse($contacts);
	}

	/**
	 * @param list<string> $addresses
	 * @return array<array-key, string> address => contact name, for those that have one
	 */
	private function namesFor(array $addresses): array {
		$names = [];
		foreach ($addresses as $address) {
			$name = $this->contacts->nameFor($address);
			if ($name !== null) {
				$names[$address] = $name;
			}
		}

		return $names;
	}
}
