<?php

declare(strict_types=1);

namespace OCA\Nct\Service;

use OCA\Nct\Model\Conversation;
use OCA\Nct\Model\ConversationGrouper;
use OCA\Nct\Model\Direction;
use OCA\Nct\Model\Message;
use OCA\Nct\Model\PhoneNumber;

final class MessageService {
	public function __construct(
		private readonly MessageRepository $repository,
		private readonly GatewayClient $gateway,
	) {
	}

	/** @return list<Conversation> */
	public function listConversations(): array {
		$messages = $this->repository->findAll();
		$known = [];
		foreach ($messages as $message) {
			$known[$this->dedupeKey($message)] = true;
		}

		foreach ($this->gateway->fetchMessages() as $incoming) {
			if (isset($known[$this->dedupeKey($incoming)])) {
				continue;
			}
			$this->repository->save($incoming);
			$messages[] = $incoming;
			$known[$this->dedupeKey($incoming)] = true;
		}

		return ConversationGrouper::group($messages);
	}

	public function sendMessage(string $address, string $body): Message {
		$address = PhoneNumber::normalize($address);
		$this->gateway->send($address, $body);
		$message = new Message($address, $body, Direction::Outgoing, time());
		$this->repository->save($message);
		return $message;
	}

	private function dedupeKey(Message $message): string {
		return "$message->address|$message->sentAt|$message->body";
	}
}
