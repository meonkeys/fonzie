<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Nct\Tests\Unit\Controller;

use OCA\Nct\Controller\InboxController;
use OCA\Nct\Model\Direction;
use OCA\Nct\Model\Message;
use OCA\Nct\Service\ContactLookup;
use OCA\Nct\Service\MessageService;
use OCA\Nct\Tests\Unit\Service\InMemoryGatewayClient;
use OCA\Nct\Tests\Unit\Service\InMemoryLockingProvider;
use OCA\Nct\Tests\Unit\Service\InMemoryMessageRepository;
use OCP\AppFramework\Http;
use OCP\IRequest;
use Override;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use RuntimeException;

final class InboxControllerTest extends TestCase {
	private InMemoryMessageRepository $repository;
	private InMemoryGatewayClient $gateway;
	private InboxController $controller;

	#[Override]
	protected function setUp(): void {
		$this->repository = new InMemoryMessageRepository();
		$this->gateway = new InMemoryGatewayClient();
		$this->controller = new InboxController(
			'nct',
			$this->createStub(IRequest::class),
			new MessageService($this->repository, $this->gateway, new InMemoryLockingProvider()),
			$this->createStub(ContactLookup::class),
			new NullLogger(),
		);
	}

	public function testListingPullsNewMessagesFromTheGatewayFirst(): void {
		$this->gateway->incomingToFetch = [new Message('+15551234567', 'incoming', Direction::Incoming, 300)];

		/** @var list<array{address: string}> $conversations */
		$conversations = $this->controller->index()->getData();

		$this->assertCount(1, $conversations);
		$this->assertSame('+15551234567', $conversations[0]['address']);
	}

	public function testListingStillReturnsStoredMessagesWhenTheGatewayIsUnreachable(): void {
		$this->repository->messages = [new Message('+15551234567', 'stored', Direction::Incoming, 100)];
		$this->gateway->fetchError = new RuntimeException('phone is off');

		$conversations = $this->controller->index()->getData();

		$this->assertCount(1, $conversations);
	}

	public function testRefreshReportsAnUnreachableGatewayWithoutThrowing(): void {
		$this->gateway->fetchError = new RuntimeException('phone is off');

		$this->assertSame(Http::STATUS_SERVICE_UNAVAILABLE, $this->controller->refresh()->getStatus());
	}
}
