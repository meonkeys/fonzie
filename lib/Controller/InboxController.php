<?php

declare(strict_types=1);

namespace OCA\Nct\Controller;

use OCA\Nct\Service\MessageService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

final class InboxController extends Controller {
	public function __construct(
		string $appName,
		IRequest $request,
		private readonly MessageService $service,
	) {
		parent::__construct($appName, $request);
	}

	#[NoAdminRequired]
	public function index(): DataResponse {
		return new DataResponse($this->service->listConversations());
	}
}
