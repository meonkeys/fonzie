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
 * @template-extends QBMapper<AttachmentEntity>
 */
final class AttachmentMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'fonzie_attachments', AttachmentEntity::class);
	}

	public function saveFor(int $messageId, Attachment $attachment): void {
		$entity = new AttachmentEntity();
		$entity->setMessageId($messageId);
		$entity->setContentType($attachment->contentType);
		$entity->setName($attachment->name);
		$entity->setData($attachment->data);
		$entity->setGatewayMessageId($attachment->gatewayMessageId);
		$entity->setPartId($attachment->partId);
		$this->insert($entity);
	}

	public function deleteAll(): void {
		$this->db->getQueryBuilder()->delete($this->getTableName())->executeStatement();
	}

	/**
	 * @param list<int> $messageIds
	 * @return array<int, list<Attachment>> keyed by message_id
	 */
	public function findByMessageIds(array $messageIds): array {
		if ($messageIds === []) {
			return [];
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->in('message_id', $qb->createNamedParameter($messageIds, IQueryBuilder::PARAM_INT_ARRAY)));

		$byMessageId = [];
		foreach ($this->findEntities($qb) as $entity) {
			$byMessageId[$entity->getMessageId()][] = new Attachment(
				$entity->getContentType(),
				$entity->getName(),
				$entity->getData(),
				$entity->getGatewayMessageId(),
				$entity->getPartId(),
			);
		}

		return $byMessageId;
	}
}
