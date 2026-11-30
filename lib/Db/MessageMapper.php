<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Db;

use OCA\Fonzie\Model\Direction;
use OCA\Fonzie\Model\Message;
use OCA\Fonzie\Service\MessageRepository;
use OCP\AppFramework\Db\QBMapper;
use OCP\IDBConnection;
use Override;

/**
 * @template-extends QBMapper<MessageEntity>
 */
final class MessageMapper extends QBMapper implements MessageRepository {
	public function __construct(
		IDBConnection $db,
		private readonly AttachmentMapper $attachments,
	) {
		parent::__construct($db, 'fonzie_messages', MessageEntity::class);
	}

	#[Override]
	public function save(Message $message): void {
		$entity = new MessageEntity();
		$entity->setAddress($message->address);
		$entity->setBody($message->body);
		$entity->setDirection($message->direction->value);
		$entity->setSentAt($message->sentAt);
		$entity->setGatewayId($message->gatewayId);
		$this->insert($entity);

		foreach ($message->attachments as $attachment) {
			$this->attachments->saveFor($entity->getId(), $attachment);
		}
	}

	/** @return list<Message> */
	#[Override]
	public function findAll(): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')->from($this->getTableName());

		$entities = $this->findEntities($qb);
		$attachmentsByMessageId = $this->attachments->findByMessageIds(
			array_map(static fn (MessageEntity $entity) => $entity->getId(), $entities),
		);

		return array_map(
			fn (MessageEntity $entity) => new Message(
				$entity->getAddress(),
				$entity->getBody(),
				Direction::from($entity->getDirection()),
				$entity->getSentAt(),
				$attachmentsByMessageId[$entity->getId()] ?? [],
				$entity->getGatewayId(),
			),
			$entities,
		);
	}

	#[Override]
	public function deleteAll(): int {
		$this->attachments->deleteAll();

		return $this->db->getQueryBuilder()->delete($this->getTableName())->executeStatement();
	}
}
