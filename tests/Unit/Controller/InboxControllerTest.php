<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Tests\Unit\Controller;

use OCA\Fonzie\Controller\InboxController;
use OCA\Fonzie\Service\ContactLookup;
use OCA\Fonzie\Service\MessageService;
use OCA\Fonzie\Service\OutboxService;
use OCA\Fonzie\Tests\Unit\Service\InMemoryMessageRepository;
use OCA\Fonzie\Tests\Unit\Service\InMemoryOutboxRepository;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

final class InboxControllerTest extends TestCase {
	public function testContactAddressesAreStringsEvenWhenAllDigits(): void {
		$contacts = $this->createStub(ContactLookup::class);
		// PHP turns numeric-string array keys into ints, e.g. SMS short codes.
		$contacts->method('all')->willReturn(json_decode('{"12345":"Pharmacy"}', true));
		$messages = new InMemoryMessageRepository();
		$controller = new InboxController(
			'fonzie',
			$this->createStub(IRequest::class),
			new MessageService($messages),
			new OutboxService(new InMemoryOutboxRepository(), $messages),
			$contacts,
			'alice',
		);

		$this->assertSame([['address' => '12345', 'name' => 'Pharmacy']], $controller->contacts()->getData());
	}
}
