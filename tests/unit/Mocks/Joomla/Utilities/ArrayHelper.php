<?php
namespace Joomla\Utilities;

class ArrayHelper
{
    public static function toInteger($array, $inc = 1)
    {
        return 0;
    }

    public static function getValue(&$array, $name, $default = null)
    {
        if (is_array($array) && isset($array[$name])) {
            return $array[$name];
        }
        return $default;
    }

    public static function setValue(&$array, $name, $value = null)
    {
        $array[$name] = $value;
        return $array;
    }

    public static function fromObject($data, $recursive = true, $nullDate = '\0000-00-00 00:00:00')
    {
        if (is_object($data)) {
            return get_object_vars($data);
        }
        return (array) $data;
    }
}
