<?php
namespace Joomla\CMS;

class Factory
{
    public static function getApplication($config = null)
    {
        static $app = null;
        if ($app === null) {
            $app = new \Joomla\CMS\Application\CMSApplication();
        }
        return $app;
    }

    public static function getContainer()
    {
        return null;
    }

    public static function getDatabase($options = [])
    {
        return null;
    }

    public static function getDbo($options = [])
    {
        return null;
    }

    public static function getConfig()
    {
        return null;
    }

    public static function getUser($id = null)
    {
        return null;
    }

    public static function getDocument()
    {
        return null;
    }

    public static function getLanguage()
    {
        return null;
    }

    public static function getSession()
    {
        return null;
    }

    public static function getMailer()
    {
        return null;
    }

    public static function getDate($time = 'now', $tz = null)
    {
        return new \DateTime($time, $tz ? new \DateTimeZone($tz) : null);
    }

    public static function getUri()
    {
        return null;
    }
}
