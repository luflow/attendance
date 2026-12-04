<?php

declare(strict_types=1);

namespace OCA\Attendance\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Appointments an organizer released for the public website feed, with the
 * description shown there instead of the internal one.
 */
final class Version000031Date20261204120000 extends SimpleMigrationStep {
	#[\Override]
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();
		if (!$schema->hasTable('att_appointments')) {
			return null;
		}

		$table = $schema->getTable('att_appointments');
		$changed = false;

		if (!$table->hasColumn('is_public')) {
			$table->addColumn('is_public', Types::BOOLEAN, [
				'notnull' => false,
				'default' => false,
			]);
			$changed = true;
		}

		if (!$table->hasColumn('public_description')) {
			$table->addColumn('public_description', Types::TEXT, [
				'notnull' => false,
			]);
			$changed = true;
		}

		// The feed asks for released appointments in start order.
		if (!$table->hasIndex('att_appt_public_start')) {
			$table->addIndex(['is_public', 'start_datetime'], 'att_appt_public_start');
			$changed = true;
		}

		return $changed ? $schema : null;
	}
}
