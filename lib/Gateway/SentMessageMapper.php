<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Nct\Gateway;

use AndroidSmsGateway\Domain\MessageState;
use AndroidSmsGateway\Domain\RecipientState;
use OCA\Nct\Model\Direction;
use OCA\Nct\Model\Message;
use OCA\Nct\Model\PhoneNumber;
use Psr\Log\LoggerInterface;

final class SentMessageMapper {
	public function __construct(
		private readonly LoggerInterface $logger,
	) {
	}

	/**
	 * One Message per recipient. Skips messages the SDK gives no text for
	 * (it doesn't parse sent MMS content).
	 *
	 * @return list<Message>
	 */
	public function toMessages(MessageState $state): array {
		$text = $state->TextMessage()?->Text();
		if ($text === null) {
			return [];
		}

		$sentAt = strtotime($state->CreatedAt() ?? '');
		if ($sentAt === false) {
			$this->logger->warning('Skipping SMSGate sent message with an unparseable date', [
				'app' => 'nct',
				'id' => $state->ID(),
				'createdAt' => $state->CreatedAt(),
			]);
			return [];
		}

		return array_values(array_map(
			static fn (RecipientState $r) => new Message(
				PhoneNumber::normalize($r->PhoneNumber()),
				$text,
				Direction::Outgoing,
				$sentAt,
				[],
				$state->ID(),
			),
			$state->Recipients(),
		));
	}
}
