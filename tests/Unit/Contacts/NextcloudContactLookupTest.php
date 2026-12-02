<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Tests\Unit\Contacts;

use OCA\Fonzie\Contacts\NextcloudContactLookup;
use OCP\Contacts\IManager;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;

final class NextcloudContactLookupTest extends TestCase {
	public function testMapsNormalizedNumbersToNames(): void {
		$lookup = $this->lookupWith([
			['FN' => 'Alice', 'TEL' => ['(555) 123-4567', '+1 555 765 4321']],
			['TEL' => ['555-000-0000']],
		]);

		$this->assertSame('Alice', $lookup->nameFor('+15551234567'));
		$this->assertSame('Alice', $lookup->nameFor('+15557654321'));
		$this->assertNull($lookup->nameFor('+15550000000'));
	}

	public function testNoSessionUserMeansNoContacts(): void {
		$session = $this->createStub(IUserSession::class);
		$session->method('getUser')->willReturn(null);
		$manager = $this->createMock(IManager::class);
		$manager->expects($this->never())->method('search');

		$this->assertSame([], (new NextcloudContactLookup($manager, $session))->all());
	}

	/** @param list<array<string, mixed>> $contacts */
	private function lookupWith(array $contacts): NextcloudContactLookup {
		$session = $this->createStub(IUserSession::class);
		$session->method('getUser')->willReturn($this->createStub(IUser::class));
		$manager = $this->createStub(IManager::class);
		$manager->method('search')->willReturn($contacts);

		return new NextcloudContactLookup($manager, $session);
	}
}
