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

// Define project root
if (!defined('BWPOSTMAN_PROJECT_ROOT')) {
    define('BWPOSTMAN_PROJECT_ROOT', __DIR__ . '/..');
}

// Ensure Composer autoloader is available
$autoloadPath = BWPOSTMAN_PROJECT_ROOT . '/vendor/autoload.php';

if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
} else {
    fwrite(STDERR, "Composer autoloader not found at: " . $autoloadPath . PHP_EOL);
    exit(1);
}

// Register additional test namespace for easier loading
// This ensures PHPUnit can find our test classes
spl_autoload_register(function ($class) {
    $prefix = 'BoldtWebservice\\Component\\BwPostman\\Tests\\';
    $baseDir = BWPOSTMAN_PROJECT_ROOT . '/tests/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Ensure SimpleXMLElement is available (PHP core class, but let's verify)
if (!class_exists('SimpleXMLElement')) {
    fwrite(STDERR, "SimpleXMLElement class not available. Please check PHP XML extension.\n");
    exit(1);
}
