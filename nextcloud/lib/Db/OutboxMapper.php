<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Db;

use OCA\Fonzie\Model\Attachment;
use OCA\Fonzie\Model\OutboxItem;
use OCA\Fonzie\Model\OutboxStatus;
use OCA\Fonzie\Model\Participants;
use OCA\Fonzie\Service\OutboxRepository;
use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use Override;
use Throwable;

/**
 * @template-extends QBMapper<OutboxEntity>
 */
final class OutboxMapper extends QBMapper implements OutboxRepository {
	public function __construct(
		IDBConnection $db,
		private readonly AttachmentMapper $attachments,
	) {
		parent::__construct($db, 'fonzie_outbox', OutboxEntity::class);
	}

	#[Override]
	public function add(string $userId, Participants $participants, string $body, array $attachments, int $createdAt): OutboxItem {
		$entity = new OutboxEntity();
		$entity->setUserId($userId);
		$entity->setParticipants($participants->key());
		$entity->setBody($body);
		$entity->setStatus(OutboxStatus::Queued->value);
		$entity->setCreatedAt($createdAt);

		$this->db->beginTransaction();
		try {
			$this->insert($entity);
			$this->attachments->saveFor(AttachmentMapper::OUTBOX, $entity->getId(), $attachments);
			$this->db->commit();
		} catch (Throwable $e) {
			$this->db->rollBack();
			throw $e;
		}

		return $this->toItem($entity, $attachments);
	}

	/**
	 * Each row is claimed with its own conditional UPDATE: if another request
	 * got there first, zero rows change and we skip it.
	 */
	#[Override]
	public function claimQueued(string $userId): array {
		$claimed = [];
		foreach ($this->findEntities($this->select($userId, OutboxStatus::Queued)) as $entity) {
			$qb = $this->db->getQueryBuilder();
			$changed = $qb->update($this->getTableName())
				->set('status', $qb->createNamedParameter(OutboxStatus::Claimed->value))
				->where($qb->expr()->eq('id', $qb->createNamedParameter($entity->getId(), IQueryBuilder::PARAM_INT)))
				->andWhere($qb->expr()->eq('status', $qb->createNamedParameter(OutboxStatus::Queued->value)))
				->executeStatement();
			if ($changed === 1) {
				$entity->setStatus(OutboxStatus::Claimed->value);
				$claimed[] = $entity;
			}
		}

		return $this->toItems($claimed);
	}

	#[Override]
	public function find(string $userId, int $id): ?OutboxItem {
		$qb = $this->select($userId);
		$qb->andWhere($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		try {
			return $this->toItems([$this->findEntity($qb)])[0];
		} catch (DoesNotExistException) {
			return null;
		}
	}

	#[Override]
	public function findAll(string $userId): array {
		return $this->toItems($this->findEntities($this->select($userId)));
	}

	#[Override]
	public function markFailed(string $userId, int $id, string $error): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update($this->getTableName())
			->set('status', $qb->createNamedParameter(OutboxStatus::Failed->value))
			->set('error', $qb->createNamedParameter($error))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)))
			->executeStatement();
	}

	#[Override]
	public function remove(string $userId, int $id): void {
		if ($this->find($userId, $id) === null) {
			return;
		}

		$this->attachments->deleteFor(AttachmentMapper::OUTBOX, $id);
		$qb = $this->db->getQueryBuilder();
		$qb->delete($this->getTableName())
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
			->executeStatement();
	}

	private function select(string $userId, ?OutboxStatus $status = null): IQueryBuilder {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)))
			->orderBy('id');
		if ($status !== null) {
			$qb->andWhere($qb->expr()->eq('status', $qb->createNamedParameter($status->value)));
		}

		return $qb;
	}

	/**
	 * @param list<OutboxEntity> $entities
	 * @return list<OutboxItem>
	 */
	private function toItems(array $entities): array {
		$attachments = $this->attachments->findFor(
			AttachmentMapper::OUTBOX,
			array_map(static fn (OutboxEntity $e) => $e->getId(), $entities),
		);

		return array_map(fn (OutboxEntity $e) => $this->toItem($e, $attachments[$e->getId()] ?? []), $entities);
	}

	/** @param list<Attachment> $attachments */
	private function toItem(OutboxEntity $e, array $attachments): OutboxItem {
		return new OutboxItem(
			$e->getId(),
			Participants::fromKey($e->getParticipants()),
			$e->getBody() ?? '',
			$attachments,
			OutboxStatus::from($e->getStatus()),
			$e->getError(),
			$e->getCreatedAt(),
		);
	}
}
