<?php

declare(strict_types=1);

namespace OCA\Nct\AppInfo;

use OCA\Nct\BackgroundJob\SyncInboxJob;
use OCA\Nct\Contacts\NextcloudContactLookup;
use OCA\Nct\Db\MessageMapper;
use OCA\Nct\Gateway\SmsGatewayClient;
use OCA\Nct\Service\ContactLookup;
use OCA\Nct\Service\GatewayClient;
use OCA\Nct\Service\MessageRepository;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\BackgroundJob\IJobList;

final class Application extends App implements IBootstrap {
	public const string APP_ID = 'nct';

	public function __construct() {
		parent::__construct(self::APP_ID);
	}

	public function register(IRegistrationContext $context): void {
		$context->registerService(MessageRepository::class, fn ($c) => $c->get(MessageMapper::class));
		$context->registerService(GatewayClient::class, fn ($c) => $c->get(SmsGatewayClient::class));
		$context->registerService(ContactLookup::class, fn ($c) => $c->get(NextcloudContactLookup::class));
	}

	public function boot(IBootContext $context): void {
		$context->injectFn(function (IJobList $jobList): void {
			$jobList->add(SyncInboxJob::class);
		});
	}
}
