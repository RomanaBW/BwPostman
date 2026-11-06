<?php
namespace Joomla\Registry;

class Registry
{
    private $data = [];
    
    public function __construct($data = null) 
    {
        if (is_array($data)) {
            $this->data = $data;
        }
    }
    
    public function get($name, $default = null)
    {
        return $this->data[$name] ?? $default;
    }
    
    public function set($name, $value)
    {
        $this->data[$name] = $value;
        return $value;
    }
    
    public function toArray()
    {
        return $this->data;
    }
}
