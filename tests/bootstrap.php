<?php
/**
 * PHPUnit bootstrap file for BwPostman Unit Tests
 *
 * This file is loaded before all tests run.
 * It sets up the autoloader for the project.
 *
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @license GNU/GPL
 */

// Define project root first
if (!defined('BWPOSTMAN_PROJECT_ROOT')) {
    define('BWPOSTMAN_PROJECT_ROOT', __DIR__ . '/..');
}

// Define _JEXEC to prevent "Restricted access" errors in Joomla files
if (!defined('_JEXEC')) {
    define('_JEXEC', 1);
}

// Define JPATH_BASE for Joomla compatibility
if (!defined('JPATH_BASE')) {
    define('JPATH_BASE', BWPOSTMAN_PROJECT_ROOT);
}

// Define JPATH_SITE for Joomla compatibility
if (!defined('JPATH_SITE')) {
    define('JPATH_SITE', BWPOSTMAN_PROJECT_ROOT);
}

// Define JPATH_ADMINISTRATOR for Joomla compatibility
if (!defined('JPATH_ADMINISTRATOR')) {
    define('JPATH_ADMINISTRATOR', BWPOSTMAN_PROJECT_ROOT . '/administrator');
}

// ============================================================================
// STEP 0: Load PSR Mock Interfaces FIRST
// Required because BwLoggerInterface now extends Psr\Log\LoggerInterface
// ============================================================================
$psrMockFiles = [
    '/tests/unit/Mocks/Psr/Log/LoggerInterface.php',
    '/tests/unit/Mocks/Psr/Log/LoggerAwareInterface.php',
    '/tests/unit/Mocks/Psr/Log/LoggerAwareTrait.php',
    '/tests/unit/Mocks/Psr/Log/LogLevel.php',
];

foreach ($psrMockFiles as $file) {
    $filePath = BWPOSTMAN_PROJECT_ROOT . $file;
    if (file_exists($filePath)) {
        require_once $filePath;
    }
}

// ============================================================================
// STEP 1: Load Service Interfaces
// These must be loaded first because Mock classes implement them
// ============================================================================
$serviceInterfaces = [
    'BwFilesystemInterface',
    'BwLoggerInterface',
    'BwUserStateInterface',
    'BwXmlParserInterface',
];

$serviceBasePath = BWPOSTMAN_PROJECT_ROOT . '/src/administrator/components/com_bwpostman/src/Service/';

foreach ($serviceInterfaces as $interface) {
    $interfaceFile = $serviceBasePath . $interface . '.php';
    if (file_exists($interfaceFile)) {
        require_once $interfaceFile;
    }
}

// Load aware interfaces
$awareInterfaces = [
    'BwFilesystemServiceAwareInterface',
    'BwLoggerServiceAwareInterface',
    'BwUserStateServiceAwareInterface',
    'BwXmlParserServiceAwareInterface',
];

foreach ($awareInterfaces as $interface) {
    $interfaceFile = $serviceBasePath . $interface . '.php';
    if (file_exists($interfaceFile)) {
        require_once $interfaceFile;
    }
}

// ============================================================================
// STEP 2: Load old Interfaces (for backward compatibility with mocks)
// Load only Interface and Service directory, skip Libraries
// ============================================================================
$oldInterfaceDirectories = [
    '/tests/unit/Mocks/BoldtWebservice/Component/BwPostman/Administrator/Interfaces/',
    '/tests/unit/Mocks/BoldtWebservice/Component/BwPostman/Administrator/Service/',
];

foreach ($oldInterfaceDirectories as $dir) {
    $fullDir = BWPOSTMAN_PROJECT_ROOT . $dir;
    if (is_dir($fullDir)) {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($fullDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                require_once $file->getPathname();
            }
        }
    }
}

// ============================================================================
// STEP 3: Load Mock classes
// These implement the service interfaces and mock Joomla classes
// Load in specific order to ensure base classes are loaded first
// ============================================================================

// PSR classes already loaded in STEP 0

// Load BwLogger and BwException mocks (depends on PSR LoggerInterface)
// These MUST be loaded BEFORE Composer autoloader to prevent real classes from loading
$bwMockLibraries = [
    '/tests/unit/Mocks/BoldtWebservice/Component/BwPostman/Administrator/Libraries/BwException.php',
    '/tests/unit/Mocks/BoldtWebservice/Component/BwPostman/Administrator/Libraries/BwLogger.php',
];

foreach ($bwMockLibraries as $file) {
    $filePath = BWPOSTMAN_PROJECT_ROOT . $file;
    if (file_exists($filePath)) {
        require_once $filePath;
    }
}

// First load Joomla base classes
$joomlaMockFiles = [
    '/tests/unit/Mocks/Joomla/CMS/Application/CMSApplicationInterface.php',
    '/tests/unit/Mocks/Joomla/CMS/Application/CMSApplication.php',
    '/tests/unit/Mocks/Joomla/CMS/Application/SiteApplication.php',
    '/tests/unit/Mocks/Joomla/CMS/Application/AdministratorApplication.php',
    '/tests/unit/Mocks/Joomla/CMS/Application/ApiApplication.php',
    '/tests/unit/Mocks/Joomla/CMS/Application/ConsoleApplication.php',
    '/tests/unit/Mocks/Joomla/CMS/Factory.php',
    '/tests/unit/Mocks/Joomla/CMS/Language/Text.php',
    '/tests/unit/Mocks/Joomla/CMS/Language/Language.php',
    '/tests/unit/Mocks/Joomla/CMS/HTML/HTMLHelper.php',
    '/tests/unit/Mocks/Joomla/CMS/Router/Route.php',
    '/tests/unit/Mocks/Joomla/CMS/Router/ApiRouter.php',
    '/tests/unit/Mocks/Joomla/CMS/Router/SiteRouter.php',
    '/tests/unit/Mocks/Joomla/CMS/Uri/Uri.php',
    '/tests/unit/Mocks/Joomla/CMS/Session/Session.php',
    '/tests/unit/Mocks/Joomla/CMS/Installer/Installer.php',
    '/tests/unit/Mocks/Joomla/CMS/Installer/InstallerAdapter.php',
    '/tests/unit/Mocks/Joomla/CMS/MVC/Model/ModelInterface.php',
    '/tests/unit/Mocks/Joomla/CMS/MVC/Model/BaseDatabaseModel.php',
    '/tests/unit/Mocks/Joomla/CMS/MVC/Model/AdminModel.php',
    '/tests/unit/Mocks/Joomla/CMS/MVC/Model/ListModel.php',
    '/tests/unit/Mocks/Joomla/CMS/MVC/Factory/MVCFactory.php',
    '/tests/unit/Mocks/Joomla/CMS/MVC/Factory/MVCFactoryAwareTrait.php',
    '/tests/unit/Mocks/Joomla/CMS/MVC/Controller/BaseController.php',
    '/tests/unit/Mocks/Joomla/CMS/MVC/Controller/FormController.php',
    '/tests/unit/Mocks/Joomla/CMS/MVC/View/HtmlView.php',
    '/tests/unit/Mocks/Joomla/CMS/Access/Access.php',
    '/tests/unit/Mocks/Joomla/Console/Command/AbstractCommand.php',
    '/tests/unit/Mocks/Joomla/DI/Container.php',
    '/tests/unit/Mocks/Joomla/CMS/Component/ComponentHelper.php',
    '/tests/unit/Mocks/Joomla/CMS/Log/Log.php',
    '/tests/unit/Mocks/Joomla/CMS/Log/Logger/W3cLogger.php',
    '/tests/unit/Mocks/Joomla/CMS/Log/LogEntry.php',
    '/tests/unit/Mocks/Joomla/Registry/Registry.php',
    '/tests/unit/Mocks/Joomla/Filesystem/File.php',
    '/tests/unit/Mocks/Joomla/Database/DatabaseDriver.php',
    '/tests/unit/Mocks/Joomla/CMS/User/User.php',
    '/tests/unit/Mocks/Joomla/Session/Session.php',
    '/tests/unit/Mocks/Joomla/CMS/Table/Table.php',
];

foreach ($joomlaMockFiles as $file) {
    $filePath = BWPOSTMAN_PROJECT_ROOT . $file;
    if (file_exists($filePath)) {
        require_once $filePath;
    }
}

// Then load Service mock classes
$serviceMockFiles = [
    '/tests/unit/Mocks/MockFileService.php',
    '/tests/unit/Mocks/MockDatabase.php',
    '/tests/unit/Mocks/MockState.php',
    '/tests/unit/Mocks/MockStateManager.php',
    '/tests/unit/Mocks/MockFactory.php',
];

foreach ($serviceMockFiles as $file) {
    $filePath = BWPOSTMAN_PROJECT_ROOT . $file;
    if (file_exists($filePath)) {
        require_once $filePath;
    }
}

// Then load all other mock classes
$mocksBaseDir = BWPOSTMAN_PROJECT_ROOT . '/tests/unit/Mocks/';
if (is_dir($mocksBaseDir)) {
    $iterator = new \RecursiveIteratorIterator(
        new \RecursiveDirectoryIterator($mocksBaseDir, \RecursiveDirectoryIterator::SKIP_DOTS),
        \RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            // Skip files already loaded
            $path = $file->getPathname();
            $skip = false;
            foreach ($serviceMockFiles as $smf) {
                if (strpos($path, $smf) !== false) {
                    $skip = true;
                    break;
                }
            }
            if (!$skip && strpos($path, '/BoldtWebservice/') === false &&
                strpos($path, '/Joomla/') === false &&
                strpos($path, '/Psr/') === false) {
                require_once $path;
            }
        }
    }
}

// ============================================================================
// STEP 3: Load Composer autoloader
// ============================================================================
$autoloadPath = BWPOSTMAN_PROJECT_ROOT . '/vendor/autoload.php';

if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
} else {
    fwrite(STDERR, "Composer autoloader not found at: " . $autoloadPath . PHP_EOL);
    exit(1);
}

// ============================================================================
// STEP 4: Register autoloader for test classes
// ============================================================================
spl_autoload_register(function ($class) {
    $prefix = 'BoldtWebservice\\Component\\BwPostman\\Tests\\';
    $baseDir = BWPOSTMAN_PROJECT_ROOT . '/tests/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);

    // Convert namespace to file path
    $filePath = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    // Replace 'Unit' with 'unit' in the path
    $normalizedPath = str_replace('/Unit/', '/unit/', $filePath);

    if (file_exists($normalizedPath)) {
        require $normalizedPath;
        return;
    }

    // Fallback: try original path
    if (file_exists($filePath)) {
        require $filePath;
        return;
    }

    // Fallback: try with all lowercase
    $lowerFile = $baseDir . str_replace('\\', '/', strtolower($relativeClass)) . '.php';
    if (file_exists($lowerFile)) {
        require $lowerFile;
        return;
    }
});

// ============================================================================
// STEP 5: Load Service Implementations
// ============================================================================
$serviceImplementations = [
    'BwFilesystemService',
    'BwLoggerService',
    'BwUserStateService',
    'BwXmlParserService',
];

foreach ($serviceImplementations as $service) {
    $serviceFile = $serviceBasePath . $service . '.php';
    if (file_exists($serviceFile)) {
        require_once $serviceFile;
    }
}

// ============================================================================
// STEP 6: Load Helper classes
// ============================================================================
$helperBasePath = BWPOSTMAN_PROJECT_ROOT . '/src/administrator/components/com_bwpostman/Helper/';
$helperFiles = [
    'BwPostmanCampaignHelper.php',
    'BwPostmanHTMLHelper.php',
    'BwPostmanInstallHelper.php',
    'BwPostmanMaintenanceHelper.php',
    'BwPostmanNewsletterHelper.php',
    'BwPostmanHelper.php',
];

foreach ($helperFiles as $helperFile) {
    $filePath = $helperBasePath . $helperFile;
    if (file_exists($filePath)) {
        require_once $filePath;
    }
}

// ============================================================================
// STEP 7: Load required Traits (must be loaded before models)
// ============================================================================
$adminBasePath = BWPOSTMAN_PROJECT_ROOT . '/src/administrator/components/com_bwpostman/src/';
$traitFiles = [
    'Traits/BwLoggerTrait.php',
    'Service/BwLoggerServiceAwareTrait.php',
    'Service/BwXmlParserServiceAwareTrait.php',
    'Service/BwFilesystemServiceAwareTrait.php',
    'Service/BwUserStateServiceAwareTrait.php',
];

foreach ($traitFiles as $traitFile) {
    $filePath = $adminBasePath . $traitFile;
    if (file_exists($filePath)) {
        require_once $filePath;
    }
}

// ============================================================================
// STEP 7b: Load the custom MVC factory. Its namespace has no Administrator
// segment, so the composer autoload-dev mapping does not cover it; the real
// services/provider.php loads it via require_once as well.
// ============================================================================
require_once $adminBasePath . 'MVC/BwPostmanMVCFactory.php';

// ============================================================================
// STEP 8: Load Models used in tests
// ============================================================================
$modelFiles = [
    'Model/MaintenanceModel.php',
    'Model/NewsletterModel.php',
    'Model/TemplatesModel.php',
];

foreach ($modelFiles as $modelFile) {
    $filePath = $adminBasePath . $modelFile;
    if (file_exists($filePath)) {
        require_once $filePath;
    }
}

// Site models used in tests (the composer autoload-dev mapping covers the
// Administrator prefix only, so load the Site classes explicitly here)
$siteBasePath = BWPOSTMAN_PROJECT_ROOT . '/src/components/com_bwpostman/src/';
$siteModelFiles = [
    'Model/EditModel.php',
];

foreach ($siteModelFiles as $modelFile) {
    $filePath = $siteBasePath . $modelFile;
    if (file_exists($filePath)) {
        require_once $filePath;
    }
}

// ============================================================================
// STEP 9: Load required Libraries (use mocks instead of real classes)
// ============================================================================
// Note: We're using mock versions of BwException and BwLogger loaded earlier
// Skip loading the real library files to avoid duplicate class declarations


// Ensure SimpleXMLElement is available (PHP core class, but let's verify)
if (!class_exists('SimpleXMLElement')) {
    fwrite(STDERR, "SimpleXMLElement class not available. Please check PHP XML extension.\n");
    exit(1);
}
