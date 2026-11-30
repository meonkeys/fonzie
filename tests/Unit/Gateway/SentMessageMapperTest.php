<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Nct\Tests\Unit\Gateway;

use AndroidSmsGateway\Domain\MessageState;
use AndroidSmsGateway\Domain\RecipientState;
use AndroidSmsGateway\Domain\TextMessage;
use AndroidSmsGateway\Enums\ProcessState;
use OCA\Nct\Gateway\SentMessageMapper;
use OCA\Nct\Model\Direction;
use OCA\Nct\Model\Message;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class SentMessageMapperTest extends TestCase {
	public function testMapsASentTextMessage(): void {
		$mapper = new SentMessageMapper($this->createMock(LoggerInterface::class));

		$messages = $mapper->toMessages(new MessageState(
			id: 'gw-1',
			state: ProcessState::DELIVERED(),
			recipients: [new RecipientState('(555) 555-0199', ProcessState::DELIVERED())],
			textMessage: new TextMessage('hi'),
			createdAt: '2026-11-18T10:00:00Z',
		));

		$this->assertEquals(
			[new Message('+15555550199', 'hi', Direction::Outgoing, strtotime('2026-11-18T10:00:00Z'), [], 'gw-1')],
			$messages,
		);
	}

	public function testSkipsMessagesWithoutText(): void {
		$mapper = new SentMessageMapper($this->createMock(LoggerInterface::class));

		$messages = $mapper->toMessages(new MessageState(
			id: 'gw-1',
			state: ProcessState::SENT(),
			recipients: [new RecipientState('+15555550199', ProcessState::SENT())],
			createdAt: '2026-11-18T10:00:00Z',
		));

		$this->assertSame([], $messages);
	}

	public function testSkipsAndLogsMessagesWithAnUnparseableDate(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning');
		$mapper = new SentMessageMapper($logger);

		$messages = $mapper->toMessages(new MessageState(
			id: 'gw-1',
			state: ProcessState::SENT(),
			recipients: [new RecipientState('+15555550199', ProcessState::SENT())],
			textMessage: new TextMessage('hi'),
			createdAt: 'not-a-date',
		));

		$this->assertSame([], $messages);
	}
}
