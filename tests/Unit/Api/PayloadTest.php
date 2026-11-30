<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Tests\Unit\Api;

use InvalidArgumentException;
use OCA\Fonzie\Api\Payload;
use OCA\Fonzie\Model\Direction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PayloadTest extends TestCase {
	private const array INCOMING = [
		'phoneId' => 'mms:7',
		'participants' => ['2065550002', '+12065550001'],
		'direction' => 'in',
		'sender' => '12065550001',
		'body' => 'hi',
		'sentAt' => 1700000000123,
		'attachments' => [['contentType' => 'image/png', 'name' => 'a.png', 'data' => 'AAAA']],
	];

	public function testIncomingMessageIsNormalized(): void {
		$message = Payload::message(self::INCOMING);

		$this->assertSame('mms:7', $message->phoneId);
		$this->assertSame(['+12065550001', '+12065550002'], $message->participants->addresses);
		$this->assertSame(Direction::Incoming, $message->direction);
		$this->assertSame('+12065550001', $message->sender);
		$this->assertSame(1700000000123, $message->sentAt);
		$this->assertSame('image/png', $message->attachments[0]->contentType);
	}

	public function testOutgoingMessageHasNoSender(): void {
		$message = Payload::message(['direction' => 'out'] + self::INCOMING);

		$this->assertNull($message->sender);
	}

	/** @return array<string, array{array<string, mixed>}> */
	public static function invalidMessages(): array {
		return [
			'incoming without sender' => [['sender' => null] + self::INCOMING],
			'unknown direction' => [['direction' => 'sideways'] + self::INCOMING],
			'no phone ID' => [['phoneId' => ''] + self::INCOMING],
			'time as text' => [['sentAt' => '1700000000123'] + self::INCOMING],
			'nobody to talk to' => [['participants' => []] + self::INCOMING],
			'attachment not base64' => [['attachments' => [['contentType' => 'image/png', 'data' => 'not base64!']]] + self::INCOMING],
		];
	}

	/** @param array<string, mixed> $json */
	#[DataProvider('invalidMessages')]
	public function testInvalidMessageIsRejected(array $json): void {
		$this->expectException(InvalidArgumentException::class);
		Payload::message($json);
	}

	public function testRecipientsAreNormalized(): void {
		$this->assertSame(['+15550000001', '34012'], Payload::recipients(['(555) 000-0001', '34012'])->addresses);
	}

	public function testOnlyNumbersCanBeTexted(): void {
		$this->expectException(InvalidArgumentException::class);
		Payload::recipients(['+15550000001', 'NUMBER']);
	}
}
