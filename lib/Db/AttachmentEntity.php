<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Db;

use OCP\AppFramework\Db\Entity;
use OCP\DB\Types;

/**
 * @method ?int getMessageId()
 * @method void setMessageId(?int $messageId)
 * @method ?int getOutboxId()
 * @method void setOutboxId(?int $outboxId)
 * @method string getContentType()
 * @method void setContentType(string $contentType)
 * @method string|null getName()
 * @method void setName(?string $name)
 * @method string|null getData()
 * @method void setData(?string $data)
 */
final class AttachmentEntity extends Entity {
	/** @var ?int */
	protected $messageId;
	/** @var ?int */
	protected $outboxId;
	/** @var string */
	protected $contentType;
	/** @var string|null */
	protected $name;
	/** @var string|null */
	protected $data;

	public function __construct() {
		$this->addType('messageId', 'integer');
		$this->addType('outboxId', 'integer');
		$this->addType('data', Types::BLOB);
	}
}
