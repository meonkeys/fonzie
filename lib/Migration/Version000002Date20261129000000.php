<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Fonzie\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
use Override;

final class Version000002Date20261129000000 extends SimpleMigrationStep {
	/**
	 * @param Closure():ISchemaWrapper $schemaClosure
	 * @param array{tablePrefix?: string} $options
	 * @psalm-suppress MethodSignatureMismatch IMigrationStep documents $options'
	 *     shape only in its own docblock, not its native signature; Psalm wants
	 *     an exact (impossible) native match instead of honoring the @param above.
	 */
	#[Override]
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();

		if (!$schema->hasTable('fonzie_attachments')) {
			$table = $schema->createTable('fonzie_attachments');
			$table->addColumn('id', Types::BIGINT, [
				'autoincrement' => true,
				'notnull' => true,
			]);
			$table->addColumn('message_id', Types::BIGINT, [
				'notnull' => true,
			]);
			$table->addColumn('content_type', Types::STRING, [
				'notnull' => true,
				'length' => 128,
			]);
			$table->addColumn('name', Types::STRING, [
				'notnull' => false,
				'length' => 255,
			]);
			// Base64 text, stored as-is (same encoding SMSGate uses on the
			// wire). BLOB rather than TEXT to avoid MySQL's 64KB TEXT cap.
			$table->addColumn('data', Types::BLOB, [
				'notnull' => false,
			]);
			$table->addColumn('gateway_message_id', Types::STRING, [
				'notnull' => false,
				'length' => 128,
			]);
			$table->addColumn('part_id', Types::INTEGER, [
				'notnull' => false,
			]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['message_id'], 'fonzie_attachments_message_id');
		}

		return $schema;
	}
}
