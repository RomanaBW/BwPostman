<?php
namespace Joomla\CMS\Language;

class Text
{
    public static function _($string, $prefix = '', $default = '', $jsSafe = false, $interpretBackSlashes = true, $script = false)
    {
        return $string;
    }

    public static function sprintf($string, ...$args)
    {
        return vsprintf($string, $args);
    }

    public static function plural($extension, $string, $n, ...$args)
    {
        return vsprintf($string, $args);
    }

    public static function script($string, $prefix = '', $default = '', $jsSafe = false, $interpretBackSlashes = true)
    {
        return $string;
    }

    public static function alt($string, $prefix = '', $default = '', $jsSafe = false, $interpretBackSlashes = true, $script = false)
    {
        return $string;
    }

    public static function hasKey($string)
    {
        return false;
    }
}
