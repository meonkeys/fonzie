<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Gateway;

use OCA\Fonzie\Model\Attachment;
use OCA\Fonzie\Model\Direction;
use OCA\Fonzie\Model\Message;
use OCA\Fonzie\Model\PhoneNumber;
use Psr\Log\LoggerInterface;

/**
 * Maps raw JSON from SMSGate's GET /messages rather than the SDK's
 * MessageState, which drops mmsMessage.
 */
final class SentMessageMapper {
	public function __construct(
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * One Message per recipient. Skips data messages.
	 *
	 * @return list<Message>
	 */
	public function toMessages(object $sent): array {
		if (isset($sent->textMessage)) {
			$body = (string)$sent->textMessage->text;
			$attachments = [];
		} elseif (isset($sent->mmsMessage)) {
			$body = (string)($sent->mmsMessage->text ?? '');
			$attachments = array_values(array_map(
				static fn (object $a) => new Attachment((string)$a->contentType, isset($a->name) ? (string)$a->name : null, (string)$a->data),
				$sent->mmsMessage->attachments ?? [],
			));
		} else {
			return [];
		}

		$sentAt = strtotime((string)($sent->createdAt ?? ''));
		if ($sentAt === false) {
			$this->logger->warning('Skipping SMSGate sent message with an unparseable date', [
				'app' => 'fonzie',
				'id' => $sent->id,
				'createdAt' => $sent->createdAt ?? null,
			]);
			return [];
		}

		return array_values(array_map(
			static fn (object $r) => new Message(
				PhoneNumber::normalize((string)$r->phoneNumber),
				$body,
				Direction::Outgoing,
				$sentAt,
				$attachments,
				(string)$sent->id,
			),
			$sent->recipients,
		));
	}
}
