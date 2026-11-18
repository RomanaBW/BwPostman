<?php

/**
 * Skeleton generator: Services & Dependency Injection for a Joomla 5/6 component
 * ============================================================================
 * Run once inside an EMPTY test directory (NOT directly inside your Joomla project):
 *
 *     php create_skeleton.php [target-directory]
 *
 * Generates all PHP files as real files:
 *   - 3 services (Filesystem, UserState, Logger) with interfaces,
 *     Aware interfaces and Aware traits
 *   - Custom MVC factory with service injection
 *   - services/provider.php
 *   - Example models for Administrator AND Site
 *   - PHPUnit test
 *
 * All custom classes carry the class prefix (default: "Bw"), all generated
 * PHP files get a full file header DocBlock (BwPostman style) as well as
 * Joomla-idiomatic class, property and method DocBlocks (@since %%version%%).
 *
 * DRY principle: services live ONLY in the Administrator part (that is also
 * where the single services/provider.php lives, which runs on boot for BOTH
 * Site and Admin – com_content does it the same way). Site classes import the
 * services via the Administrator namespace; both prefixes are autoloadable
 * system-wide.
 *
 * Verify before using in production:
 *  1. DONE: the parent constructor of Joomla\CMS\MVC\Factory\MVCFactory is
 *     __construct($namespace, ?LoggerInterface $logger = null) – identical
 *     since Joomla 4.0.0 (verified for Joomla 5 and 6).
 *  2. ACL checks belong in the controllers, NEVER solely in shared services.
 */

// ----------------------------- CONFIGURATION ---------------------------------

const VENDOR       = 'BoldtWebservice';        // vendor namespace
const PACKAGE      = 'BwPostman';      // component name (CamelCase)
const ELEMENT      = 'com_bwpostman';  // lower-cased component name
const CLASS_PREFIX = 'Bw';          // prefix for all custom classes (may be '')
const SINCE        = '4.4.0';       // @since tag for all DocBlocks
const AUTHOR       = 'Romana Boldt';
const COPYRIGHT    = '(C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>';
const SUPPORT      = 'https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html';

// ----------------------------- SHORTCUTS -------------------------------------

define('P',          CLASS_PREFIX);
define('NS_ADMIN',    '\\' . VENDOR . '\\Component\\' . PACKAGE . '\\Administrator');
define('NS_BASE',     '\\' . VENDOR . '\\Component\\' . PACKAGE);
define('NS_ESCAPED',  '\\\\' . VENDOR . '\\\\Component\\\\' . PACKAGE);
define('DIR_ADMIN',   'administrator/components/' . ELEMENT);
define('DIR_SITE',    'components/' . ELEMENT);

$files  = [];
$titles = [];

/**
 * Builds the file header DocBlock (BwPostman style). %%version_number%% and
 * %%copyright_year%% are left for your build process (phing/ant) to replace.
 *
 * @param   string  $title   One-line description of the file.
 * @param   string  $client  'Admin' or 'Site' (for the @package tag).
 *
 * @return  string
 */
$fileHeader = static function (string $title, string $client = 'Admin'): string {
    $package = PACKAGE . '-' . $client;

    return "/**\n"
        . " * " . PACKAGE . " component\n"
        . " *\n"
        . " * " . $title . "\n"
        . " *\n"
        . " * @version %%version_number%%\n"
        . " * @package " . $package . "\n"
        . " * @author " . AUTHOR . "\n"
        . " * @copyright " . COPYRIGHT . "\n"
        . " * @support " . SUPPORT . "\n"
        . " * @license GNU/GPL, see LICENSE.txt\n"
        . " * This program is free software: you can redistribute it and/or modify\n"
        . " * it under the terms of the GNU General Public Licence as published by\n"
        . " * the Free Software Foundation, either version 3 of the Licence, or\n"
        . " * (at your option) any later version.\n"
        . " *\n"
        . " * This program is distributed in the hope that it will be useful,\n"
        . " * but WITHOUT ANY WARRANTY; without even the implied warranty of\n"
        . " * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the\n"
        . " * GNU General Public Licence for more details.\n"
        . " *\n"
        . " * You should have received a copy of the GNU General Public Licence\n"
        . " * along with this program.  If not, see <http://www.gnu.org/licenses/>.\n"
        . " */\n";
};

// ------------------------- 1. SERVICES (Admin only) ---------------------------
// Per service: interface, implementation, Aware interface, Aware trait.
// Class names carry the configured prefix, e.g. BwFilesystemService.
// Setter and property names stay unprefixed (setFilesystem / $filesystemService)
// for natural reading at the call site.

/**
 * @param   string  $name      Service base name (Filesystem, UserState, ...)
 * @param   string  $desc      Short service description for class DocBlocks
 * @param   string  $property  Property name in consumers (filesystemService, ...)
 * @param   string  $ifaceBody Interface methods (with DocBlocks, {SINCE} placeholder)
 * @param   string  $implBody  Class body incl. use statements and class DocBlock
 *
 * @return  void
 */
$addService = static function (string $name, string $desc, string $property, string $ifaceBody, string $implBody) use (&$files, &$titles): void {
    $iface = P . $name . 'Interface';
    $class = P . $name . 'Service';

    $titles['src/Service/' . $iface . '.php'] = $desc . ' – interface.';
    $files['src/Service/' . $iface . '.php'] =
        "namespace " . NS_ADMIN . "\\Service;\n\n"
        . "/**\n"
        . " * " . $desc . "\n"
        . " *\n"
        . " * @since   " . SINCE . "\n"
        . " */\n"
        . "interface {$iface}\n{\n" . $ifaceBody . "\n}\n";

    $titles['src/Service/' . $class . '.php'] = $desc . ' – implementation.';
    $files['src/Service/' . $class . '.php'] =
        "namespace " . NS_ADMIN . "\\Service;\n\n"
        . $implBody . "\n";

    $titles['src/Service/' . $class . 'AwareInterface.php'] = $desc . ' – Aware interface.';
    $files['src/Service/' . $class . 'AwareInterface.php'] =
        "namespace " . NS_ADMIN . "\\Service;\n\n"
        . "/**\n"
        . " * Interface for classes that can receive the " . $desc . "\n"
        . " *\n"
        . " * @since   " . SINCE . "\n"
        . " */\n"
        . "interface {$class}AwareInterface\n{\n"
        . "    /**\n"
        . "     * Sets the " . $desc . "\n"
        . "     *\n"
        . "     * @param   \\{NS_ADMIN}\\Service\\{$iface}  \$service  The service instance.\n"
        . "     *\n"
        . "     * @return  void\n"
        . "     *\n"
        . "     * @since   " . SINCE . "\n"
        . "     */\n"
        . "    public function set{$name}({$iface} \$service): void;\n"
        . "}\n";

    $titles['src/Service/' . $class . 'AwareTrait.php'] = $desc . ' – Aware trait.';
    $files['src/Service/' . $class . 'AwareTrait.php'] =
        "namespace " . NS_ADMIN . "\\Service;\n\n"
        . "/**\n"
        . " * Trait for classes that consume the " . $desc . "\n"
        . " *\n"
        . " * @since   " . SINCE . "\n"
        . " */\n"
        . "trait {$class}AwareTrait\n{\n"
        . "    /**\n"
        . "     * The " . $desc . "\n"
        . "     *\n"
        . "     * @var    {$iface}\n"
        . "     * @since  " . SINCE . "\n"
        . "     */\n"
        . "    protected {$iface} \${$property};\n\n"
        . "    /**\n"
        . "     * Sets the " . $desc . "\n"
        . "     *\n"
        . "     * @param   {$iface}  \$service  The service instance.\n"
        . "     *\n"
        . "     * @return  void\n"
        . "     *\n"
        . "     * @since   " . SINCE . "\n"
        . "     */\n"
        . "    public function set{$name}({$iface} \$service): void\n"
        . "    {\n"
        . "        \$this->{$property} = \$service;\n"
        . "    }\n"
        . "}\n";
};

// --- 1a. FilesystemService -------------------------------------------------
$addService(
    'Filesystem',
    'Filesystem service',
    'filesystemService',
    <<<'PHP'
    /**
     * Checks whether a file or directory exists.
     *
     * @param   string  $path  Path to the file or directory.
     *
     * @return  boolean  True if the path exists.
     *
     * @since   {SINCE}
     */
    public function exists(string $path): bool;

    /**
     * Writes content to a file.
     *
     * @param   string  $path     Path to the file.
     * @param   string  $content  Content to write.
     *
     * @return  boolean  True on success.
     *
     * @since   {SINCE}
     */
    public function write(string $path, string $content): bool;

    /**
     * Deletes a file.
     *
     * @param   string  $path  Path to the file.
     *
     * @return  boolean  True on success.
     *
     * @since   {SINCE}
     */
    public function delete(string $path): bool;
PHP,
    <<<PHP
use Joomla\\CMS\\Filesystem\\File;

/**
 * Filesystem service implementation.
 *
 * The ONLY class of the component touching Joomla's filesystem classes.
 * That is exactly why: this class is not unit tested (integration test!),
 * everything else is mocked against the interface.
 *
 * @since   {SINCE}
 */
class {P}FilesystemService implements {P}FilesystemServiceInterface
{
    /**
     * Checks whether a file or directory exists.
     *
     * @param   string  \$path  Path to the file or directory.
     *
     * @return  boolean  True if the path exists.
     *
     * @since   {SINCE}
     */
    public function exists(string \$path): bool
    {
        return File::exists(\$path);
    }

    /**
     * Writes content to a file.
     *
     * @param   string  \$path     Path to the file.
     * @param   string  \$content  Content to write.
     *
     * @return  boolean  True on success.
     *
     * @since   {SINCE}
     */
    public function write(string \$path, string \$content): bool
    {
        return File::write(\$path, \$content) !== false;
    }

    /**
     * Deletes a file.
     *
     * @param   string  \$path  Path to the file.
     *
     * @return  boolean  True on success.
     *
     * @since   {SINCE}
     */
    public function delete(string \$path): bool
    {
        return File::delete(\$path);
    }
}
PHP
);

// --- 1b. UserStateService ---------------------------------------------------
$addService(
    'UserState',
    'User state service',
    'userStateService',
    <<<'PHP'
    /**
     * Returns a user state value from the session.
     *
     * @param   string  $key      State key (without component prefix).
     * @param   mixed   $default  Default value if the key does not exist.
     *
     * @return  mixed  The state value.
     *
     * @since   {SINCE}
     */
    public function get(string $key, mixed $default = null): mixed;

    /**
     * Stores a user state value in the session.
     *
     * @param   string  $key    State key (without component prefix).
     * @param   mixed   $value  Value to store.
     *
     * @return  mixed  The previous value.
     *
     * @since   {SINCE}
     */
    public function set(string $key, mixed $value): mixed;
PHP,
    <<<PHP
use Joomla\\CMS\\Factory;

/**
 * User state service implementation.
 *
 * Wraps access to session / user state values, scoped to the
 * component (prevents name collisions in the session store).
 *
 * Note: in Joomla 5/6 Factory::getSession() is deprecated.
 * The supported way is Factory::getApplication()->getSession().
 *
 * @since   {SINCE}
 */
class {P}UserStateService implements {P}UserStateServiceInterface
{
    /**
     * Returns a user state value from the session.
     *
     * @param   string  \$key      State key (without component prefix).
     * @param   mixed   \$default  Default value if the key does not exist.
     *
     * @return  mixed  The state value.
     *
     * @since   {SINCE}
     */
    public function get(string \$key, mixed \$default = null): mixed
    {
        return Factory::getApplication()
            ->getSession()
            ->get('com_mycomp.' . \$key, \$default);
    }

    /**
     * Stores a user state value in the session.
     *
     * @param   string  \$key    State key (without component prefix).
     * @param   mixed   \$value  Value to store.
     *
     * @return  mixed  The previous value.
     *
     * @since   {SINCE}
     */
    public function set(string \$key, mixed \$value): mixed
    {
        return Factory::getApplication()
            ->getSession()
            ->set('com_mycomp.' . \$key, \$value);
    }
}
PHP
);

// --- 1c. LoggerService ------------------------------------------------------
$addService(
    'Logger',
    'Logger service',
    'loggerService',
    <<<'PHP'
    /**
     * Logs a debug message.
     *
     * @param   string  $message  Message to log.
     * @param   array   $context  Additional context data.
     *
     * @return  void
     *
     * @since   {SINCE}
     */
    public function debug(string $message, array $context = []): void;

    /**
     * Logs an info message.
     *
     * @param   string  $message  Message to log.
     * @param   array   $context  Additional context data.
     *
     * @return  void
     *
     * @since   {SINCE}
     */
    public function info(string $message, array $context = []): void;

    /**
     * Logs an error message.
     *
     * @param   string  $message  Message to log.
     * @param   array   $context  Additional context data.
     *
     * @return  void
     *
     * @since   {SINCE}
     */
    public function error(string $message, array $context = []): void;
PHP,
    <<<PHP
use Joomla\\CMS\\Log\\Log;

/**
 * Logger service implementation.
 *
 * Deliberately minimal (3 methods instead of the full Joomla log API):
 * a small, stable interface survives refactors in the core.
 *
 * @since   {SINCE}
 */
class {P}LoggerService implements {P}LoggerServiceInterface
{
    /**
     * The log context (category) for all log entries of this service.
     *
     * @var    string
     * @since  {SINCE}
     */
    private readonly string \$context;

    /**
     * Constructor.
     *
     * @param   string  \$context  Log context (defaults to the component name).
     *
     * @since   {SINCE}
     */
    public function __construct(string \$context = 'com_mycomp')
    {
        \$this->context = \$context;
    }

    /**
     * Logs a debug message.
     *
     * @param   string  \$message  Message to log.
     * @param   array   \$context  Additional context data.
     *
     * @return  void
     *
     * @since   {SINCE}
     */
    public function debug(string \$message, array \$context = []): void
    {
        Log::add(\$message, Log::DEBUG, \$this->context);
    }

    /**
     * Logs an info message.
     *
     * @param   string  \$message  Message to log.
     * @param   array   \$context  Additional context data.
     *
     * @return  void
     *
     * @since   {SINCE}
     */
    public function info(string \$message, array \$context = []): void
    {
        Log::add(\$message, Log::INFO, \$this->context);
    }

    /**
     * Logs an error message.
     *
     * @param   string  \$message  Message to log.
     * @param   array   \$context  Additional context data.
     *
     * @return  void
     *
     * @since   {SINCE}
     */
    public function error(string \$message, array \$context = []): void
    {
        Log::add(\$message, Log::ERROR, \$this->context);
    }
}
PHP
);

// ------------------------- 2. MVC FACTORY -------------------------------------

$titles['src/MVC/' . P . PACKAGE . 'MVCFactory.php'] = 'Custom MVC factory with service injection.';
$files['src/MVC/' . P . PACKAGE . 'MVCFactory.php'] = <<<'PHP'
namespace {NS_ADMIN}\MVC;

use {NS_ADMIN}\Service\{P}FilesystemServiceAwareInterface;
use {NS_ADMIN}\Service\{P}FilesystemServiceInterface;
use {NS_ADMIN}\Service\{P}LoggerServiceAwareInterface;
use {NS_ADMIN}\Service\{P}LoggerServiceInterface;
use {NS_ADMIN}\Service\{P}UserStateServiceAwareInterface;
use {NS_ADMIN}\Service\{P}UserStateServiceInterface;
use Joomla\CMS\MVC\Factory\MVCFactory;
use Joomla\CMS\MVC\Model\ModelInterface;
use Joomla\DI\Container;
use Psr\Log\LoggerInterface;

/**
 * Extended MVC factory with service injection.
 *
 * After creating an MVC object it checks which Aware interfaces the object
 * implements and injects the matching services from the component's
 * container. Adding a new service = one more if-line in injectServices().
 *
 * NOTE (verified): the parent constructor signature is
 * __construct($namespace, ?LoggerInterface $logger = null) – identical since
 * Joomla 4.0.0, so it works for Joomla 5 and 6 alike. See the constructor
 * DocBlock below.
 *
 * @since   {SINCE}
 */
class {P}{PACKAGE}MVCFactory extends MVCFactory
{
    /**
     * The component's DI container, used to resolve the services to inject.
     *
     * @var    Container
     * @since  {SINCE}
     */
    private readonly Container $container;

    /**
     * Constructor.
     *
     * Matches the parent signature ($namespace + optional PSR-3 logger,
     * identical since Joomla 4.0.0) and adds the component's DI container,
     * which is only used here to resolve the services to inject. We always
     * construct the factory ourselves in services/provider.php, so the extra
     * parameter is safe.
     *
     * @param   string           $namespace  The component namespace prefix.
     * @param   Container        $container  The component's DI container.
     * @param   LoggerInterface  $logger     Optional PSR-3 logger (passed to parent).
     *
     * @since   {SINCE}
     */
    public function __construct(string $namespace, private readonly Container $container, ?LoggerInterface $logger = null)
    {
        parent::__construct($namespace, $logger);
    }

    /**
     * Creates and returns a model object, with services injected.
     *
     * NOTE ON SIGNATURE: the parent MVCFactory deliberately declares no
     * parameter types (maximising backwards compatibility). Adding parameter
     * types here would violate contravariance and cause a fatal PHP error
     * ("must be compatible with parent"). Adding the RETURN type, however,
     * is allowed (covariant) and documents the contract for consumers.
     *
     * @param   string  $name    The model name.
     * @param   string  $prefix  The client prefix ('Administrator', 'Site', ...).
     * @param   array   $config  Configuration array for the model.
     *
     * @return  ModelInterface|null  The model object on success, null otherwise.
     *
     * @since   {SINCE}
     */
    public function createModel($name, $prefix = '', $config = []): ?ModelInterface
    {
        $model = parent::createModel($name, $prefix, $config);

        return $model !== null ? $this->injectServices($model) : null;
    }

    // Extend analogously for views/tables if they need services:
    // public function createView(string $name, string $prefix = '', array $config = []): ?ViewInterface
    // public function createTable(string $name, string $prefix = '', array $config = []): ?TableInterface

    /**
     * Injects all known services an object is aware of.
     *
     * @param   object  $object  The freshly created MVC object.
     *
     * @return  object  The same object with services injected.
     *
     * @since   {SINCE}
     */
    private function injectServices(object $object): object
    {
        if ($object instanceof {P}FilesystemServiceAwareInterface) {
            $object->setFilesystem(
                $this->container->get({P}FilesystemServiceInterface::class)
            );
        }

        if ($object instanceof {P}UserStateServiceAwareInterface) {
            $object->setUserState(
                $this->container->get({P}UserStateServiceInterface::class)
            );
        }

        if ($object instanceof {P}LoggerServiceAwareInterface) {
            $object->setLogger(
                $this->container->get({P}LoggerServiceInterface::class)
            );
        }

        return $object;
    }
}
PHP;

// ------------------------- 3. SERVICE PROVIDER --------------------------------

$titles['services/provider.php'] = 'DI service provider of the component (Site AND Admin).';
$files['services/provider.php'] = <<<'PHP'
\defined('_JEXEC') or die;

use {NS_ADMIN}\MVC\{P}{PACKAGE}MVCFactory;
use {NS_ADMIN}\Service\{P}FilesystemService;
use {NS_ADMIN}\Service\{P}FilesystemServiceInterface;
use {NS_ADMIN}\Service\{P}LoggerService;
use {NS_ADMIN}\Service\{P}LoggerServiceInterface;
use {NS_ADMIN}\Service\{P}UserStateService;
use {NS_ADMIN}\Service\{P}UserStateServiceInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

/**
 * The service provider of the component.
 *
 * It defines HOW each service is created – not WHO consumes it.
 * On boot Joomla creates a child container and runs this register() once.
 * The provider applies to Site AND Administrator (com_content does the same).
 *
 * @since   {SINCE}
 */
return new class implements ServiceProviderInterface
{
    /**
     * Registers the services of the component in the DI container.
     *
     * Services are always keyed by the interface, so the implementation
     * can be swapped later without touching any consumer.
     *
     * @param   Container  $container  The DI container.
     *
     * @return  void
     *
     * @since   {SINCE}
     */
    public function register(Container $container): void
    {
        $container->set(
            {P}FilesystemServiceInterface::class,
            static fn (Container $c) => new {P}FilesystemService()
        );

        $container->set(
            {P}UserStateServiceInterface::class,
            static fn (Container $c) => new {P}UserStateService()
        );

        $container->set(
            {P}LoggerServiceInterface::class,
            static fn (Container $c) => new {P}LoggerService()
        );

        // Register our custom MVC factory instead of the core one,
        // so that models (Site and Admin!) get their services injected.
        $container->set(
            MVCFactoryInterface::class,
            static fn (Container $c) => new {P}{PACKAGE}MVCFactory('{NS_ESCAPED}', $c)
        );
    }
};
PHP;

// ------------------------- 4. EXAMPLE MODEL (Admin) ----------------------------

$titles['src/Model/ExportModel.php'] = 'Example model consuming all three services (Admin).';
$files['src/Model/ExportModel.php'] = <<<'PHP'
namespace {NS_ADMIN}\Model;

use {NS_ADMIN}\Service\{P}FilesystemServiceAwareInterface;
use {NS_ADMIN}\Service\{P}FilesystemServiceAwareTrait;
use {NS_ADMIN}\Service\{P}LoggerServiceAwareInterface;
use {NS_ADMIN}\Service\{P}LoggerServiceAwareTrait;
use {NS_ADMIN}\Service\{P}UserStateServiceAwareInterface;
use {NS_ADMIN}\Service\{P}UserStateServiceAwareTrait;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

/**
 * Example model consuming all three services.
 *
 * No Factory:: calls, no container access, no static File::exists() –
 * all dependencies arrive via setters (injected by the MVC factory).
 * In the unit test, mocks are passed through those very same setters.
 *
 * @since   {SINCE}
 */
class ExportModel extends BaseDatabaseModel implements
    {P}FilesystemServiceAwareInterface,
    {P}UserStateServiceAwareInterface,
    {P}LoggerServiceAwareInterface
{
    use {P}FilesystemServiceAwareTrait;
    use {P}UserStateServiceAwareTrait;
    use {P}LoggerServiceAwareTrait;

    /**
     * Exports data to a file.
     *
     * @param   string  $file  Target file path.
     *
     * @return  boolean  True on success, false on failure.
     *
     * @since   {SINCE}
     */
    public function exportTo(string $file): bool
    {
        $lastRun = $this->userStateService->get('last_export');

        if (!$this->filesystemService->exists(\dirname($file))) {
            $this->loggerService->error(
                'Export failed: target directory missing',
                ['file' => $file, 'last_run' => $lastRun]
            );

            return false;
        }

        // ... actual export logic ...

        $this->userStateService->set('last_export', time());

        return true;
    }
}
PHP;

// ------------------------- 5. EXAMPLE MODEL (Site) ----------------------------

$titles['site/Model/ExportModel.php'] = 'Site example model importing the Admin services (DRY).';
$files['site/Model/ExportModel.php'] = <<<'PHP'
namespace {NS_BASE}\Site\Model;

use {NS_ADMIN}\Service\{P}FilesystemServiceAwareInterface;
use {NS_ADMIN}\Service\{P}FilesystemServiceAwareTrait;
use {NS_ADMIN}\Service\{P}LoggerServiceAwareInterface;
use {NS_ADMIN}\Service\{P}LoggerServiceAwareTrait;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

/**
 * Site example model.
 *
 * Shows how the Site part imports the services from the Administrator
 * namespace (both prefixes are autoloadable system-wide) – DRY, no second
 * Service folder required.
 *
 * SECURITY: ACL checks belong in the Site controller, NEVER solely in
 * shared services.
 *
 * @since   {SINCE}
 */
class ExportModel extends BaseDatabaseModel implements
    {P}FilesystemServiceAwareInterface,
    {P}LoggerServiceAwareInterface
{
    use {P}FilesystemServiceAwareTrait;
    use {P}LoggerServiceAwareTrait;

    /**
     * Returns the size of a file.
     *
     * @param   string  $file  Path to the file.
     *
     * @return  integer|null  File size in bytes, null if the file does not exist.
     *
     * @since   {SINCE}
     */
    public function fileSize(string $file): ?int
    {
        if (!$this->filesystemService->exists($file)) {
            $this->loggerService->error('File not found', ['file' => $file]);

            return null;
        }

        return \filesize($file) ?: null;
    }
}
PHP;

// ------------------------- 6. UNIT TEST ---------------------------------------

$titles['tests/ExportModelTest.php'] = 'Unit test for the example model (all dependencies mocked).';
$files['tests/ExportModelTest.php'] = <<<'PHP'
namespace {NS_ADMIN}\Tests;

use {NS_ADMIN}\Model\ExportModel;
use {NS_ADMIN}\Service\{P}FilesystemServiceInterface;
use {NS_ADMIN}\Service\{P}LoggerServiceInterface;
use {NS_ADMIN}\Service\{P}UserStateServiceInterface;
use PHPUnit\Framework\TestCase;

/**
 * Unit test for the example model.
 *
 * Runs without the Joomla bootstrap, without a filesystem and without a
 * session: all dependencies are mocks of the respective interface.
 *
 * @since   {SINCE}
 */
final class ExportModelTest extends TestCase
{
    /**
     * Tests that the export fails when the target directory is missing.
     *
     * @return  void
     *
     * @since   {SINCE}
     */
    public function testExportFailsWhenDirectoryMissing(): void
    {
        $fs = $this->createMock({P}FilesystemServiceInterface::class);
        $fs->method('exists')->willReturn(false);

        $logger = $this->createMock({P}LoggerServiceInterface::class);
        $logger->expects($this->once())->method('error');

        $userState = $this->createMock({P}UserStateServiceInterface::class);
        $userState->method('get')->willReturn(12345);
        $userState->expects($this->never())->method('set');

        $model = new ExportModel();
        $model->setFilesystem($fs);
        $model->setUserState($userState);
        $model->setLogger($logger);

        self::assertFalse($model->exportTo('/tmp/export.csv'));
    }

    /**
     * Tests a successful export.
     *
     * @return  void
     *
     * @since   {SINCE}
     */
    public function testExportSucceeds(): void
    {
        $fs = $this->createMock({P}FilesystemServiceInterface::class);
        $fs->method('exists')->willReturn(true);

        $logger = $this->createMock({P}LoggerServiceInterface::class);

        $userState = $this->createMock({P}UserStateServiceInterface::class);
        $userState->expects($this->once())->method('set');

        $model = new ExportModel();
        $model->setFilesystem($fs);
        $model->setUserState($userState);
        $model->setLogger($logger);

        self::assertTrue($model->exportTo('/tmp/export.csv'));
    }
}
PHP;

// ------------------------- 7. README -------------------------------------------

$files['README.md'] = <<<'MD'
# Service skeleton for com_mycomp (Joomla 5/6)

Generated with create_skeleton.php. All custom classes carry the class
prefix (default: "Bw"), e.g. BwFilesystemService, BwLoggerServiceInterface,
BwMycompMVCFactory – so they are easy to distinguish from Joomla core classes.
All PHP files carry a full file header DocBlock; %%version_number%% and
%%copyright_year%% are left for your build process (phing/ant) to replace.

Structure:

- administrator/components/com_mycomp/src/Service/   Services (ONLY here, DRY)
- administrator/components/com_mycomp/src/MVC/       Custom MVC factory with service injection
- administrator/components/com_mycomp/services/      The ONE provider (boots for Site AND Admin)
- administrator/components/com_mycomp/src/Model/     Admin example model
- administrator/components/com_mycomp/tests/         PHPUnit tests with interface mocks
- components/com_mycomp/src/Model/                   Site example model (imports Admin services)

## Adding a fourth service (e.g. an XmlParser)

1. Interface `BwXmlParserServiceInterface` (+ method, e.g. parse(string $xml))
2. Implementation `BwXmlParserService`
3. Aware interface + trait (`setXmlParser(...)`)
4. One `$container->set()` line in services/provider.php
5. One `if` line in BwMycompMVCFactory::injectServices()

After that any model/view/table can use the service by pulling in interface +
trait – the MVC factory injects it automatically.

## Verify before using in production

1. The parent constructor of `Joomla\CMS\MVC\Factory\MVCFactory` differs
   between Joomla versions (Joomla 6: $namespace + optional PSR-3 logger).
   Check it for the lowest version you support.
2. ACL checks always belong in the controllers, never in shared services.
MD;

// ------------------------- GENERATION -----------------------------------------

$target      = $argv[1] ?? getcwd();
$prefixAdmin = $target . '/' . DIR_ADMIN;
$prefixSite  = $target . '/' . DIR_SITE;

foreach ($files as $relative => $content) {
    // The Site example model belongs into the component's Site branch.
    $client = 'Admin';

    if (str_starts_with($relative, 'site/')) {
        $prefix   = $prefixSite;
        $relative = substr($relative, \strlen('site/'));
        $client   = 'Site';
    } else {
        $prefix = $prefixAdmin;
    }

    $content = str_replace(
        ['{NS_ADMIN}', '{NS_BASE}', '{P}', '{PACKAGE}', '{NS_ESCAPED}', '{SINCE}'],
        [NS_ADMIN, NS_BASE, P, PACKAGE, NS_ESCAPED, SINCE],
        $content
    );

    // File header DocBlock + PHP open tag for all PHP files (not the README).
    if (str_ends_with($relative, '.php')) {
        $title   = $titles[$relative] ?? $client . ' class of the ' . PACKAGE . ' component.';
        $content = "<?php\n\n" . $fileHeader($title, $client) . "\n" . $content;
    }

    $path = $prefix . '/' . $relative;

    if (!is_dir(\dirname($path)) && !@mkdir(\dirname($path), 0755, true)) {
        fwrite(STDERR, "ERROR: cannot create directory: " . \dirname($path) . "\n");
        exit(1);
    }

    if (file_put_contents($path, $content) === false) {
        fwrite(STDERR, "ERROR: cannot write: $path\n");
        exit(1);
    }

    echo "created: $path\n";
}

echo "\nDone. " . \count($files) . " files generated.\n";
echo "Next steps: read README.md, verify the MVCFactory constructor.\n";
