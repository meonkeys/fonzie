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
 * @method int getMessageId()
 * @method void setMessageId(int $messageId)
 * @method string getContentType()
 * @method void setContentType(string $contentType)
 * @method string|null getName()
 * @method void setName(?string $name)
 * @method string|null getData()
 * @method void setData(?string $data)
 * @method string|null getGatewayMessageId()
 * @method void setGatewayMessageId(?string $gatewayMessageId)
 * @method int|null getPartId()
 * @method void setPartId(?int $partId)
 */
final class AttachmentEntity extends Entity {
	/** @var int */
	protected $messageId;
	/** @var string */
	protected $contentType;
	/** @var string|null */
	protected $name;
	/** @var string|null */
	protected $data;
	/** @var string|null */
	protected $gatewayMessageId;
	/** @var int|null */
	protected $partId;

	public function __construct() {
		$this->addType('messageId', 'integer');
		$this->addType('partId', 'integer');
		$this->addType('data', Types::BLOB);
	}
}
