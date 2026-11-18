<?php

declare(strict_types=1);

namespace OCA\Nct\Db;

use OCP\AppFramework\Db\Entity;

/**
 * @method string getAddress()
 * @method void setAddress(string $address)
 * @method string getBody()
 * @method void setBody(string $body)
 * @method string getDirection()
 * @method void setDirection(string $direction)
 * @method int getSentAt()
 * @method void setSentAt(int $sentAt)
 */
class MessageEntity extends Entity {
	protected $address;
	protected $body;
	protected $direction;
	protected $sentAt;

	public function __construct() {
		$this->addType('sentAt', 'integer');
	}
}
