<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Tests\Unit\Model;

use OCA\Fonzie\Model\Attachment;
use OCA\Fonzie\Model\Direction;
use OCA\Fonzie\Model\Message;
use OCA\Fonzie\Model\Participants;

/**
 * Test data builders, so tests only spell out what they care about.
 */
final class Messages {
	private static int $nextId = 1;

	/** @param list<Attachment> $attachments */
	public static function incoming(string $participants, string $body = 'hi', int $sentAt = 1000, ?string $phoneId = null, array $attachments = []): Message {
		$p = Participants::fromKey($participants);
		return new Message($phoneId ?? self::nextPhoneId(), $p, Direction::Incoming, $p->addresses[0], $body, $sentAt, $attachments);
	}

	/** @param list<Attachment> $attachments */
	public static function outgoing(string $participants, string $body = 'hi', int $sentAt = 1000, ?string $phoneId = null, array $attachments = []): Message {
		return new Message($phoneId ?? self::nextPhoneId(), Participants::fromKey($participants), Direction::Outgoing, null, $body, $sentAt, $attachments);
	}

	private static function nextPhoneId(): string {
		return 'sms:' . self::$nextId++;
	}
}
