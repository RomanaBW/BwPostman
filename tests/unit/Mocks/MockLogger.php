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

    public function debug(string $message, array $context = []): void
    {
        $this->lastEntry = $message;
        $this->entries[] = ['type' => 'debug', 'message' => $message, 'context' => $context];
        $this->callCount++;
    }

    public function error(string $message, array $context = []): void
    {
        $this->lastEntry = $message;
        $this->entries[] = ['type' => 'error', 'message' => $message, 'context' => $context];
        $this->callCount++;
    }

    public function info(string $message, array $context = []): void
    {
        $this->lastEntry = $message;
        $this->entries[] = ['type' => 'info', 'message' => $message, 'context' => $context];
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
}
