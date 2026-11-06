<?php
/**
 * BwPostman Newsletter Component
 *
 * Mock database for unit tests.
 *
 * @version %%version_number%%
 * @package BwPostman-Tests
 * @author Romana Boldt
 * @copyright (C) %%copyright_year%% Boldt Webservice <forum@boldt-webservice.de>
 * @support https://www.boldt-webservice.de/en/forum-en/forum/bwpostman.html
 * @license GNU/GPL, see LICENCE.txt
 */

namespace BoldtWebservice\Component\BwPostman\Tests\Unit\Mocks;

use BoldtWebservice\Component\BwPostman\Interfaces\BwDatabaseInterface;

/**
 * Mock implementation of BwDatabaseInterface for unit testing.
 *
 * @package BwPostman-Tests
 * @since 4.4.0
 */
class MockDatabase implements BwDatabaseInterface
{
    public $prefix = 'jos_';

    public function getPrefix(): string
    {
        return $this->prefix;
    }
}
