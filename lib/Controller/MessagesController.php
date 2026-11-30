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
use OCA\Fonzie\Service\OutboxService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

final class MessagesController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly OutboxService $outbox,
		private readonly ?string $userId,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Queues a message for the phone to send.
	 *
	 * @param list<string> $participants everyone to send to (one, or more for a group)
	 * @param list<mixed> $attachments see Payload::attachments()
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/messages')]
	public function create(array $participants, string $body = '', array $attachments = []): DataResponse {
		try {
			$attachments = Payload::attachments($attachments);
			if ($body === '' && $attachments === []) {
				throw new InvalidArgumentException('a message needs a body or an attachment');
			}

			$item = $this->outbox->enqueue(
				$this->userId ?? throw new LogicException('no user'),
				Payload::participants($participants),
				$body,
				$attachments,
			);
		} catch (InvalidArgumentException $e) {
			return new DataResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
		}

		return new DataResponse($item, Http::STATUS_CREATED);
	}
}
