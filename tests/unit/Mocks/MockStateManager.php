<?php
/**
 * BwPostman Newsletter Component
 *
 * Mock state manager for unit tests.
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENCE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks;

use BoldtWebservice\Component\BwPostman\Interfaces\BwStateManagerInterface;

/**
 * Mock implementation of BwStateManagerInterface for unit testing.
 *
 * @package BwPostman-Tests
 * @since 4.4.0
 */
class MockStateManager implements BwStateManagerInterface
{
    public $states = [];

    public function setUserState(string $key, mixed $value): void
    {
        $this->states[$key] = $value;
    }

    public function getUserState(string $key, mixed $default = null): mixed
    {
        return $this->states[$key] ?? $default;
    }
}
