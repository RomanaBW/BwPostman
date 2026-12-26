<?php
/**
 * BwPostman Newsletter Component
 *
 * Unit tests pinning the FUTURE visibility gate in the site
 * NewsletterController::display(): one single gate that protects the
 * HtmlView and the RawView of the newsletter single view alike.
 *
 * Pinned behavior (red-green, same pattern as tests/unit/InstallerScripts):
 * for each of the two views (format=html -> HtmlView, format=raw -> RawView,
 * the raw URL with layout=nl_preview is exactly the iframe URL of the public
 * single view) a requested newsletter must NOT be rendered when
 *   - published != 1, or
 *   - mailing_date is not set (unsent), or
 *   - its access level is not in the real authorised view levels of the
 *     requesting user (guests get the guest levels automatically)
 * In these cases the view must not output the newsletter body and the request
 * must take the Joomla error path (thrown exception rendered as error page,
 * or queued error message); for format=raw the response body must be empty.
 * A published, sent, accessible newsletter must still render as before; the
 * gate has NO archive criterion, so published+sent+accessible archive items
 * stay viewable (the legitimate guest iframe flow stays intact).
 *
 * Current state (red acceptance evidence): the site NewsletterController::display()
 * runs no visibility check, so every rejection case below currently FAILS
 * because the raw preview path discloses the newsletter body; the legitimate
 * access cases currently PASS.
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENSE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Unit\Site\Controller;

use BoldtWebservice\Component\BwPostman\Site\Controller\NewsletterController;
use BoldtWebservice\Component\BwPostman\Site\View\Newsletter\HtmlView as NewsletterHtmlView;
use BoldtWebservice\Component\BwPostman\Site\View\Newsletter\RawView as NewsletterRawView;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Table\Table;
use Joomla\CMS\User\User;
use PHPUnit\Framework\TestCase;

/**
 * Request input double: get()/getInt()/set() plus the ->server sub-input the
 * site HtmlView uses for HTTP_REFERER.
 *
 * @since   %%version_number%%
 */
class TestInput
{
	/**
	 * @var object
	 *
	 * @since   %%version_number%%
	 */
	public $server;

	/**
	 * @var array
	 *
	 * @since   %%version_number%%
	 */
	private array $data = [];

	/**
	 * Constructor
	 *
	 * @since   %%version_number%%
	 */
	public function __construct()
	{
		$this->server = new TestInputServer();
	}

	/**
	 * @param   string  $name     The variable name
	 * @param   mixed   $default  The default value
	 *
	 * @return  mixed
	 *
	 * @since   %%version_number%%
	 */
	public function get($name, $default = null)
	{
		return $this->data[$name] ?? $default;
	}

	/**
	 * @param   string  $name     The variable name
	 * @param   int     $default  The default value
	 *
	 * @return  int
	 *
	 * @since   %%version_number%%
	 */
	public function getInt($name, $default = 0): int
	{
		return (int) ($this->data[$name] ?? $default);
	}

	/**
	 * @param   string  $name   The variable name
	 * @param   mixed   $value  The value
	 *
	 * @return  mixed
	 *
	 * @since   %%version_number%%
	 */
	public function set($name, $value)
	{
		$this->data[$name] = $value;

		return $value;
	}
}

/**
 * Server sub-input double (HTTP_REFERER etc.)
 *
 * @since   %%version_number%%
 */
class TestInputServer
{
	/**
	 * @param   string  $name     The variable name
	 * @param   mixed   $default  The default value
	 * @param   string  $filter   The filter (ignored)
	 *
	 * @return  mixed
	 *
	 * @since   %%version_number%%
	 */
	public function get($name, $default = '', $filter = '')
	{
		return $default;
	}
}

/**
 * Document double recording setTitle()
 *
 * @since   %%version_number%%
 */
class TestDocument
{
	/**
	 * @var string|null
	 *
	 * @since   %%version_number%%
	 */
	public ?string $title = null;

	/**
	 * @param   string  $title  The page title
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	public function setTitle($title): void
	{
		$this->title = $title;
	}
}

/**
 * Menu double with no active menu item
 *
 * @since   %%version_number%%
 */
class TestMenu
{
	/**
	 * @return  null
	 *
	 * @since   %%version_number%%
	 */
	public function getActive()
	{
		return null;
	}
}

/**
 * Component double handing out the test MVC factory
 *
 * @since   %%version_number%%
 */
class TestComponent
{
	/**
	 * @var TestMvcFactory
	 *
	 * @since   %%version_number%%
	 */
	private TestMvcFactory $mvcFactory;

	/**
	 * @param   TestMvcFactory  $mvcFactory  The factory to hand out
	 *
	 * @since   %%version_number%%
	 */
	public function __construct(TestMvcFactory $mvcFactory)
	{
		$this->mvcFactory = $mvcFactory;
	}

	/**
	 * @return  TestMvcFactory
	 *
	 * @since   %%version_number%%
	 */
	public function getMVCFactory(): TestMvcFactory
	{
		return $this->mvcFactory;
	}
}

/**
 * Site application double: adds the request input, document, menu, component
 * boot and a recording enqueueMessage() on top of the CMSApplication mock.
 *
 * @since   %%version_number%%
 */
class TestSiteApplication extends CMSApplication
{
	/**
	 * @var TestInput
	 *
	 * @since   %%version_number%%
	 */
	public TestInput $input;

	/**
	 * Recorded enqueueMessage() calls as ['message' => ..., 'type' => ...]
	 *
	 * @var array
	 *
	 * @since   %%version_number%%
	 */
	public array $messages = [];

	/**
	 * @var TestMvcFactory
	 *
	 * @since   %%version_number%%
	 */
	private TestMvcFactory $mvcFactory;

	/**
	 * @param   TestInput       $input       The request input
	 * @param   TestMvcFactory  $mvcFactory  The component MVC factory
	 *
	 * @since   %%version_number%%
	 */
	public function __construct(TestInput $input, TestMvcFactory $mvcFactory)
	{
		$this->input      = $input;
		$this->mvcFactory = $mvcFactory;
	}

	/**
	 * @param   string  $name  The component name
	 *
	 * @return  TestComponent
	 *
	 * @since   %%version_number%%
	 */
	public function bootComponent($name): TestComponent
	{
		return new TestComponent($this->mvcFactory);
	}

	/**
	 * @return  TestDocument
	 *
	 * @since   %%version_number%%
	 */
	public function getDocument(): TestDocument
	{
		return new TestDocument();
	}

	/**
	 * @return  TestMenu
	 *
	 * @since   %%version_number%%
	 */
	public function getMenu(): TestMenu
	{
		return new TestMenu();
	}

	/**
	 * Record the message instead of queueing it on a real session
	 *
	 * @param   string  $message  The message
	 * @param   string  $type     The message type
	 *
	 * @return  bool
	 *
	 * @since   %%version_number%%
	 */
	public function enqueueMessage($message, $type = 'message')
	{
		$this->messages[] = ['message' => $message, 'type' => $type];

		return true;
	}

	/**
	 * @return  bool  True if at least one 'error' message was enqueued
	 *
	 * @since   %%version_number%%
	 */
	public function hasErrorMessage(): bool
	{
		foreach ($this->messages as $message)
		{
			if ($message['type'] === 'error')
			{
				return true;
			}
		}

		return false;
	}
}

/**
 * MVC factory double: createModel() is inherited from the mock (callback),
 * createView() and createTable() are added as callbacks so the test controls
 * which real view class and which stub table the controller flow receives.
 *
 * @since   %%version_number%%
 */
class TestMvcFactory extends MVCFactory
{
	/**
	 * @var callable|null
	 *
	 * @since   %%version_number%%
	 */
	public $createViewCallback = null;

	/**
	 * @var callable|null
	 *
	 * @since   %%version_number%%
	 */
	public $createTableCallback = null;

	/**
	 * Constructor
	 *
	 * @since   %%version_number%%
	 */
	public function __construct()
	{
		parent::__construct('BoldtWebservice\\Component\\BwPostman');
	}

	/**
	 * @param   string  $name    The view name
	 * @param   string  $format  The view format (html, raw)
	 * @param   string  $prefix  The class prefix
	 * @param   array   $config  Configuration
	 *
	 * @return  object|null
	 *
	 * @since   %%version_number%%
	 */
	public function createView($name, $format = 'html', $prefix = '', $config = [])
	{
		if ($this->createViewCallback !== null)
		{
			return ($this->createViewCallback)($name, $format, $prefix, $config);
		}

		return null;
	}

	/**
	 * @param   string  $name     The table name
	 * @param   string  $prefix   The class prefix
	 * @param   array   $options  Configuration
	 *
	 * @return  object|null
	 *
	 * @since   %%version_number%%
	 */
	public function createTable($name, $prefix = '', $options = [])
	{
		if ($this->createTableCallback !== null)
		{
			return ($this->createTableCallback)($name, $prefix, $options);
		}

		return null;
	}
}

/**
 * Newsletter model stub: returns the configured newsletter record from
 * getItem() and the newsletter body from getContent() (used by the RawView).
 *
 * @since   %%version_number%%
 */
class StubNewsletterModel extends BaseDatabaseModel
{
	/**
	 * @var object
	 *
	 * @since   %%version_number%%
	 */
	public object $item;

	/**
	 * @var string
	 *
	 * @since   %%version_number%%
	 */
	public string $content;

	/**
	 * @param   object  $item     The newsletter record
	 * @param   string  $content  The newsletter body
	 *
	 * @since   %%version_number%%
	 */
	public function __construct(object $item, string $content)
	{
		$this->item    = $item;
		$this->content = $content;
	}

	/**
	 * @param   int|null  $pk  The primary key (ignored, the stub record wins)
	 *
	 * @return  object
	 *
	 * @since   %%version_number%%
	 */
	public function getItem($pk = null): object
	{
		return $this->item;
	}

	/**
	 * @return  string|null  The newsletter body
	 *
	 * @since   %%version_number%%
	 */
	public function getContent(): ?string
	{
		return $this->content;
	}
}

/**
 * Newsletter table stub: load() copies the configured record into the declared
 * properties, hit() is a no-op. Declared properties only, to avoid dynamic
 * property deprecations on PHP 8.2+.
 *
 * @since   %%version_number%%
 */
class StubNewsletterTable extends Table
{
	public $id = 0;
	public $subject = '';
	public $published = 0;
	public $mailing_date = null;
	public $access = 0;
	public $archive_flag = 0;
	public $html_version = '';
	public $attachment = '';

	/**
	 * @var object
	 *
	 * @since   %%version_number%%
	 */
	private object $record;

	/**
	 * @param   object  $record  The newsletter record to serve
	 *
	 * @since   %%version_number%%
	 */
	public function __construct(object $record)
	{
		$this->record = $record;
	}

	/**
	 * @param   mixed  $keys   The primary key
	 * @param   bool   $reset  Reset the record (ignored)
	 *
	 * @return  bool
	 *
	 * @since   %%version_number%%
	 */
	public function load($keys = null, $reset = true): bool
	{
		foreach (get_object_vars($this->record) as $key => $value)
		{
			if (property_exists($this, $key))
			{
				$this->$key = $value;
			}
		}

		return true;
	}

	/**
	 * @param   mixed  $pk  The primary key (ignored)
	 *
	 * @return  bool
	 *
	 * @since   %%version_number%%
	 */
	public function hit($pk = null): bool
	{
		return true;
	}
}

/**
 * User double carrying the real authorised view levels of the requester.
 * A guest gets the Joomla 5/6 default guest levels Public (1) and Guest (5).
 *
 * @since   %%version_number%%
 */
class ViewLevelsUser extends User
{
	/**
	 * @var array
	 *
	 * @since   %%version_number%%
	 */
	public array $viewLevels;

	/**
	 * @param   array  $viewLevels  The authorised view levels of this user
	 * @param   bool   $guest       True for a guest
	 * @param   int    $id          The user ID
	 *
	 * @since   %%version_number%%
	 */
	public function __construct(array $viewLevels, bool $guest = true, int $id = 0)
	{
		$this->viewLevels = $viewLevels;
		$this->guest      = $guest;
		$this->id         = $id;
	}

	/**
	 * @return  array  The authorised view levels (Joomla\CMS\User\User API)
	 *
	 * @since   %%version_number%%
	 */
	public function getAuthorisedViewLevels(): array
	{
		return $this->viewLevels;
	}
}

/**
 * Red-green tests for the future single visibility gate in the site
 * NewsletterController::display(), exercised once per view format:
 * format=html (HtmlView) and format=raw with layout=nl_preview (RawView) —
 * the raw URL is exactly the iframe URL of the public newsletter single view.
 *
 * @since   %%version_number%%
 */
class NewsletterControllerTest extends TestCase
{
	/**
	 * Sentinel string standing in for the secret newsletter body
	 *
	 * @var string
	 *
	 * @since   %%version_number%%
	 */
	private const BODY_SENTINEL = 'BWPM-SECRET-NEWSLETTER-BODY-7f3a9c';

	/**
	 * Load the real site classes under test once per test.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	protected function setUp(): void
	{
		parent::setUp();

		require_once BWPOSTMAN_PROJECT_ROOT . '/src/components/com_bwpostman/src/Controller/NewsletterController.php';
		require_once BWPOSTMAN_PROJECT_ROOT . '/src/components/com_bwpostman/src/View/Newsletter/HtmlView.php';
		require_once BWPOSTMAN_PROJECT_ROOT . '/src/components/com_bwpostman/src/View/Newsletter/RawView.php';
	}

	/**
	 * Reset the simulated application so no state leaks into other tests.
	 *
	 * @return  void
	 *
	 * @since   %%version_number%%
	 */
	protected function tearDown(): void
	{
		Factory::$application                = null;
		Access::$authorisedViewLevelsCallback = null;

		parent::tearDown();
	}

	/**
	 * All visibility scenarios crossed with both view formats. Guest view
	 * levels [1, 5] are the Joomla 5/6 default guest levels (Public, Guest);
	 * registered levels [1, 2] add Registered (2).
	 *
	 * @return  array
	 *
	 * @since   %%version_number%%
	 */
	public function provideVisibilityScenarios(): array
	{
		$guestLevels      = [1, 5];
		$registeredLevels = [1, 2];

		$cases = [
			'unpublished newsletter' =>
				[['published' => 0], $guestLevels, true, false],
			'unsent newsletter (no mailing_date)' =>
				[['mailing_date' => null], $guestLevels, true, false],
			'access Special not authorised for guest' =>
				[['access' => 3], $guestLevels, true, false],
			'access Registered requested by guest' =>
				[['access' => 2], $guestLevels, true, false],
			'published sent public newsletter, guest (iframe flow)' =>
				[[], $guestLevels, true, true],
			'published sent archived public newsletter, guest' =>
				[['archive_flag' => 1], $guestLevels, true, true],
			'published sent Registered newsletter, registered user' =>
				[['access' => 2], $registeredLevels, false, true],
		];

		$rows = [];

		foreach ($cases as $name => $case)
		{
			foreach (['html', 'raw'] as $format)
			{
				$rows[$format . ' / ' . $name] = array_merge([$format], $case);
			}
		}

		return $rows;
	}

	/**
	 * The gate pinned by these tests: per view format, a newsletter that is
	 * unpublished, unsent or not accessible for the requester must produce no
	 * newsletter body and must take the Joomla error path (exception or queued
	 * error message); for format=raw the response must contain no body at all.
	 * A published, sent, accessible newsletter (incl. archive items) must
	 * render as before.
	 *
	 * @param   string  $format          The view format: html (HtmlView) or raw (RawView)
	 * @param   array   $overrides       Field overrides for the newsletter record
	 * @param   array   $userLevels      The real authorised view levels of the requester
	 * @param   bool    $guest           True if the requester is a guest
	 * @param   bool    $expectAllowed   True if the newsletter must render
	 *
	 * @return  void
	 *
	 * @dataProvider provideVisibilityScenarios
	 *
	 * @since   %%version_number%%
	 */
	public function testNewsletterSingleViewVisibilityGate(
		string $format,
		array $overrides,
		array $userLevels,
		bool $guest,
		bool $expectAllowed
	): void {
		// The raw requests use layout=nl_preview, exactly like the iframe URL
		// index.php?option=com_bwpostman&view=newsletter&layout=nl_preview&format=raw&id=...
		$layout     = $format === 'raw' ? 'nl_preview' : '';
		$newsletter = $this->makeNewsletter($overrides);
		$user       = new ViewLevelsUser($userLevels, $guest, $guest ? 0 : 42);

		[$output, $thrown, $app] = $this->runDisplay($format, $layout, $newsletter, $user);

		if ($expectAllowed)
		{
			$this->assertNull($thrown, 'Legitimate access must not throw: ' . ($thrown ? $thrown->getMessage() : ''));
			$this->assertStringContainsString(
				self::BODY_SENTINEL,
				$output,
				'Published, sent and accessible newsletter must render the body (' . $format . ')'
			);
			$this->assertFalse($app->hasErrorMessage(), 'Legitimate access must not enqueue an error message');

			return;
		}

		$this->assertStringNotContainsString(
			self::BODY_SENTINEL,
			$output,
			'Restricted newsletter body must not be output (' . $format . ')'
		);
		$this->assertTrue(
			$thrown !== null || $app->hasErrorMessage(),
			'Restricted newsletter must take the Joomla error path (exception or error message, ' . $format . ')'
		);

		if ($format === 'raw')
		{
			$this->assertSame('', $output, 'format=raw response must contain no body at all');
		}
	}

	/**
	 * Build a newsletter record with the given field overrides.
	 *
	 * @param   array  $overrides  Field overrides
	 *
	 * @return  object
	 *
	 * @since   %%version_number%%
	 */
	private function makeNewsletter(array $overrides = []): object
	{
		$newsletter              = new \stdClass();
		$newsletter->id          = 7;
		$newsletter->subject     = 'Test newsletter';
		$newsletter->published   = 1;
		$newsletter->mailing_date = '2026-12-20 10:00:00';
		$newsletter->access      = 1; // Public
		$newsletter->archive_flag = 0;
		$newsletter->html_version = self::BODY_SENTINEL;
		$newsletter->attachment  = '';

		foreach ($overrides as $key => $value)
		{
			$newsletter->$key = $value;
		}

		return $newsletter;
	}

	/**
	 * Simulate one request through the real site NewsletterController::display()
	 * with the mocked application, input, factory, model, table and user, and
	 * capture the rendered output plus a thrown error-path exception.
	 *
	 * @param   string  $format      The view format (html|raw)
	 * @param   string  $layout      The requested layout (nl_preview for raw)
	 * @param   object  $newsletter  The newsletter record the stubs serve
	 * @param   User    $user        The requesting user
	 *
	 * @return  array  [string $output, Throwable|null $thrown, TestSiteApplication $app]
	 *
	 * @since   %%version_number%%
	 */
	private function runDisplay(string $format, string $layout, object $newsletter, User $user): array
	{
		$input = new TestInput();
		$input->set('id', $newsletter->id);
		$input->set('format', $format);

		if ($layout !== '')
		{
			$input->set('layout', $layout);
		}

		$factory = new TestMvcFactory();
		$model   = new StubNewsletterModel($newsletter, self::BODY_SENTINEL);
		$table   = new StubNewsletterTable($newsletter);

		$factory->createModelCallback = static function () use ($model) {
			return $model;
		};
		$factory->createTableCallback = static function () use ($table) {
			return $table;
		};
		$factory->createViewCallback = static function ($name, $viewFormat) {
			return $viewFormat === 'raw' ? new NewsletterRawView() : new NewsletterHtmlView();
		};

		$app = new TestSiteApplication($input, $factory);
		$app->setIdentity($user);

		Factory::$application = $app;

		// The requester's real authorised view levels, served via the Access API too
		Access::$authorisedViewLevelsCallback = static function ($userId) use ($user) {
			return $user->getAuthorisedViewLevels();
		};

		$controller = new NewsletterController();

		$thrown = null;
		ob_start();

		try
		{
			$controller->display();
		}
		catch (\Throwable $e)
		{
			$thrown = $e;
		}

		$output = ob_get_clean();

		return [$output, $thrown, $app];
	}
}
