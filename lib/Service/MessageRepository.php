<?php

declare(strict_types=1);

namespace OCA\Nct\Service;

use OCA\Nct\Model\Message;

interface MessageRepository {
	public function save(Message $message): void;

	/** @return list<Message> */
	public function findAll(): array;
}
