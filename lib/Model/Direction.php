<?php

declare(strict_types=1);

namespace OCA\Nct\Model;

/**
 * Did the message come to my phone, or go out from it?
 * An enum means a typo like 'incomming' can't sneak in at runtime.
 */
enum Direction: string {
	case Incoming = 'in';
	case Outgoing = 'out';
}
