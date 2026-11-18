<?php

declare(strict_types=1);

namespace OCA\Nct\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version000001Date20261117000000 extends SimpleMigrationStep {
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();

		if (!$schema->hasTable('nct_messages')) {
			$table = $schema->createTable('nct_messages');
			$table->addColumn('id', Types::BIGINT, [
				'autoincrement' => true,
				'notnull' => true,
			]);
			$table->addColumn('address', Types::STRING, [
				'notnull' => true,
				'length' => 64,
			]);
			$table->addColumn('body', Types::TEXT, [
				'notnull' => true,
			]);
			$table->addColumn('direction', Types::STRING, [
				'notnull' => true,
				'length' => 3,
			]);
			$table->addColumn('sent_at', Types::BIGINT, [
				'notnull' => true,
			]);
			$table->setPrimaryKey(['id']);
		}

		return $schema;
	}
}
