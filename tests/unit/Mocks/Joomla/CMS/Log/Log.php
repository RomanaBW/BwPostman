<?php
namespace Joomla\CMS\Log;

class Log
{
    public function __construct()
    {
        // Empty constructor for testing
    }

    public static function add($message, $priority = null, $category = null): void
    {
        // Mock implementation - do nothing in tests
    }

    const DEBUG = 8;
    const INFO = 4;
    const WARNING = 2;
    const ERROR = 1;
    const CRITICAL = 1;

}

