<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Tests\Unit\Gateway;

use OCA\Fonzie\Gateway\SentMessageMapper;
use OCA\Fonzie\Model\Attachment;
use OCA\Fonzie\Model\Direction;
use OCA\Fonzie\Model\Message;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Fixtures are shaped like SMSGate's GET /messages?includeContent=true.
 */
final class SentMessageMapperTest extends TestCase {
	public function testMapsASentTextMessage(): void {
		$mapper = new SentMessageMapper($this->createMock(LoggerInterface::class));

		$messages = $mapper->toMessages(json_decode('{
			"id": "gw-1",
			"createdAt": "2026-11-18T10:00:00.000-08:00",
			"recipients": [{"phoneNumber": "(555) 555-0199", "state": "Delivered"}],
			"textMessage": {"text": "hi"}
		}'));

		$this->assertEquals(
			[new Message('+15555550199', 'hi', Direction::Outgoing, strtotime('2026-11-18T10:00:00.000-08:00'), [], 'gw-1')],
			$messages,
		);
	}

	public function testMapsASentMmsWithItsAttachments(): void {
		$mapper = new SentMessageMapper($this->createMock(LoggerInterface::class));

		$messages = $mapper->toMessages(json_decode('{
			"id": "gw-2",
			"createdAt": "2026-11-18T10:00:00.000-08:00",
			"recipients": [{"phoneNumber": "+15555550199", "state": "Sent"}],
			"mmsMessage": {"text": "test048", "attachments": [{"contentType": "image/jpeg", "name": "test048.jpg", "data": "YWJj"}]}
		}'));

		$this->assertEquals(
			[new Message('+15555550199', 'test048', Direction::Outgoing, strtotime('2026-11-18T10:00:00.000-08:00'), [new Attachment('image/jpeg', 'test048.jpg', 'YWJj')], 'gw-2')],
			$messages,
		);
	}

	public function testSkipsMessagesWithNeitherTextNorMms(): void {
		$mapper = new SentMessageMapper($this->createMock(LoggerInterface::class));

		$messages = $mapper->toMessages(json_decode('{
			"id": "gw-3",
			"createdAt": "2026-11-18T10:00:00.000-08:00",
			"recipients": [{"phoneNumber": "+15555550199", "state": "Sent"}],
			"dataMessage": {"data": "AAEC", "port": 53739}
		}'));

		$this->assertSame([], $messages);
	}

	public function testSkipsAndLogsMessagesWithAnUnparseableDate(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning');
		$mapper = new SentMessageMapper($logger);

		$messages = $mapper->toMessages(json_decode('{
			"id": "gw-4",
			"createdAt": "not-a-date",
			"recipients": [{"phoneNumber": "+15555550199", "state": "Sent"}],
			"textMessage": {"text": "hi"}
		}'));

		$this->assertSame([], $messages);
	}
}
