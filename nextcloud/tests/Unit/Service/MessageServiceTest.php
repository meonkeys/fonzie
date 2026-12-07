<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Tests\Unit\Service;

use OCA\Fonzie\Service\MessageService;
use OCA\Fonzie\Tests\Unit\Model\Messages;
use Override;
use PHPUnit\Framework\TestCase;

final class MessageServiceTest extends TestCase {
	private InMemoryMessageRepository $repository;
	private MessageService $service;

	#[Override]
	protected function setUp(): void {
		$this->repository = new InMemoryMessageRepository();
		$this->service = new MessageService($this->repository);
	}

	public function testUploadingTheSameMessageTwiceStoresItOnce(): void {
		$message = Messages::incoming('+15550000001', phoneId: 'sms:1');

		$this->assertSame(1, $this->service->ingest('alice', [$message]));
		$this->assertSame(0, $this->service->ingest('alice', [$message]));
		$this->assertCount(1, $this->repository->findAll('alice'));
	}

	public function testAPhoneIdReusedForANewerMessageReplacesTheOldOne(): void {
		$this->service->ingest('alice', [Messages::incoming('+15550000001', 'deleted on phone', 1000, 'sms:1')]);

		$stored = $this->service->ingest('alice', [Messages::incoming('+15550000002', 'new', 2000, 'sms:1')]);

		$this->assertSame(1, $stored);
		[$message] = $this->repository->findAll('alice');
		$this->assertSame('new', $message->body);
		$this->assertSame(2000, $message->sentAt);
	}

	public function testEachUserHasTheirOwnMessages(): void {
		$this->service->ingest('alice', [Messages::incoming('+15550000001', phoneId: 'sms:1')]);
		$this->service->ingest('bob', [Messages::incoming('+15550000002', phoneId: 'sms:1')]);

		$this->assertSame(['+15550000001'], $this->service->listConversations('alice')[0]->participants->addresses);
		$this->assertCount(1, $this->service->listConversations('bob'));
	}
}
