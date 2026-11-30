<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Controller;

use OCA\Fonzie\Model\Attachment;
use OCA\Fonzie\Service\MessageService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use RuntimeException;

final class MessagesController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly MessageService $service,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * @param list<array{contentType: string, name?: string, data: string}> $attachments
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/messages')]
	public function create(string $address, string $body, array $attachments = []): DataResponse {
		if ($address === '' || ($body === '' && $attachments === [])) {
			return new DataResponse(['error' => 'address and (body or an attachment) are required'], Http::STATUS_BAD_REQUEST);
		}

		$attachments = array_map(
			static fn (array $a) => new Attachment($a['contentType'], $a['name'] ?? null, $a['data']),
			$attachments,
		);

		try {
			return new DataResponse($this->service->sendMessage($address, $body, $attachments));
		} catch (RuntimeException $e) {
			return new DataResponse(['error' => $e->getMessage()], Http::STATUS_SERVICE_UNAVAILABLE);
		}
	}
}
