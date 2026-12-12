<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for MaintenanceModel::normalizeColumnDefault(), the shared normalizer
 * for column default values used by the export and the table check.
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
 * Unit tests for the default-value normalizer: a drifted default (six apostrophes in
 * the SQL literal, i.e. a two-apostrophe value) and an empty default must normalize
 * to different values, on both server families.
 *
 * @since   %%version_number%%
 */
class MaintenanceModelNormalizeColumnDefaultTest extends TestCase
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

		DatabaseDriver::$serverType = 'mariadb';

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
	 * Calls the protected normalizer directly.
	 *
	 * @param   mixed  $default         The raw default value
	 * @param   bool   $fromSqlLiteral  Source flag
	 *
	 * @return  string|null
	 *
	 * @since   %%version_number%%
	 */
	private function normalize(mixed $default, bool $fromSqlLiteral = false): ?string
	{
		$method = new \ReflectionMethod(MaintenanceModel::class, 'normalizeColumnDefault');
		$method->setAccessible(true);

		return $method->invoke($this->model, $default, $fromSqlLiteral);
	}

	/**
	 * Provides defaults and their expected normalized form on both server families.
	 *
	 * @return  array
	 *
	 * @since   %%version_number%%
	 */
	public function provideDefaults(): array
	{
		return [
			// SQL NULL default: null in, 'NULL' string from SHOW FULL COLUMNS
			'null value'            => [null, false, null],
			'NULL string'           => ['NULL', false, null],
			// Empty default: raw empty string stays empty
			'raw empty'             => ['', false, ''],
			// Quoted empty SQL literal becomes the empty string
			'quoted empty literal'   => ["''", true, ''],
			// Drifted default: six apostrophes literal is a two-apostrophe value
			'drifted six apostrophes' => ["''''''", true, "''"],
			// Quoted value from the server is unwrapped one level as well (MySQL 8
			// reports even numeric defaults quoted); MariaDB reports them raw
			'quoted empty from server' => ["''", false, ''],
			'quoted numeric from server' => ["'0'", false, '0'],
			// Non-literal defaults pass through untouched
			'current timestamp'     => ['CURRENT_TIMESTAMP', false, 'CURRENT_TIMESTAMP'],
			// Plain values pass through
			'plain raw'             => ['abc', false, 'abc'],
			'quoted plain literal'  => ["'abc'", true, 'abc'],
			'numeric'               => ['0', true, '0'],
		];
	}

	/**
	 * @param   mixed    $default         The raw default value
	 * @param   bool     $fromSqlLiteral  Source flag
	 * @param   ?string  $expected        The expected normalized value
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 *
	 * @dataProvider provideDefaults
	 */
	public function testNormalizeColumnDefaultOnMariaDB(mixed $default, bool $fromSqlLiteral, ?string $expected): void
	{
		DatabaseDriver::$serverType = 'mariadb';

		$this->assertSame($expected, $this->normalize($default, $fromSqlLiteral));
	}

	/**
	 * @param   mixed    $default         The raw default value
	 * @param   bool     $fromSqlLiteral  Source flag
	 * @param   ?string  $expected        The expected normalized value
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 *
	 * @dataProvider provideDefaults
	 */
	public function testNormalizeColumnDefaultOnMySQL(mixed $default, bool $fromSqlLiteral, ?string $expected): void
	{
		DatabaseDriver::$serverType = 'mysql';

		$this->assertSame($expected, $this->normalize($default, $fromSqlLiteral));
	}

	/**
	 * A drifted default and an empty default must never normalize to the same value.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testDriftedAndEmptyDefaultsStayDifferent(): void
	{
		foreach (['mariadb', 'mysql'] as $serverType)
		{
			DatabaseDriver::$serverType = $serverType;

			// Quoted empty literal from install SQL vs drifted literal from a backup query
			$empty   = $this->normalize("''", true);
			$drifted = $this->normalize("''''''", true);

			$this->assertNotSame($drifted, $empty, "drifted and empty must differ on $serverType");
			$this->assertSame('', $empty);
			$this->assertSame("''", $drifted);
		}
	}
}
