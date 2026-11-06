<?php
/**
 * BwPostman Newsletter Component
 *
 * Mock file service for unit tests.
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENCE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks;

use BoldtWebservice\Component\BwPostman\Interfaces\BwFileServiceInterface;

/**
 * Mock implementation of BwFileServiceInterface for unit testing.
 *
 * @package BwPostman-Tests
 * @since 4.4.0
 */
class MockFileService implements BwFileServiceInterface
{
    public $files = [];
    public $handles = [];
    public $lastOpenedFile = null;
    public $tempPath = '/tmp';

    public function exists(string $path): bool
    {
        return isset($this->files[$path]);
    }

    public function open(string $path, string $mode)
    {
        $this->lastOpenedFile = $path;
        $handle = uniqid();
        $this->handles[$handle] = $path;
        return $handle;
    }

    public function close($handle): bool
    {
        unset($this->handles[$handle]);
        return true;
    }

    public function write($handle, string $data): int|false
    {
        return strlen($data);
    }

    public function truncate($handle, int $size): bool
    {
        return true;
    }

    public function getTempPath(): string
    {
        return $this->tempPath;
    }
}
