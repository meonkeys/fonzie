<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Model;

/**
 * Normalizes to +<countrycode><number>, e.g. +999999999999.
 * Assumes a bare 10-digit number is a US/Canada number missing its "1".
 * Short codes (fewer digits, no "+") and alphanumeric senders aren't phone
 * numbers, so they get no country code.
 */
final class PhoneNumber {
	public static function normalize(string $raw): string {
		$raw = trim($raw);
		if (preg_match('/\p{L}/u', $raw)) {
			return $raw;
		}

		$digits = preg_replace('/\D+/', '', $raw);
		if (strlen($digits) < 10 && !str_starts_with($raw, '+')) {
			return $digits;
		}

		if (strlen($digits) === 10) {
			$digits = '1' . $digits;
		}

		return '+' . $digits;
	}
}
