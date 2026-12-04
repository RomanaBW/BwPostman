<?php
/**
 * BwPostman Component
 *
 * Unit tests for the restore core service injection in BwPostmanMVCFactory.
 *
 * @version %%version_number%%
 * @package BwPostman-Unit
 * @subpackage MVC
 *
 * @since 4.4.0
 */

namespace BoldtWebservice\Component\BwPostman\Unit\MVC;

use BoldtWebservice\Component\BwPostman\Administrator\Model\MaintenanceModel;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwBackupValidatorInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwFilesystemInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwLoggerInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwUserStateInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\BwXmlParserInterface;
use BoldtWebservice\Component\BwPostman\Administrator\Service\Core\BwMaintenanceRestoreCoreServiceInterface;
use BoldtWebservice\Component\BwPostman\MVC\BwPostmanMVCFactory;
use Joomla\CMS\MVC\Model\ModelInterface;
use Joomla\DI\Container;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Tests that BwPostmanMVCFactory::injectServices() delivers the restore core
 * service (keyed by BwMaintenanceRestoreCoreServiceInterface::class in the
 * component container) into models implementing the aware interface.
 *
 * @since 4.4.0
 */
class BwPostmanMVCFactoryRestoreCoreInjectionTest extends TestCase
{
	private Container $container;

	private BwPostmanMVCFactory $factory;

	private BwMaintenanceRestoreCoreServiceInterface $coreMock;

	protected function setUp(): void
	{
		parent::setUp();

		$this->container = new Container();

		// MaintenanceModel implements all aware interfaces, so the container
		// must provide every service key the factory may ask for
		foreach ([
			BwFilesystemInterface::class,
			BwLoggerInterface::class,
			BwUserStateInterface::class,
			BwXmlParserInterface::class,
			BwBackupValidatorInterface::class,
		] as $serviceKey) {
			$this->container->set($serviceKey, $this->createMock($serviceKey));
		}

		$this->coreMock = $this->createMock(BwMaintenanceRestoreCoreServiceInterface::class);
		$this->container->set(BwMaintenanceRestoreCoreServiceInterface::class, $this->coreMock);

		$this->factory = new BwPostmanMVCFactory('\\\\BoldtWebservice\\\\Component\\\\BwPostman', $this->container);
	}

	/**
	 * Happy path: a MaintenanceModel created through the factory gets the
	 * restore core service injected under the interface key.
	 *
	 * @return void
	 *
	 * @since 4.4.0
	 */
	public function testCreateModelInjectsRestoreCoreServiceIntoMaintenanceModel(): void
	{
		$this->factory->createModelCallback = static fn () => new MaintenanceModel();

		$model = $this->factory->createModel('Maintenance', 'Administrator');

		$this->assertInstanceOf(MaintenanceModel::class, $model);
		$this->assertSame(
			$this->coreMock,
			$model->getRestoreCoreService(),
			'The factory must inject the container service keyed by BwMaintenanceRestoreCoreServiceInterface::class'
		);
	}

	/**
	 * Error path: without injection the aware getter must throw.
	 *
	 * @return void
	 *
	 * @since 4.4.0
	 */
	public function testGetRestoreCoreServiceThrowsWhenNotInjected(): void
	{
		$model = new MaintenanceModel();

		$this->expectException(RuntimeException::class);
		$model->getRestoreCoreService();
	}

	/**
	 * Boundary: objects not implementing the aware interface pass through untouched.
	 *
	 * @return void
	 *
	 * @since 4.4.0
	 */
	public function testCreateModelLeavesNonAwareObjectsUntouched(): void
	{
		$plain = $this->createMock(ModelInterface::class);
		$this->factory->createModelCallback = static fn () => $plain;

		$this->assertSame($plain, $this->factory->createModel('Whatever', 'Administrator'));
	}

	/**
	 * The deliberate circular wiring model <-> core: the factory also hands the
	 * MaintenanceModel itself to the core (setMaintenanceModel), so the core's
	 * steps 4-12 can delegate to the model's neutral variants. Both directions
	 * are set in this one branch.
	 *
	 * @return void
	 *
	 * @since 4.4.0
	 */
	public function testCreateModelSetsMaintenanceModelOnRestoreCore(): void
	{
		$captured = null;

		$this->coreMock->expects($this->once())
			->method('setMaintenanceModel')
			->willReturnCallback(function ($model) use (&$captured) {
				$captured = $model;
			});

		$this->factory->createModelCallback = static fn () => new MaintenanceModel();

		$model = $this->factory->createModel('Maintenance', 'Administrator');

		$this->assertSame($model, $captured, 'the core must receive the very model instance the factory created');
	}
}
