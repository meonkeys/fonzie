<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Model;

/**
 * Queued → Claimed (the phone picked it up) → sent (leaves the outbox) or Failed.
 * Claimed is never re-queued automatically: a phone that dies mid-send might
 * have sent it already, and a double-sent text is worse than a stuck one.
 */
enum OutboxStatus: string {
	case Queued = 'queued';
	case Claimed = 'claimed';
	case Failed = 'failed';
}
