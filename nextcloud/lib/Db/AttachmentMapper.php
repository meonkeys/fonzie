<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Db;

use OCA\Fonzie\Model\Attachment;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * An attachment belongs to either a message or an outbox item: $owner is
 * the column that says which ('message_id' or 'outbox_id').
 *
 * @template-extends QBMapper<AttachmentEntity>
 */
final class AttachmentMapper extends QBMapper {
	public const string MESSAGE = 'message_id';
	public const string OUTBOX = 'outbox_id';

	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'fonzie_attachments', AttachmentEntity::class);
	}

	/**
	 * @param self::MESSAGE|self::OUTBOX $owner
	 * @param list<Attachment> $attachments
	 */
	public function saveFor(string $owner, int $ownerId, array $attachments): void {
		foreach ($attachments as $attachment) {
			$entity = new AttachmentEntity();
			$owner === self::MESSAGE ? $entity->setMessageId($ownerId) : $entity->setOutboxId($ownerId);
			$entity->setContentType($attachment->contentType);
			$entity->setName($attachment->name);
			$entity->setData($attachment->data);
			$this->insert($entity);
		}
	}

	/**
	 * @param self::MESSAGE|self::OUTBOX $owner
	 * @param list<int> $ownerIds
	 * @return array<int, list<Attachment>> keyed by owner ID
	 */
	public function findFor(string $owner, array $ownerIds): array {
		if ($ownerIds === []) {
			return [];
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->in($owner, $qb->createNamedParameter($ownerIds, IQueryBuilder::PARAM_INT_ARRAY)))
			->orderBy('id');

		$byOwner = [];
		foreach ($this->findEntities($qb) as $entity) {
			$ownerId = $owner === self::MESSAGE ? $entity->getMessageId() : $entity->getOutboxId();
			$byOwner[(int)$ownerId][] = new Attachment($entity->getContentType(), $entity->getName(), self::text($entity->getData()));
		}

		return $byOwner;
	}

	/** @param self::MESSAGE|self::OUTBOX $owner */
	public function deleteFor(string $owner, int $ownerId): void {
		$qb = $this->db->getQueryBuilder();
		$qb->delete($this->getTableName())
			->where($qb->expr()->eq($owner, $qb->createNamedParameter($ownerId, IQueryBuilder::PARAM_INT)))
			->executeStatement();
	}

	/**
	 * Some databases (e.g. PostgreSQL) hand BLOBs back as streams.
	 *
	 * @param mixed $data
	 */
	private static function text($data): string {
		return is_resource($data) ? (string)stream_get_contents($data) : (string)$data;
	}
}
