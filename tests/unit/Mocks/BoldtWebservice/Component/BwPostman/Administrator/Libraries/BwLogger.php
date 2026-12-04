<?php
namespace BoldtWebservice\Component\BwPostman\Administrator\Libraries;

use Psr\Log\LoggerInterface;

class BwLogger implements LoggerInterface
{
    const BW_DEBUG = 0;
    const BW_INFO = 1;
    const BW_WARNING = 2;
    const BW_ERROR = 3;
    const BW_DEVELOPMENT = 4;

    private static $instance = null;

    /**
     * Recorded addEntry() calls for test assertions (last entry + all entries).
     *
     * @var mixed
     */
    public static $lastEntry = null;

    /**
     * @var array<int, mixed>
     */
    public static $entries = [];

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function addEntry($entry)
    {
        self::$lastEntry = $entry;
        self::$entries[] = $entry;
        return true;
    }

    public static function resetEntries(): void
    {
        self::$lastEntry = null;
        self::$entries = [];
    }

    public function emergency($message, array $context = []): void
    {
    }

    public function alert($message, array $context = []): void
    {
    }

    public function critical($message, array $context = []): void
    {
    }

    public function error($message, array $context = []): void
    {
    }

    public function warning($message, array $context = []): void
    {
    }

    public function notice($message, array $context = []): void
    {
    }

    public function info($message, array $context = []): void
    {
    }

    public function debug($message, array $context = []): void
    {
    }

    public function log($level, $message, array $context = []): void
    {
    }
}
