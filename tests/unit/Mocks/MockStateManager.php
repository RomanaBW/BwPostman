<?php
namespace BoldtWebservice\Component\BwPostman\Administrator\Service;

class MockStateManager implements BwUserStateInterface
{
    private $state = [];

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->state[$key] ?? $default;
    }

    public function set(string $key, mixed $value): mixed
    {
        $old = $this->state[$key] ?? null;
        $this->state[$key] = $value;
        return $old;
    }
}
