<?php
namespace Joomla\CMS\MVC\Factory;

use Psr\Log\LoggerInterface;

/**
 * Minimal mock of Joomla\CMS\MVC\Factory\MVCFactory for unit tests.
 * Mirrors the real constructor signature __construct($namespace, ?LoggerInterface $logger = null).
 */
class MVCFactory
{
    /**
     * Optional callback used by tests to control what createModel() returns.
     *
     * @var callable|null
     */
    public $createModelCallback = null;

    public function __construct($namespace, ?LoggerInterface $logger = null)
    {
    }

    public function createModel($name, $prefix = '', array $config = [])
    {
        if ($this->createModelCallback !== null) {
            return ($this->createModelCallback)($name, $prefix, $config);
        }

        return null;
    }
}
