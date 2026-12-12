<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for MaintenanceModel::getColumnDiff() with normalizeColumnType():
 * integer display widths must not diff on MySQL 8, while a varchar length drift
 * must still produce a diff (and therefore trigger the repair).
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Unit\Models;

use BoldtWebservice\Component\BwPostman\Administrator\Model\MaintenanceModel;
use BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks\MockLogger;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\DatabaseQuery;
use Joomla\DI\Container;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the column diff: MySQL 8 drops integer display widths and quotes
 * numeric defaults, so a healthy MySQL 8 table must produce an empty diff, while a
 * real varchar length drift must still be reported.
 *
 * @since   %%version_number%%
 */
class MaintenanceModelGetColumnDiffTest extends TestCase
{
	/**
	 * The model under test
	 *
	 * @var MaintenanceModel
	 */
	private MaintenanceModel $model;

	/**
	 * Mocked database driver
	 *
	 * @var DatabaseDriver|MockObject
	 */
	private $dbMock;

	/**
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$this->dbMock = $this->createMock(DatabaseDriver::class);
		$this->dbMock->method('getQuery')
			->willReturnCallback(fn ($new = false) => new DatabaseQuery($this->dbMock));
		$this->dbMock->method('getPrefix')->willReturn('jos_');

		$container = new Container();
		$container->set(DatabaseInterface::class, $this->dbMock);
		Factory::$container = $container;

		DatabaseDriver::$serverType = 'mysql';

		$this->model = new MaintenanceModel();
		$this->model->setDbo($this->dbMock);
		$this->model->setLogger(new MockLogger());
	}

	/**
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	protected function tearDown(): void
	{
		DatabaseDriver::$serverType = 'mysql';
		Factory::$container = null;

		parent::tearDown();
	}

	/**
	 * Calls the protected getColumnDiff directly.
	 *
	 * @param   array  $neededColumn     The needed column attributes
	 * @param   array  $installedColumn  The installed column attributes
	 *
	 * @return  array
	 *
	 * @since   %%version_number%%
	 */
	private function diff(array $neededColumn, array $installedColumn): array
	{
		$method = new \ReflectionMethod(MaintenanceModel::class, 'getColumnDiff');
		$method->setAccessible(true);

		return $method->invoke($this->model, $neededColumn, $installedColumn);
	}

	/**
	 * Calls the protected normalizeColumnDefault directly.
	 *
	 * @param   mixed  $default         The raw default value
	 * @param   bool   $fromSqlLiteral  Source flag
	 *
	 * @return  string|null
	 *
	 * @since   %%version_number%%
	 */
	private function normalizeDefault(mixed $default, bool $fromSqlLiteral = false): ?string
	{
		$method = new \ReflectionMethod(MaintenanceModel::class, 'normalizeColumnDefault');
		$method->setAccessible(true);

		return $method->invoke($this->model, $default, $fromSqlLiteral);
	}

	/**
	 * Integer columns on MySQL 8: needed int(11) with SQL-literal default 0 vs
	 * installed int with server-quoted default '0' must produce NO diff after
	 * normalization (this is the idempotency fix for the check on MySQL 8).
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testIntegerColumnOnMySQL8ProducesNoDiff(): void
	{
		$needed = [
			'Field'   => 'id',
			'Type'    => 'int(11)',
			'Null'    => 'NO',
			'Default' => $this->normalizeDefault('0', true),
			'Extra'   => 'auto_increment',
		];
		$installed = [
			'Field'   => 'id',
			'Type'    => 'int',
			'Null'    => 'NO',
			'Default' => $this->normalizeDefault("'0'", false),
			'Extra'   => 'auto_increment',
		];

		$this->assertSame([], $this->diff($needed, $installed));
	}

	/**
	 * Unsigned integer with width on both sides must not diff either
	 * (MariaDB reports int(10) unsigned, MySQL 8 reports int unsigned).
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testUnsignedIntegerProducesNoDiff(): void
	{
		$needed    = ['Field' => 'asset_id', 'Type' => 'int(10) unsigned', 'Null' => 'NO', 'Default' => '0'];
		$installed = ['Field' => 'asset_id', 'Type' => 'int unsigned', 'Null' => 'NO', 'Default' => '0'];

		$this->assertSame([], $this->diff($needed, $installed));

		// MariaDB side: both report the width, still no diff
		$installedMaria = ['Field' => 'asset_id', 'Type' => 'int(10) unsigned', 'Null' => 'NO', 'Default' => '0'];

		$this->assertSame([], $this->diff($needed, $installedMaria));
	}

	/**
	 * tinyint(1) vs tinyint (MySQL 8 boolean-style columns) must not diff.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testTinyintWidthProducesNoDiff(): void
	{
		$needed    = ['Field' => 'published', 'Type' => 'tinyint(1)', 'Null' => 'NO', 'Default' => '0'];
		$installed = ['Field' => 'published', 'Type' => 'tinyint', 'Null' => 'NO', 'Default' => '0'];

		$this->assertSame([], $this->diff($needed, $installed));
	}

	/**
	 * A varchar length drift must still produce a diff with the Type key, which is
	 * exactly what triggers the MODIFY repair in handleColumnAttributes().
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testVarcharLengthDriftStillDiffs(): void
	{
		$needed    = ['Field' => 'title', 'Type' => 'varchar(300)', 'Null' => 'NO', 'Default' => ''];
		$installed = ['Field' => 'title', 'Type' => 'varchar(255)', 'Null' => 'NO', 'Default' => ''];

		$diff = $this->diff($needed, $installed);

		$this->assertArrayHasKey('Type', $diff);
		$this->assertSame('varchar(300)', $diff['Type']);
	}

	/**
	 * Decimal precision drift must still diff (only integer widths are stripped).
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testDecimalPrecisionDriftStillDiffs(): void
	{
		$needed    = ['Field' => 'amount', 'Type' => 'decimal(10,2)', 'Null' => 'NO'];
		$installed = ['Field' => 'amount', 'Type' => 'decimal(12,2)', 'Null' => 'NO'];

		$this->assertArrayHasKey('Type', $this->diff($needed, $installed));
	}

	/**
	 * A real integer TYPE change (int vs bigint) must still diff.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testIntegerTypeChangeStillDiffs(): void
	{
		$needed    = ['Field' => 'id', 'Type' => 'bigint(20)', 'Null' => 'NO', 'Extra' => 'auto_increment'];
		$installed = ['Field' => 'id', 'Type' => 'int', 'Null' => 'NO', 'Extra' => 'auto_increment'];

		$this->assertArrayHasKey('Type', $this->diff($needed, $installed));
	}
}
