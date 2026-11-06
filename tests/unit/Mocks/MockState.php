<?php
namespace Joomla\CMS\Object;

class MockState
{
    private $data = [];

    public function get($key, $default = null)
    {
        return $this->data[$key] ?? $default;
    }

    public function set($key, $value)
    {
        $this->data[$key] = $value;
        return $value;
    }

    public function toArray()
    {
        return $this->data;
    }
}
