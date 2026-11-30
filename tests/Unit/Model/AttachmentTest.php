<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Tests\Unit\Model;

use OCA\Fonzie\Model\Attachment;
use PHPUnit\Framework\TestCase;

final class AttachmentTest extends TestCase {
	public function testIsDownloadedWhenDataIsPresent(): void {
		$attachment = new Attachment('image/jpeg', 'photo.jpg', 'YQ==');

		$this->assertTrue($attachment->isDownloaded());
	}

	public function testIsNotDownloadedWhenDataIsNull(): void {
		$attachment = new Attachment('image/jpeg', 'photo.jpg', null, 'msg-1', 2);

		$this->assertFalse($attachment->isDownloaded());
	}
}
