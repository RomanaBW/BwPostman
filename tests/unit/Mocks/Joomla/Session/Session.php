<?php
namespace Joomla\Session;

class Session
{
    protected $data = [];

    public function __construct()
    {
        // Empty constructor for testing
    }

    public function set($key, $value)
    {
        $this->data[$key] = $value;
        return $value;
    }

    public function get($key, $default = null)
    {
        return $this->data[$key] ?? $default;
    }

    public function clear($key)
    {
        unset($this->data[$key]);
        return true;
    }

}
