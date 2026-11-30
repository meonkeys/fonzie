<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Tests\Unit\Service;

use OCP\Lock\ILockingProvider;
use OCP\Lock\LockedException;
use Override;

/**
 * Test double: exclusive locks only, held in an array.
 */
final class InMemoryLockingProvider implements ILockingProvider {
	/** @var array<string, true> */
	private array $held = [];

	#[Override]
	public function isLocked(string $path, int $type): bool {
		return isset($this->held[$path]);
	}

	#[Override]
	public function acquireLock(string $path, int $type, ?string $readablePath = null): void {
		if (isset($this->held[$path])) {
			throw new LockedException($path);
		}
		$this->held[$path] = true;
	}

	#[Override]
	public function releaseLock(string $path, int $type): void {
		unset($this->held[$path]);
	}

	#[Override]
	public function changeLock(string $path, int $targetType): void {
	}

	#[Override]
	public function releaseAll(): void {
		$this->held = [];
	}
}
