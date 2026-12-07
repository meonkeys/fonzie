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

/**
 * Per-user messages keyed by the phone's own IDs, plus the outbox.
 * TEXT columns are nullable because Oracle stores '' as NULL.
 */
final class Version000001Date20261130120000 extends SimpleMigrationStep {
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

		if (!$schema->hasTable('fonzie_messages')) {
			$table = $schema->createTable('fonzie_messages');
			$table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true]);
			$table->addColumn('user_id', Types::STRING, ['notnull' => true, 'length' => 64]);
			$table->addColumn('phone_id', Types::STRING, ['notnull' => true, 'length' => 32]);
			// Participants::key(): normalized, sorted, comma-separated.
			$table->addColumn('participants', Types::TEXT, ['notnull' => false]);
			$table->addColumn('direction', Types::STRING, ['notnull' => true, 'length' => 3]);
			$table->addColumn('sender', Types::STRING, ['notnull' => false, 'length' => 255]);
			$table->addColumn('body', Types::TEXT, ['notnull' => false]);
			$table->addColumn('sent_at', Types::BIGINT, ['notnull' => true]);
			$table->setPrimaryKey(['id']);
			// Makes re-uploading a message a no-op, even when two uploads race.
			$table->addUniqueIndex(['user_id', 'phone_id'], 'fonzie_msg_user_phone');
		}

		if (!$schema->hasTable('fonzie_outbox')) {
			$table = $schema->createTable('fonzie_outbox');
			$table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true]);
			$table->addColumn('user_id', Types::STRING, ['notnull' => true, 'length' => 64]);
			$table->addColumn('participants', Types::TEXT, ['notnull' => false]);
			$table->addColumn('body', Types::TEXT, ['notnull' => false]);
			$table->addColumn('status', Types::STRING, ['notnull' => true, 'length' => 16]);
			$table->addColumn('error', Types::TEXT, ['notnull' => false]);
			$table->addColumn('created_at', Types::BIGINT, ['notnull' => true]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['user_id', 'status'], 'fonzie_outbox_user_status');
		}

		if (!$schema->hasTable('fonzie_attachments')) {
			$table = $schema->createTable('fonzie_attachments');
			$table->addColumn('id', Types::BIGINT, ['autoincrement' => true, 'notnull' => true]);
			// Exactly one of these is set: attachments belong to a message or an outbox item.
			$table->addColumn('message_id', Types::BIGINT, ['notnull' => false]);
			$table->addColumn('outbox_id', Types::BIGINT, ['notnull' => false]);
			$table->addColumn('content_type', Types::STRING, ['notnull' => true, 'length' => 255]);
			$table->addColumn('name', Types::STRING, ['notnull' => false, 'length' => 255]);
			// Base64 text. BLOB rather than TEXT to avoid MySQL's 64KB TEXT cap.
			$table->addColumn('data', Types::BLOB, ['notnull' => false]);
			$table->setPrimaryKey(['id']);
			$table->addIndex(['message_id'], 'fonzie_att_message');
			$table->addIndex(['outbox_id'], 'fonzie_att_outbox');
		}

		return $schema;
	}
}
