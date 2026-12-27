<?php
/**
 * BwPostman Newsletter Component
 *
 * Spy model standing in for the MaintenanceModel in the installer script table
 * check tests: records every neutral method call in order, can throw in a
 * chosen method and can echo a marker (the real neutral methods produce
 * residual echo output that the hook must buffer away). The restore point
 * bracket methods have configurable return values.
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks;

use BoldtWebservice\Component\BwPostman\Administrator\Service\BwLoggerInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwRestoreState;
use RuntimeException;

/**
 * Spy for the neutral MaintenanceModel methods used by the installer hook.
 *
 * @since %%version_number%%
 */
class TableCheckSpyModel
{
	/**
	 * @var array  Recorded neutral method calls, in order
	 *
	 * @since %%version_number%%
	 */
	public array $calls = [];

	/**
	 * @var string|null  Method name that throws when called
	 *
	 * @since %%version_number%%
	 */
	public ?string $throwIn = null;

	/**
	 * @var string  Marker echoed inside every neutral method when non-empty
	 *
	 * @since %%version_number%%
	 */
	public string $echoMarker = '';

	/**
	 * @var MockLogger  Logger handed out via getLogger()
	 *
	 * @since %%version_number%%
	 */
	public MockLogger $logger;

	/**
	 * @var array  Configurable return value of saveTablesNeutral() (step0, the
	 * XML backup of the tables before the restore point and the chain)
	 *
	 * @since %%version_number%%
	 */
	public array $saveTablesResult = ['ok' => true, 'message' => 'tables saved', 'path' => '/tmp/bwpm-spy/BwPostman_4_4_1_Tables_2026-12-27_13_00.xml'];

	/**
	 * @var array  Configurable return value of createRestorePointNeutral()
	 *
	 * @since %%version_number%%
	 */
	public array $createRestorePointResult = ['ok' => true, 'message' => 'restore point created'];

	/**
	 * @var array  Configurable return value of deleteRestorePointNeutral()
	 *
	 * @since %%version_number%%
	 */
	public array $deleteRestorePointResult = ['ok' => true, 'message' => 'restore point deleted'];

	/**
	 * Constructor.
	 *
	 * @since %%version_number%%
	 */
	public function __construct()
	{
		$this->logger = new MockLogger();
	}

	/**
	 * @return  BwLoggerInterface
	 *
	 * @since %%version_number%%
	 */
	public function getLogger(): BwLoggerInterface
	{
		return $this->logger;
	}

	/**
	 * Record a call, optionally echo and optionally throw.
	 *
	 * @param   string  $method  The neutral method name
	 *
	 * @return  array  The structured neutral result
	 *
	 * @since %%version_number%%
	 */
	private function record(string $method): array
	{
		$this->calls[] = $method;

		if ($this->echoMarker !== '')
		{
			echo $this->echoMarker;
		}

		if ($this->throwIn === $method)
		{
			throw new RuntimeException('simulated failure in ' . $method);
		}

		return ['ok' => true, 'message' => $method . ' done', 'tables' => []];
	}

	/**
	 * Spy for saveTablesNeutral() (step0): records the call in order, echoes
	 * the marker and throws on request like the other neutral methods, and
	 * returns the configurable saveTablesResult.
	 *
	 * @param   BwRestoreState  $state  The restore state
	 *
	 * @return  array
	 *
	 * @since %%version_number%%
	 */
	public function saveTablesNeutral(BwRestoreState $state): array
	{
		$this->calls[] = 'saveTablesNeutral';

		if ($this->echoMarker !== '')
		{
			echo $this->echoMarker;
		}

		if ($this->throwIn === 'saveTablesNeutral')
		{
			throw new RuntimeException('simulated failure in saveTablesNeutral');
		}

		return $this->saveTablesResult;
	}

	/**
	 * @param   BwRestoreState  $state  The restore state
	 *
	 * @return  array
	 *
	 * @since %%version_number%%
	 */
	public function createRestorePointNeutral(BwRestoreState $state): array
	{
		$this->calls[] = 'createRestorePointNeutral';

		if ($this->echoMarker !== '')
		{
			echo $this->echoMarker;
		}

		if ($this->throwIn === 'createRestorePointNeutral')
		{
			throw new RuntimeException('simulated failure in createRestorePointNeutral');
		}

		return $this->createRestorePointResult;
	}

	/**
	 * @param   BwRestoreState  $state  The restore state
	 *
	 * @return  array
	 *
	 * @since %%version_number%%
	 */
	public function deleteRestorePointNeutral(BwRestoreState $state): array
	{
		$this->calls[] = 'deleteRestorePointNeutral';

		if ($this->echoMarker !== '')
		{
			echo $this->echoMarker;
		}

		if ($this->throwIn === 'deleteRestorePointNeutral')
		{
			throw new RuntimeException('simulated failure in deleteRestorePointNeutral');
		}

		return $this->deleteRestorePointResult;
	}

	/**
	 * @param   BwRestoreState  $state  The restore state
	 *
	 * @return  array
	 *
	 * @since %%version_number%%
	 */
	public function getNeededTablesNeutral(BwRestoreState $state): array
	{
		$result = $this->record('getNeededTablesNeutral');
		$result['tables'] = [(object) ['name' => '#__bwpostman_spy']];

		return $result;
	}

	/**
	 * @param   bool           $restore  Restore mode flag
	 * @param   BwRestoreState  $state    The restore state
	 *
	 * @return  array
	 *
	 * @since %%version_number%%
	 */
	public function getTableNamesFromDBNeutral(bool $restore, BwRestoreState $state): array
	{
		$result = $this->record('getTableNamesFromDBNeutral');
		$result['tables'] = [['tableNameGeneric' => '#__bwpostman_spy', 'tableNameDb' => 'jos_bwpostman_spy']];

		return $result;
	}

	/**
	 * @param   array          $neededTables       Needed table objects
	 * @param   array          $genericTableNames  Installed generic table names
	 * @param   string         $mode               Check mode
	 * @param   BwRestoreState $state              The restore state
	 *
	 * @return  array
	 *
	 * @since %%version_number%%
	 */
	public function checkTableNamesNeutral(array $neededTables, array $genericTableNames, string $mode, BwRestoreState $state): array
	{
		return $this->record('checkTableNamesNeutral');
	}

	/**
	 * @param   object         $checkTable  The table to check
	 * @param   BwRestoreState $state       The restore state
	 *
	 * @return  array
	 *
	 * @since %%version_number%%
	 */
	public function checkTableColumnsNeutral(object $checkTable, BwRestoreState $state): array
	{
		return $this->record('checkTableColumnsNeutral');
	}

	/**
	 * @param   BwRestoreState  $state  The restore state
	 *
	 * @return  array
	 *
	 * @since %%version_number%%
	 */
	public function checkAssetIdNeutral(BwRestoreState $state): array
	{
		return $this->record('checkAssetIdNeutral');
	}

	/**
	 * @param   BwRestoreState  $state  The restore state
	 *
	 * @return  array
	 *
	 * @since %%version_number%%
	 */
	public function checkAssetParentIdNeutral(BwRestoreState $state): array
	{
		return $this->record('checkAssetParentIdNeutral');
	}

	/**
	 * @param   BwRestoreState  $state  The restore state
	 *
	 * @return  array
	 *
	 * @since %%version_number%%
	 */
	public function checkUserIdsNeutral(BwRestoreState $state): array
	{
		return $this->record('checkUserIdsNeutral');
	}
}
