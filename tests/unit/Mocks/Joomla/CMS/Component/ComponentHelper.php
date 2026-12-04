<?php
namespace Joomla\CMS\Component;

class ComponentHelper
{
    /**
     * Test override for getParams(): when set, getParams() returns this registry
     * (used to simulate a configured component parameter, e.g. "loglevel").
     *
     * @var \Joomla\Registry\Registry|null
     */
    public static $paramsOverride = null;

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
        if (self::$paramsOverride !== null) {
            return self::$paramsOverride;
        }

        return new \Joomla\Registry\Registry();
    }
}
