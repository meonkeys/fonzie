<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method string getUserId()
 * @method void setUserId(string $userId)
 * @method string getParticipants()
 * @method void setParticipants(string $participants)
 * @method ?string getBody()
 * @method void setBody(?string $body)
 * @method string getStatus()
 * @method void setStatus(string $status)
 * @method ?string getError()
 * @method void setError(?string $error)
 * @method int getCreatedAt()
 * @method void setCreatedAt(int $createdAt)
 */
final class OutboxEntity extends Entity {
	/** @var string */
	protected $userId;
	/** @var string */
	protected $participants;
	/** @var ?string */
	protected $body;
	/** @var string */
	protected $status;
	/** @var ?string */
	protected $error;
	/** @var int */
	protected $createdAt;

	public function __construct() {
		$this->addType('createdAt', 'integer');
	}
}
