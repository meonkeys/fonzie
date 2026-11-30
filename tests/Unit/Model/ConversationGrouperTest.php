<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Tests\Unit\Model;

use OCA\Fonzie\Model\Conversation;
use OCA\Fonzie\Model\ConversationGrouper;
use OCA\Fonzie\Model\Message;
use PHPUnit\Framework\TestCase;

/**
 * The phone sends us a flat list of messages. The UI wants a list of
 * conversations (one per set of participants), most recently active first.
 */
final class ConversationGrouperTest extends TestCase {
	public function testNoMessagesMeansNoConversations(): void {
		$this->assertSame([], ConversationGrouper::group([]));
	}

	public function testMessagesWithTheSameParticipantsShareAConversation(): void {
		$conversations = ConversationGrouper::group([
			Messages::incoming('+15550000001,+15550000002', 'hi', 100),
			Messages::outgoing('+15550000002,+15550000001', 'hello!', 200),
		]);

		$this->assertCount(1, $conversations);
		$this->assertCount(2, $conversations[0]->messages);
	}

	public function testAGroupIsSeparateFromAOneOnOneWithOneOfItsMembers(): void {
		$conversations = ConversationGrouper::group([
			Messages::incoming('+15550000001', 'just us', 100),
			Messages::incoming('+15550000001,+15550000002', 'all of us', 200),
		]);

		$this->assertSame(['+15550000001,+15550000002', '+15550000001'], self::keys($conversations));
	}

	public function testMessagesInAConversationAreOldestFirst(): void {
		$conversations = ConversationGrouper::group([
			Messages::incoming('+15551234567', 'second', 200),
			Messages::outgoing('+15551234567', 'first', 100),
		]);

		$bodies = array_map(fn (Message $m) => $m->body, $conversations[0]->messages);
		$this->assertSame(['first', 'second'], $bodies);
	}

	public function testMostRecentlyActiveConversationComesFirst(): void {
		$conversations = ConversationGrouper::group([
			Messages::incoming('+15550000001', 'old news', 100),
			Messages::incoming('+15550000002', 'fresh', 300),
			Messages::outgoing('+15550000001', 'still older', 200),
		]);

		$this->assertSame(['+15550000002', '+15550000001'], self::keys($conversations));
	}

	public function testLatestMessageIsTheNewestOne(): void {
		$conversations = ConversationGrouper::group([
			Messages::incoming('+15551234567', 'newest', 300),
			Messages::incoming('+15551234567', 'oldest', 100),
		]);

		$this->assertSame('newest', $conversations[0]->latest()->body);
	}

	/**
	 * @param list<Conversation> $conversations
	 * @return list<string>
	 */
	private static function keys(array $conversations): array {
		return array_map(fn (Conversation $c) => $c->participants->key(), $conversations);
	}
}
