<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests for the site EditModel constructor guard: a null or zero user
 * ID must never reach the typed int parameter of
 * SubscriberTable::getSubscriberIdByUserId().
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Unit\Site\Model;

use BoldtWebservice\Component\BwPostman\Site\Model\EditModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\CMS\User\User;
use Joomla\Session\Session;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * Stub Subscriber table recording the uid passed into the typed parameter.
 *
 * @since   %%version_number%%
 */
class StubSubscriberTable extends Table
{
	/**
	 * The uid last passed into getSubscriberIdByUserId(), null if never called
	 *
	 * @var ?int
	 *
	 * @since   %%version_number%%
	 */
	public ?int $receivedUid = null;

	/**
	 * The subscriber ID the stub returns
	 *
	 * @var int
	 *
	 * @since   %%version_number%%
	 */
	public int $returnId = 0;

	/**
	 * Record the uid and return the configured subscriber ID
	 *
	 * @param   int  $uid  user ID
	 *
	 * @return  int  subscriber ID
	 *
	 * @since   %%version_number%%
	 */
	public function getSubscriberIdByUserId(int $uid): int
	{
		$this->receivedUid = $uid;

		return $this->returnId;
	}
}

/**
 * EditModel test double whose getTable() returns the stub table. The stub is
 * created before the parent constructor runs, so the guarded getTable() call
 * inside the constructor already sees it.
 *
 * @since   %%version_number%%
 */
class TestableEditModel extends EditModel
{
	/**
	 * The stub table returned by getTable()
	 *
	 * @var StubSubscriberTable
	 *
	 * @since   %%version_number%%
	 */
	public StubSubscriberTable $stubTable;

	/**
	 * Constructor, creates the stub before the parent constructor runs
	 *
	 * @param   int  $returnId  The subscriber ID the stub table returns
	 *
	 * @since   %%version_number%%
	 */
	public function __construct(int $returnId = 0)
	{
		$this->stubTable = new StubSubscriberTable();
		$this->stubTable->returnId = $returnId;

		parent::__construct();
	}

	/**
	 * Returns the stub table, always creating it.
	 *
	 * @param   string  $name     The table type to instantiate
	 * @param   string  $prefix   A prefix for the table class name. Optional.
	 * @param   array   $options  Configuration array for model. Optional.
	 *
	 * @return  Table  The stub table
	 *
	 * @since   %%version_number%%
	 */
	public function getTable($name = 'Subscriber', $prefix = 'Administrator', $options = array()): Table
	{
		return $this->stubTable;
	}
}

/**
 * Unit tests for the user-ID guard in the site EditModel constructor.
 *
 * @since   %%version_number%%
 */
class EditModelTest extends TestCase
{
	/**
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	protected function setUp(): void
	{
		parent::setUp();

		$app = Factory::getApplication();
		$app->setSession(new Session());
		$app->setIdentity(null);
	}

	/**
	 * Build a model with the given identity and stub return value.
	 *
	 * @param   User|null  $user      The identity to set on the application
	 * @param   int        $returnId  The subscriber ID the stub table returns
	 *
	 * @return  TestableEditModel
	 *
	 * @since   %%version_number%%
	 */
	private function buildModel($user, int $returnId = 0): TestableEditModel
	{
		Factory::getApplication()->setIdentity($user);

		return new TestableEditModel($returnId);
	}

	/**
	 * Read the private subscriber ID of the model.
	 *
	 * @param   EditModel  $model  The model under test
	 *
	 * @return  int
	 *
	 * @since   %%version_number%%
	 */
	private function getModelId(EditModel $model): int
	{
		$property = new ReflectionProperty(EditModel::class, 'id');
		$property->setAccessible(true);

		return (int) $property->getValue($model);
	}

	/**
	 * A logged-in user must pass an int user ID into the typed parameter.
	 * Before the guard this threw a TypeError (null given).
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testLoggedInUserPassesIntUserIdToTable(): void
	{
		$user = new User();
		$user->id = 42;
		$user->guest = false;

		$model = $this->buildModel($user, 7);

		$this->assertSame(42, $model->stubTable->receivedUid);
		$this->assertSame(7, $this->getModelId($model));
	}

	/**
	 * A logged-in user without subscription gets subscriber ID 0, no error.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testLoggedInUserWithoutSubscriptionGetsZero(): void
	{
		$user = new User();
		$user->id = 42;
		$user->guest = false;

		$model = $this->buildModel($user, 0);

		$this->assertSame(42, $model->stubTable->receivedUid);
		$this->assertSame(0, $this->getModelId($model));
	}

	/**
	 * A logged-in user with ID 0 must not reach the typed parameter at all.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testLoggedInUserWithZeroIdNeverCallsTable(): void
	{
		$user = new User();
		$user->id = 0;
		$user->guest = false;

		$model = $this->buildModel($user);

		$this->assertNull($model->stubTable->receivedUid);
		$this->assertSame(0, $this->getModelId($model));
	}

	/**
	 * A guest takes the session path and never calls the table.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testGuestTakesSessionPath(): void
	{
		$user = new User();
		$user->id = 0;
		$user->guest = true;

		Factory::getApplication()->getSession()->set('session_subscriberid', ['id' => 5]);

		$model = $this->buildModel($user);

		$this->assertNull($model->stubTable->receivedUid);
		$this->assertSame(5, $this->getModelId($model));
	}

	/**
	 * A null identity (no user resolved) falls back to the guest path
	 * instead of dying on a null property access or a null argument.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function testNullIdentityFallsBackToGuestPath(): void
	{
		$model = $this->buildModel(null);

		$this->assertNull($model->stubTable->receivedUid);
		$this->assertSame(0, $this->getModelId($model));
	}
}
