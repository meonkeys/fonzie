<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Tests\Unit\Controller;

use OCA\Fonzie\Controller\PhoneApiController;
use OCA\Fonzie\Model\Participants;
use OCA\Fonzie\Service\MessageService;
use OCA\Fonzie\Service\OutboxService;
use OCA\Fonzie\Tests\Unit\Service\InMemoryMessageRepository;
use OCA\Fonzie\Tests\Unit\Service\InMemoryOutboxRepository;
use OCP\AppFramework\Http;
use OCP\IRequest;
use OCP\ISession;
use Override;
use PHPUnit\Framework\TestCase;

final class PhoneApiControllerTest extends TestCase {
	private const array MESSAGE = [
		'phoneId' => 'sms:1', 'participants' => ['+15550000001'], 'direction' => 'in',
		'sender' => '+15550000001', 'body' => 'hi', 'sentAt' => 1000,
	];

	private OutboxService $outbox;
	private PhoneApiController $controller;

	#[Override]
	protected function setUp(): void {
		$messages = new InMemoryMessageRepository();
		$this->outbox = new OutboxService(new InMemoryOutboxRepository(), $messages);
		$this->controller = new PhoneApiController(
			'fonzie',
			$this->createStub(IRequest::class),
			$this->createStub(ISession::class),
			new MessageService($messages),
			$this->outbox,
			'alice',
		);
	}

	public function testUploadReportsHowManyMessagesWereNew(): void {
		$this->controller->upload([self::MESSAGE]);

		$this->assertSame(['stored' => 0], $this->controller->upload([self::MESSAGE])->getData());
	}

	public function testInvalidUploadIsABadRequestThatSaysWhichMessage(): void {
		$response = $this->controller->upload([self::MESSAGE, ['direction' => 'in']]);

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertStringStartsWith('messages[1]: ', $response->getData()['error']);
	}

	public function testReportingAnUnknownOutboxItemIsNotFound(): void {
		$this->assertSame(Http::STATUS_NOT_FOUND, $this->controller->report(99, 'failed', error: 'x')->getStatus());
	}

	public function testReportingSentWithAPhoneIdNeedsTheTime(): void {
		$item = $this->outbox->enqueue('alice', Participants::of(['5550000001']), 'hi');

		$this->assertSame(Http::STATUS_BAD_REQUEST, $this->controller->report($item->id, 'sent', phoneId: 'sms:1')->getStatus());
	}

	public function testReportingSentWithoutAPhoneIdIsFine(): void {
		$item = $this->outbox->enqueue('alice', Participants::of(['5550000001']), 'hi');

		$this->assertSame(Http::STATUS_OK, $this->controller->report($item->id, 'sent')->getStatus());
	}
}
