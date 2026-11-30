<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Nct\Gateway;

use AndroidSmsGateway\Client;
use RuntimeException;

/**
 * The SDK's ListMessages() drops sent MMS content (MessageState has no
 * mmsMessage, as of v2.6.4), so this lists them as raw decoded JSON instead.
 */
final class RawSentMessagesClient extends Client {
	/** @return list<object> */
	public function listSentMessages(): array {
		$response = $this->sendRequest('GET', '/messages?includeContent=true');
		if (!is_array($response)) {
			throw new RuntimeException('Invalid response');
		}

		return array_values($response);
	}
}
