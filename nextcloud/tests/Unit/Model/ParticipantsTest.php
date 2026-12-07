<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Tests\Unit\Model;

use InvalidArgumentException;
use OCA\Fonzie\Model\Participants;
use PHPUnit\Framework\TestCase;

/**
 * A conversation is identified by who's in it (not counting me), however the
 * phone happened to spell their numbers.
 */
final class ParticipantsTest extends TestCase {
	public function testSpellingAndOrderDoNotMatter(): void {
		$a = Participants::of(['+15550000002', '5550000001']);
		$b = Participants::of(['15550000001', '(555) 000-0002']);

		$this->assertSame($a->key(), $b->key());
		$this->assertSame(['+15550000001', '+15550000002'], $a->addresses);
	}

	public function testOrderIsTheSameWhateverTheMix(): void {
		$expected = Participants::of(['34012', 'AMAZON', '+15550000001'])->key();

		foreach ([['AMAZON', '+15550000001', '34012'], ['+15550000001', '34012', 'AMAZON']] as $raw) {
			$this->assertSame($expected, Participants::of($raw)->key());
		}
	}

	public function testDuplicatesCollapse(): void {
		$this->assertSame(['+15550000001'], Participants::of(['5550000001', '+15550000001'])->addresses);
	}

	public function testRoundTripsThroughItsKey(): void {
		$p = Participants::of(['+15550000002', '34012']);

		$this->assertEquals($p, Participants::fromKey($p->key()));
	}

	public function testNeedsSomeoneToTalkTo(): void {
		$this->expectException(InvalidArgumentException::class);
		Participants::of([' ']);
	}
}
