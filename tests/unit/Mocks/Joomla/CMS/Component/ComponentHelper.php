<?php
namespace Joomla\CMS\Component;

class ComponentHelper
{
    public static function getComponent($name, $strict = false)
    {
        return (object)[
            'name' => $name,
            'enabled' => true,
            'params' => new \Joomla\Registry\Registry()
        ];
    }

    public static function isEnabled($component, $strict = false)
    {
        return true;
    }

    public static function getParams($name)
    {
        return new \Joomla\Registry\Registry();
    }
}
