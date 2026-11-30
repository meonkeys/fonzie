<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Tests\Unit\Service;

use OCA\Fonzie\Model\Attachment;
use OCA\Fonzie\Model\Direction;
use OCA\Fonzie\Model\OutboxStatus;
use OCA\Fonzie\Model\Participants;
use OCA\Fonzie\Service\MessageService;
use OCA\Fonzie\Service\NotFoundException;
use OCA\Fonzie\Service\OutboxService;
use OCA\Fonzie\Tests\Unit\Model\Messages;
use Override;
use PHPUnit\Framework\TestCase;

/**
 * Messages written in the web UI wait in the outbox until the phone sends them.
 */
final class OutboxServiceTest extends TestCase {
	private InMemoryMessageRepository $messages;
	private OutboxService $outbox;

	#[Override]
	protected function setUp(): void {
		$this->messages = new InMemoryMessageRepository();
		$this->outbox = new OutboxService(new InMemoryOutboxRepository(), $this->messages);
	}

	public function testQueuedMessageWaitsForThePhone(): void {
		$item = $this->outbox->enqueue('alice', Participants::of(['5550000002', '5550000001']), 'hi all');

		$this->assertSame(OutboxStatus::Queued, $item->status);
		$this->assertSame('+15550000001,+15550000002', $item->participants->key());
		$this->assertEquals([$item], $this->outbox->pending('alice'));
	}

	public function testThePhoneClaimsEachMessageOnlyOnce(): void {
		$this->outbox->enqueue('alice', Participants::of(['5550000001']), 'hi');

		$claimed = $this->outbox->claim('alice');

		$this->assertCount(1, $claimed);
		$this->assertSame(OutboxStatus::Claimed, $claimed[0]->status);
		$this->assertSame([], $this->outbox->claim('alice'));
	}

	public function testSentMessageLeavesTheOutboxAndJoinsTheConversation(): void {
		$attachment = new Attachment('image/png', 'a.png', 'AAAA');
		$item = $this->outbox->enqueue('alice', Participants::of(['5550000001']), 'hi', [$attachment]);
		$this->outbox->claim('alice');

		$this->outbox->markSent('alice', $item->id, 'mms:42', 5000);

		$this->assertSame([], $this->outbox->pending('alice'));
		[$message] = $this->messages->findAll('alice');
		$this->assertSame('mms:42', $message->phoneId);
		$this->assertSame(Direction::Outgoing, $message->direction);
		$this->assertSame('hi', $message->body);
		$this->assertSame(5000, $message->sentAt);
		$this->assertEquals([$attachment], $message->attachments);
	}

	public function testPhoneAlsoUploadingTheSentMessageDoesNotDuplicateIt(): void {
		$item = $this->outbox->enqueue('alice', Participants::of(['5550000001']), 'hi');
		$this->outbox->claim('alice');
		$this->outbox->markSent('alice', $item->id, 'sms:42', 5000);

		(new MessageService($this->messages))->ingest('alice', [Messages::outgoing('+15550000001', 'hi', 5001, 'sms:42')]);

		$this->assertCount(1, $this->messages->findAll('alice'));
	}

	public function testSentWithoutAPhoneIdLeavesItToThePhonesUpload(): void {
		$item = $this->outbox->enqueue('alice', Participants::of(['5550000001']), 'hi');
		$this->outbox->claim('alice');

		$this->outbox->markSent('alice', $item->id, null, 5000);

		$this->assertSame([], $this->outbox->pending('alice'));
		$this->assertSame([], $this->messages->findAll('alice'));
	}

	public function testFailedMessageStaysVisibleWithItsErrorAndIsNotRetried(): void {
		$item = $this->outbox->enqueue('alice', Participants::of(['5550000001']), 'hi');
		$this->outbox->claim('alice');

		$this->outbox->markFailed('alice', $item->id, 'no signal');

		[$failed] = $this->outbox->pending('alice');
		$this->assertSame(OutboxStatus::Failed, $failed->status);
		$this->assertSame('no signal', $failed->error);
		$this->assertSame([], $this->outbox->claim('alice'));
	}

	public function testUsersCannotTouchEachOthersOutbox(): void {
		$item = $this->outbox->enqueue('alice', Participants::of(['5550000001']), 'hi');

		$this->assertSame([], $this->outbox->claim('bob'));
		$this->expectException(NotFoundException::class);
		$this->outbox->markSent('bob', $item->id, 'sms:1', 5000);
	}
}
