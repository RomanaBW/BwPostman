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

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function addEntry($entry)
    {
        return true;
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
