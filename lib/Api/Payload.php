<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Api;

use InvalidArgumentException;
use OCA\Fonzie\Model\Attachment;
use OCA\Fonzie\Model\Direction;
use OCA\Fonzie\Model\Message;
use OCA\Fonzie\Model\Participants;
use OCA\Fonzie\Model\PhoneNumber;

/**
 * Turns decoded JSON from clients into models, or throws
 * InvalidArgumentException explaining what's wrong.
 */
final class Payload {
	public static function message(mixed $json): Message {
		$json = self::object($json, 'message');
		$direction = Direction::tryFrom(self::string($json, 'direction'))
			?? throw new InvalidArgumentException('direction must be "in" or "out"');
		$sender = $direction === Direction::Incoming ? PhoneNumber::normalize(self::string($json, 'sender')) : null;

		return new Message(
			self::string($json, 'phoneId'),
			self::participants($json['participants'] ?? null),
			$direction,
			$sender,
			self::string($json, 'body', allowEmpty: true),
			self::int($json, 'sentAt'),
			self::attachments($json['attachments'] ?? []),
		);
	}

	public static function participants(mixed $json): Participants {
		if (!is_array($json) || !array_is_list($json) || array_filter($json, is_string(...)) !== $json) {
			throw new InvalidArgumentException('participants must be a list of addresses');
		}

		return Participants::of($json);
	}

	/**
	 * Like participants(), but for sending: you can receive a text from
	 * "AMAZON", but you can't text it back.
	 */
	public static function recipients(mixed $json): Participants {
		$participants = self::participants($json);
		foreach ($participants->addresses as $address) {
			if (!preg_match('/^\+?\d+$/', $address)) {
				throw new InvalidArgumentException("\"$address\" is not a phone number");
			}
		}

		return $participants;
	}

	/** @return list<Attachment> */
	public static function attachments(mixed $json): array {
		if (!is_array($json) || !array_is_list($json)) {
			throw new InvalidArgumentException('attachments must be a list');
		}

		return array_map(static function (mixed $a): Attachment {
			$a = self::object($a, 'attachment');
			$data = self::string($a, 'data');
			if (base64_decode($data, true) === false) {
				throw new InvalidArgumentException('attachment data must be base64');
			}

			$name = $a['name'] ?? null;
			return new Attachment(self::string($a, 'contentType'), is_string($name) ? $name : null, $data);
		}, $json);
	}

	/** @return array<array-key, mixed> */
	private static function object(mixed $json, string $what): array {
		if (!is_array($json)) {
			throw new InvalidArgumentException("$what must be an object");
		}

		return $json;
	}

	/** @param array<array-key, mixed> $json */
	private static function string(array $json, string $key, bool $allowEmpty = false): string {
		$value = $json[$key] ?? null;
		if (!is_string($value) || (!$allowEmpty && $value === '')) {
			throw new InvalidArgumentException("$key must be a non-empty string");
		}

		return $value;
	}

	/** @param array<array-key, mixed> $json */
	private static function int(array $json, string $key): int {
		$value = $json[$key] ?? null;
		if (!is_int($value)) {
			throw new InvalidArgumentException("$key must be an integer");
		}

		return $value;
	}
}
