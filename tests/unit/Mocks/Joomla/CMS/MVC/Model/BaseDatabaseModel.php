<?php
namespace Joomla\CMS\MVC\Model;

class BaseDatabaseModel implements ModelInterface
{
    protected mixed $db = null;
    
    public function __construct($config = [])
    {
        $this->db = $this->getDatabase();
    }
    
    public function getDbo()
    {
        return $this->db;
    }
    
    public function getDatabase()
    {
        if ($this->db === null) {
            $this->db = new \Joomla\CMS\Database\MockDatabase();
        }
        return $this->db;
    }
    
    public function setDbo($db)
    {
        $this->db = $db;
        return $this;
    }
    
    public function getState($property = null, $default = null)
    {
        return $default;
    }
    
    public function setState($property, $value = null)
    {
        return $this;
    }
}
