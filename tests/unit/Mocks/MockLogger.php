<?php
/**
 * BwPostman Newsletter Component
 *
 * Mock logger for unit tests.
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENCE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks;

use BoldtWebservice\Component\BwPostman\Administrator\Service\BwLoggerInterface;

/**
 * Mock implementation of BwLoggerInterface for unit testing.
 *
 * @package BwPostman-Tests
 * @since 4.4.0
 */
class MockLogger implements BwLoggerInterface
{
    public $lastEntry = null;
    public $entries = [];
    public $callCount = 0;

    public function debug(\Stringable|string $message, array $context = []): void
    {
        $this->lastEntry = $message;
        $this->entries[] = ['type' => 'debug', 'message' => (string)$message, 'context' => $context];
        $this->callCount++;
    }

    public function error(\Stringable|string $message, array $context = []): void
    {
        $this->lastEntry = $message;
        $this->entries[] = ['type' => 'error', 'message' => (string)$message, 'context' => $context];
        $this->callCount++;
    }

    public function info(\Stringable|string $message, array $context = []): void
    {
        $this->lastEntry = $message;
        $this->entries[] = ['type' => 'info', 'message' => (string)$message, 'context' => $context];
        $this->callCount++;
    }

    public function logDevelopment(string $message, ?string $category = null): void
    {
        $this->lastEntry = $message;
        $this->entries[] = ['type' => 'development', 'message' => $message, 'category' => $category];
        $this->callCount++;
    }

    public function getLogCategory(): string
    {
        return 'test';
    }

    public function emergency(\Stringable|string $message, array $context = []): void
    {
        $this->lastEntry = $message;
        $this->entries[] = ['type' => 'emergency', 'message' => (string)$message, 'context' => $context];
        $this->callCount++;
    }

    public function alert(\Stringable|string $message, array $context = []): void
    {
        $this->lastEntry = $message;
        $this->entries[] = ['type' => 'alert', 'message' => (string)$message, 'context' => $context];
        $this->callCount++;
    }

    public function critical(\Stringable|string $message, array $context = []): void
    {
        $this->lastEntry = $message;
        $this->entries[] = ['type' => 'critical', 'message' => (string)$message, 'context' => $context];
        $this->callCount++;
    }

    public function warning(\Stringable|string $message, array $context = []): void
    {
        $this->lastEntry = $message;
        $this->entries[] = ['type' => 'warning', 'message' => (string)$message, 'context' => $context];
        $this->callCount++;
    }

    public function notice(\Stringable|string $message, array $context = []): void
    {
        $this->lastEntry = $message;
        $this->entries[] = ['type' => 'notice', 'message' => (string)$message, 'context' => $context];
        $this->callCount++;
    }

    public function log($level, \Stringable|string $message, array $context = []): void
    {
        $this->lastEntry = $message;
        $this->entries[] = ['type' => 'log', 'level' => $level, 'message' => (string)$message, 'context' => $context];
        $this->callCount++;
    }
}
