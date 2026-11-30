<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Nct\Tests\Unit\Service;

use OCA\Nct\Model\Attachment;
use OCA\Nct\Model\Direction;
use OCA\Nct\Model\Message;
use OCA\Nct\Service\MessageService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MessageServiceTest extends TestCase {
	public function testSendingPersistsAndReturnsAnOutgoingMessage(): void {
		$repository = new InMemoryMessageRepository();
		$gateway = new InMemoryGatewayClient();
		$service = new MessageService($repository, $gateway, new InMemoryLockingProvider());

		$sent = $service->sendMessage('+15551234567', 'hi');

		$this->assertSame('+15551234567', $sent->address);
		$this->assertSame('hi', $sent->body);
		$this->assertSame(Direction::Outgoing, $sent->direction);
		$this->assertSame([$sent], $repository->messages);
		$this->assertSame([['address' => '+15551234567', 'body' => 'hi', 'attachments' => []]], $gateway->sent);
	}

	public function testSendingNormalizesTheAddress(): void {
		$repository = new InMemoryMessageRepository();
		$gateway = new InMemoryGatewayClient();
		$service = new MessageService($repository, $gateway, new InMemoryLockingProvider());

		$sent = $service->sendMessage('(555) 123-4567', 'hi');

		$this->assertSame('+15551234567', $sent->address);
		$this->assertSame([['address' => '+15551234567', 'body' => 'hi', 'attachments' => []]], $gateway->sent);
	}

	public function testRefreshingAsksTheGatewayToReimportTheLast48Hours(): void {
		$gateway = new InMemoryGatewayClient();
		$service = new MessageService(new InMemoryMessageRepository(), $gateway, new InMemoryLockingProvider());

		$service->refreshGatewayInbox();

		$this->assertCount(1, $gateway->refreshes);
		['since' => $since, 'until' => $until] = $gateway->refreshes[0];
		$this->assertSame(48 * 3600, $until->getTimestamp() - $since->getTimestamp());
		$this->assertEqualsWithDelta(time(), $until->getTimestamp(), 5);
	}

	public function testListingGroupsWhatTheRepositoryHoldsWithoutTouchingTheGateway(): void {
		$repository = new InMemoryMessageRepository();
		$repository->messages = [
			new Message('+15551234567', 'hi', Direction::Incoming, 100),
			new Message('+15551234567', 'hello', Direction::Outgoing, 200),
		];
		$gateway = new InMemoryGatewayClient();
		$gateway->incomingToFetch = [new Message('+19999999999', 'should not appear', Direction::Incoming, 999)];
		$service = new MessageService($repository, $gateway, new InMemoryLockingProvider());

		$conversations = $service->listConversations();

		$this->assertCount(1, $conversations);
		$this->assertSame('+15551234567', $conversations[0]->address);
		$this->assertCount(2, $conversations[0]->messages);
	}

	public function testSyncingPullsNewMessagesFromTheGatewayAndPersistsThem(): void {
		$repository = new InMemoryMessageRepository();
		$gateway = new InMemoryGatewayClient();
		$gateway->incomingToFetch = [new Message('+15551234567', 'incoming', Direction::Incoming, 300)];
		$service = new MessageService($repository, $gateway, new InMemoryLockingProvider());

		$synced = $service->syncMessages();

		$this->assertSame(1, $synced);
		$this->assertSame($gateway->incomingToFetch, $repository->messages);
	}

	public function testSyncingDoesNotDuplicateMessagesAlreadyKnown(): void {
		$repository = new InMemoryMessageRepository();
		$known = new Message('+15551234567', 'already here', Direction::Incoming, 300);
		$repository->messages = [$known];
		$gateway = new InMemoryGatewayClient();
		$gateway->incomingToFetch = [$known];
		$service = new MessageService($repository, $gateway, new InMemoryLockingProvider());

		$synced = $service->syncMessages();

		$this->assertSame(0, $synced);
		$this->assertSame([$known], $repository->messages);
	}

	public function testReceivingANewMessagePersistsIt(): void {
		$repository = new InMemoryMessageRepository();
		$service = new MessageService($repository, new InMemoryGatewayClient(), new InMemoryLockingProvider());
		$message = new Message('+15551234567', 'pushed via webhook', Direction::Incoming, 400);

		$service->receiveMessage($message);

		$this->assertSame([$message], $repository->messages);
	}

	public function testReceivingAnAlreadyKnownMessageDoesNotDuplicateIt(): void {
		$repository = new InMemoryMessageRepository();
		$known = new Message('+15551234567', 'already here', Direction::Incoming, 300);
		$repository->messages = [$known];
		$service = new MessageService($repository, new InMemoryGatewayClient(), new InMemoryLockingProvider());

		$service->receiveMessage($known);

		$this->assertSame([$known], $repository->messages);
	}

	public function testSendingWithAttachmentsPersistsAndForwardsThem(): void {
		$repository = new InMemoryMessageRepository();
		$gateway = new InMemoryGatewayClient();
		$service = new MessageService($repository, $gateway, new InMemoryLockingProvider());
		$attachments = [new Attachment('image/jpeg', 'photo.jpg', 'YQ==')];

		$sent = $service->sendMessage('+15551234567', '', $attachments);

		$this->assertSame($attachments, $sent->attachments);
		$this->assertSame([$sent], $repository->messages);
		$this->assertSame($attachments, $gateway->sent[0]['attachments']);
	}

	public function testSyncingTreatsTwoAttachmentBearingMessagesWithTheSameEmptyBodyAndTimestampAsDistinct(): void {
		$repository = new InMemoryMessageRepository();
		$first = new Message('+15551234567', '', Direction::Incoming, 300, [new Attachment('image/jpeg', 'a.jpg', 'YQ==')]);
		$second = new Message('+15551234567', '', Direction::Incoming, 300, [new Attachment('image/jpeg', 'b.jpg', 'Yg==')]);
		$gateway = new InMemoryGatewayClient();
		$gateway->incomingToFetch = [$first, $second];
		$service = new MessageService($repository, $gateway, new InMemoryLockingProvider());

		$synced = $service->syncMessages();

		$this->assertSame(2, $synced);
		$this->assertSame([$first, $second], $repository->messages);
	}

	public function testSyncingDownloadsAttachmentBytesBeforePersisting(): void {
		$repository = new InMemoryMessageRepository();
		$gateway = new InMemoryGatewayClient();
		$gateway->incomingToFetch = [new Message('+15551234567', '', Direction::Incoming, 300, [new Attachment('image/jpeg', '123_1.jpeg', null, 'msg-1', 2)])];
		$gateway->attachmentBytes['msg-1:2'] = 'YWJj';
		$service = new MessageService($repository, $gateway, new InMemoryLockingProvider());

		$service->syncMessages();

		$this->assertEquals(
			[new Attachment('image/jpeg', '123_1.jpeg', 'YWJj', 'msg-1', 2)],
			$repository->messages[0]->attachments,
		);
	}

	public function testSyncingDoesNotRedownloadAnAttachmentAlreadyStored(): void {
		$repository = new InMemoryMessageRepository();
		$repository->messages = [new Message('+15551234567', '', Direction::Incoming, 300, [new Attachment('image/jpeg', '123_1.jpeg', 'YWJj', 'msg-1', 2)])];
		$gateway = new InMemoryGatewayClient();
		$gateway->incomingToFetch = [new Message('+15551234567', '', Direction::Incoming, 300, [new Attachment('image/jpeg', '123_1.jpeg', null, 'msg-1', 2)])];
		$service = new MessageService($repository, $gateway, new InMemoryLockingProvider());

		$synced = $service->syncMessages();

		$this->assertSame(0, $synced);
		$this->assertSame([], $gateway->attachmentDownloads);
	}

	public function testFlushingThenSyncingRefetchesWhatTheGatewayStillHas(): void {
		$repository = new InMemoryMessageRepository();
		$repository->messages = [
			new Message('+15551234567', 'incoming', Direction::Incoming, 100),
			new Message('+15551234567', 'outgoing', Direction::Outgoing, 200),
		];
		$gateway = new InMemoryGatewayClient();
		$gateway->incomingToFetch = [new Message('+15551234567', 'incoming', Direction::Incoming, 100)];
		$service = new MessageService($repository, $gateway, new InMemoryLockingProvider());

		$flushed = $service->flushMessages();
		$synced = $service->syncMessages();

		$this->assertSame(2, $flushed);
		$this->assertSame(1, $synced);
		$this->assertEquals($gateway->incomingToFetch, $repository->messages);
	}

	public function testSendingRemembersTheGatewaysIdForTheMessage(): void {
		$repository = new InMemoryMessageRepository();
		$service = new MessageService($repository, new InMemoryGatewayClient(), new InMemoryLockingProvider());

		$sent = $service->sendMessage('+15551234567', 'hi');

		$this->assertSame('gw-sent-1', $sent->gatewayId);
	}

	public function testSyncingPullsMessagesSentFromThePhone(): void {
		$repository = new InMemoryMessageRepository();
		$gateway = new InMemoryGatewayClient();
		$gateway->sentToFetch = [new Message('+15551234567', 'sent from phone', Direction::Outgoing, 300, [], 'gw-9')];
		$service = new MessageService($repository, $gateway, new InMemoryLockingProvider());

		$synced = $service->syncMessages();

		$this->assertSame(1, $synced);
		$this->assertSame($gateway->sentToFetch, $repository->messages);
	}

	public function testSyncingDoesNotDuplicateAMessageSentFromNextcloud(): void {
		$repository = new InMemoryMessageRepository();
		$gateway = new InMemoryGatewayClient();
		$service = new MessageService($repository, $gateway, new InMemoryLockingProvider());
		$sent = $service->sendMessage('+15551234567', 'hi');
		// The phone timestamps it a little differently than Nextcloud did.
		$gateway->sentToFetch = [new Message('+15551234567', 'hi', Direction::Outgoing, $sent->sentAt + 2, [], $sent->gatewayId)];

		$synced = $service->syncMessages();

		$this->assertSame(0, $synced);
		$this->assertSame([$sent], $repository->messages);
	}

	public function testASyncStartedWhileAnotherIsRunningStoresNothing(): void {
		$repository = new InMemoryMessageRepository();
		$gateway = new InMemoryGatewayClient();
		$gateway->incomingToFetch = [new Message('+15551234567', 'incoming', Direction::Incoming, 300)];
		$service = new MessageService($repository, $gateway, new InMemoryLockingProvider());
		$concurrentSynced = null;
		$gateway->duringFetch = function () use ($service, &$concurrentSynced): void {
			$concurrentSynced = $service->syncMessages();
		};

		$synced = $service->syncMessages();

		$this->assertSame(0, $concurrentSynced);
		$this->assertSame(1, $synced);
		$this->assertCount(1, $repository->messages);
	}

	public function testAFailedSyncDoesNotBlockTheNextOne(): void {
		$repository = new InMemoryMessageRepository();
		$gateway = new InMemoryGatewayClient();
		$gateway->incomingToFetch = [new Message('+15551234567', 'incoming', Direction::Incoming, 300)];
		$service = new MessageService($repository, $gateway, new InMemoryLockingProvider());
		$gateway->fetchError = new RuntimeException('phone is off');
		try {
			$service->syncMessages();
		} catch (RuntimeException) {
		}
		$gateway->fetchError = null;

		$synced = $service->syncMessages();

		$this->assertSame(1, $synced);
	}

	public function testSyncingFetchesSentMessagesFromAnHourBeforeTheNewestStoredOne(): void {
		$repository = new InMemoryMessageRepository();
		$repository->messages = [
			new Message('+15551234567', 'older', Direction::Outgoing, 10_000),
			new Message('+15551234567', 'newest', Direction::Outgoing, 20_000),
			new Message('+15551234567', 'incoming is ignored', Direction::Incoming, 30_000),
		];
		$gateway = new InMemoryGatewayClient();
		$service = new MessageService($repository, $gateway, new InMemoryLockingProvider());

		$service->syncMessages();

		$this->assertSame(20_000 - 3600, $gateway->sentFetchesSince[0]?->getTimestamp());
	}

	public function testSyncingFetchesAllSentMessagesWhenNoneAreStored(): void {
		$gateway = new InMemoryGatewayClient();
		$service = new MessageService(new InMemoryMessageRepository(), $gateway, new InMemoryLockingProvider());

		$service->syncMessages();

		$this->assertSame([null], $gateway->sentFetchesSince);
	}
}
