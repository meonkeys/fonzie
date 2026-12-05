<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Db;

use OCA\Fonzie\Model\Attachment;
use OCA\Fonzie\Model\Direction;
use OCA\Fonzie\Model\Message;
use OCA\Fonzie\Model\Participants;
use OCA\Fonzie\Service\MessageRepository;
use OCA\Fonzie\Service\NotFoundException;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\Exception;
use OCP\IDBConnection;
use Override;
use Throwable;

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

	/**
	 * Relies on the (user_id, phone_id) unique index rather than checking
	 * first, so two uploads racing each other can't both store it.
	 */
	#[Override]
	public function saveIfNew(string $userId, Message $message): bool {
		$entity = new MessageEntity();
		$entity->setUserId($userId);
		self::fill($entity, $message);

		$this->db->beginTransaction();
		try {
			$this->insert($entity);
			$this->attachments->saveFor(AttachmentMapper::MESSAGE, $entity->getId(), $message->attachments);
			$this->db->commit();
			return true;
		} catch (Exception $e) {
			$this->db->rollBack();
			if ($e->getReason() === Exception::REASON_UNIQUE_CONSTRAINT_VIOLATION) {
				return false;
			}
			throw $e;
		} catch (Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}

	/** @return list<Message> */
	#[Override]
	public function findAll(string $userId): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)));

		$entities = $this->findEntities($qb);
		$attachments = $this->attachments->findFor(
			AttachmentMapper::MESSAGE,
			array_map(static fn (MessageEntity $e) => $e->getId(), $entities),
		);

		return array_map(
			static fn (MessageEntity $e) => self::toMessage($e, $attachments[$e->getId()] ?? []),
			$entities,
		);
	}

	#[Override]
	public function findByPhoneId(string $userId, string $phoneId): ?Message {
		$entity = $this->findEntityByPhoneId($userId, $phoneId);
		if ($entity === null) {
			return null;
		}

		$attachments = $this->attachments->findFor(AttachmentMapper::MESSAGE, [$entity->getId()]);
		return self::toMessage($entity, $attachments[$entity->getId()] ?? []);
	}

	#[Override]
	public function replace(string $userId, Message $message): void {
		$entity = $this->findEntityByPhoneId($userId, $message->phoneId)
			?? throw new NotFoundException("no message {$message->phoneId}");
		self::fill($entity, $message);

		$this->db->beginTransaction();
		try {
			$this->update($entity);
			$this->attachments->deleteFor(AttachmentMapper::MESSAGE, $entity->getId());
			$this->attachments->saveFor(AttachmentMapper::MESSAGE, $entity->getId(), $message->attachments);
			$this->db->commit();
		} catch (Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}
	}

	private function findEntityByPhoneId(string $userId, string $phoneId): ?MessageEntity {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)))
			->andWhere($qb->expr()->eq('phone_id', $qb->createNamedParameter($phoneId)));

		return $this->findEntities($qb)[0] ?? null;
	}

	private static function fill(MessageEntity $entity, Message $message): void {
		$entity->setPhoneId($message->phoneId);
		$entity->setParticipants($message->participants->key());
		$entity->setDirection($message->direction->value);
		$entity->setSender($message->sender);
		$entity->setBody($message->body);
		$entity->setSentAt($message->sentAt);
	}

	/** @param list<Attachment> $attachments */
	private static function toMessage(MessageEntity $e, array $attachments): Message {
		return new Message(
			$e->getPhoneId(),
			Participants::fromKey($e->getParticipants()),
			Direction::from($e->getDirection()),
			$e->getSender(),
			$e->getBody() ?? '',
			$e->getSentAt(),
			$attachments,
		);
	}
}
