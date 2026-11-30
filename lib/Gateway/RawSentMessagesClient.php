<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Gateway;

use AndroidSmsGateway\Client;
use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;

/**
 * The SDK's ListMessages() drops sent MMS content (MessageState has no
 * mmsMessage, as of v2.6.4), so this lists them as raw decoded JSON instead.
 */
final class RawSentMessagesClient extends Client {
	/**
	 * SMSGate ignores a `from` that isn't RFC 3339 and returns everything,
	 * and rejects one later than the phone's clock.
	 *
	 * @return list<object>
	 */
	public function listSentMessages(?DateTimeImmutable $since = null): array {
		$query = ['includeContent' => 'true'];
		if ($since !== null) {
			$query['from'] = $since->format(DateTimeInterface::RFC3339_EXTENDED);
		}
		$response = $this->sendRequest('GET', '/messages?' . http_build_query($query));
		if (!is_array($response)) {
			throw new RuntimeException('Invalid response');
		}

		return array_values($response);
	}
}
