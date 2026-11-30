<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\AppInfo;

use OCA\Fonzie\Contacts\NextcloudContactLookup;
use OCA\Fonzie\Db\MessageMapper;
use OCA\Fonzie\Gateway\SmsGatewayClient;
use OCA\Fonzie\Service\ContactLookup;
use OCA\Fonzie\Service\GatewayClient;
use OCA\Fonzie\Service\MessageRepository;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

final class Application extends App implements IBootstrap {
	public const string APP_ID = 'fonzie';

	public function __construct() {
		parent::__construct(self::APP_ID);
	}

	public function register(IRegistrationContext $context): void {
		$context->registerService(MessageRepository::class, fn ($c) => $c->get(MessageMapper::class));
		$context->registerService(GatewayClient::class, fn ($c) => $c->get(SmsGatewayClient::class));
		$context->registerService(ContactLookup::class, fn ($c) => $c->get(NextcloudContactLookup::class));
	}

	public function boot(IBootContext $context): void {
	}
}
