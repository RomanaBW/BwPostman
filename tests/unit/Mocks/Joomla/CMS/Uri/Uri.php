<?php
namespace Joomla\CMS\Uri;

class Uri
{
    public static function base($pathonly = false)
    {
        return '/';
    }

    public static function root($pathonly = false, $path = null)
    {
        return '/';
    }

    public static function current()
    {
        return '/';
    }

    public static function getInstance($uri = null)
    {
        return new static();
    }

    public function toString($uri = null)
    {
        return '/';
    }

    public function getPath()
    {
        return '/';
    }
}
