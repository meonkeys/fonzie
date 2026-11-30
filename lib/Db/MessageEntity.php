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
 * @method string getPhoneId()
 * @method void setPhoneId(string $phoneId)
 * @method string getParticipants()
 * @method void setParticipants(string $participants)
 * @method string getDirection()
 * @method void setDirection(string $direction)
 * @method ?string getSender()
 * @method void setSender(?string $sender)
 * @method ?string getBody()
 * @method void setBody(?string $body)
 * @method int getSentAt()
 * @method void setSentAt(int $sentAt)
 */
final class MessageEntity extends Entity {
	/** @var string */
	protected $userId;
	/** @var string */
	protected $phoneId;
	/** @var string */
	protected $participants;
	/** @var string */
	protected $direction;
	/** @var ?string */
	protected $sender;
	/** @var ?string */
	protected $body;
	/** @var int */
	protected $sentAt;

	public function __construct() {
		$this->addType('sentAt', 'integer');
	}
}
