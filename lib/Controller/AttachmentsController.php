<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Nct\Controller;

use OCA\Nct\Service\MessageService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use RuntimeException;

final class AttachmentsController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly MessageService $service,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * Fetches one attachment's bytes on demand -- used for whatever the
	 * inbox poll left as a data-less placeholder (see SmsGatewayClient).
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/attachments/download')]
	public function download(string $gatewayMessageId, int $partId): DataResponse {
		try {
			$this->service->downloadAttachment($gatewayMessageId, $partId);
		} catch (RuntimeException $e) {
			return new DataResponse(['error' => $e->getMessage()], Http::STATUS_SERVICE_UNAVAILABLE);
		}

		return new DataResponse([]);
	}
}
