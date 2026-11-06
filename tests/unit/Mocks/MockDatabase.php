<?php
namespace Joomla\CMS\Database;

class MockDatabase
{
    public function getQuery($new = false)
    {
        return null;
    }

    public function setQuery($query)
    {
        return null;
    }

    public function execute()
    {
        return true;
    }

    public function loadResult()
    {
        return null;
    }

    public function loadResultArray($numinarray = 0)
    {
        return [];
    }

    public function quote($text, $escape = true)
    {
        return addslashes($text);
    }

    public function q($text, $escape = true)
    {
        return $this->quote($text, $escape);
    }

    public function getPrefix()
    {
        return 'jos_';
    }
}
