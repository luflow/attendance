<?php

declare(strict_types=1);

namespace OCA\Attendance\Tests\Unit\Migration;

use Doctrine\DBAL\Schema\Table;
use OCA\Attendance\Migration\Version000031Date20261204120000;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use PHPUnit\Framework\TestCase;

class Version000031Date20261204120000Test extends TestCase {
	private function appointmentsTable(): Table {
		$table = new Table('oc_att_appointments');
		$table->addColumn('id', 'integer', ['autoincrement' => true, 'notnull' => true]);
		$table->addColumn('start_datetime', 'datetime', ['notnull' => true]);
		$table->setPrimaryKey(['id']);
		return $table;
	}

	private function migrate(Table $table): ?ISchemaWrapper {
		$schema = $this->createMock(ISchemaWrapper::class);
		$schema->method('hasTable')->with('att_appointments')->willReturn(true);
		$schema->method('getTable')->with('att_appointments')->willReturn($table);

		return (new Version000031Date20261204120000())->changeSchema($this->createMock(IOutput::class), fn () => $schema, []);
	}

	public function testAddsAnUnpublishedFlagAndANullableDescription(): void {
		$table = $this->appointmentsTable();

		$this->assertNotNull($this->migrate($table));

		$flag = $table->getColumn('is_public');
		$this->assertFalse($flag->getNotnull());
		$this->assertFalse($flag->getDefault());
		$this->assertFalse($table->getColumn('public_description')->getNotnull());
		$this->assertSame(['is_public', 'start_datetime'], $table->getIndex('att_appt_public_start')->getColumns());
	}

	/** After a failed update, app:enable runs pending steps again. */
	public function testASecondRunChangesNothing(): void {
		$table = $this->appointmentsTable();

		$this->migrate($table);

		$this->assertNull($this->migrate($table));
		$this->assertCount(4, $table->getColumns());
		$this->assertCount(2, $table->getIndexes());
	}

	public function testAMissingTableIsLeftToTheStepThatCreatesIt(): void {
		$schema = $this->createMock(ISchemaWrapper::class);
		$schema->method('hasTable')->willReturn(false);
		$schema->expects($this->never())->method('getTable');

		$result = (new Version000031Date20261204120000())->changeSchema($this->createMock(IOutput::class), fn () => $schema, []);

		$this->assertNull($result);
	}
}
