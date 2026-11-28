<?php
namespace Joomla\DI;

/**
 * Minimal mock of Joomla\DI\Container for unit tests (no live Joomla needed).
 */
class Container
{
    private array $services = [];

    public function set(string $key, $value): void
    {
        $this->services[$key] = $value;
    }

    public function has(string $key): bool
    {
        return isset($this->services[$key]);
    }

    public function get(string $key)
    {
        if (!$this->has($key)) {
            throw new \RuntimeException("Resource '$key' has not been registered with the container.");
        }

        return $this->services[$key];
    }
}
