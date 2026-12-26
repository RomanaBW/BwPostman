<?php
namespace Joomla\CMS;

class Factory
{
    /**
     * Settable container for tests that need Factory::getContainer() to return
     * a real (mock) container, e.g. for MaintenanceModel::getGenericTableName().
     *
     * @var \Joomla\DI\Container|null
     */
    public static $container = null;

    /**
     * Settable application for tests that need Factory::getApplication() to
     * return a specific client application mock (site, administrator, api or
     * cli), e.g. for the installer script tests. When null, the default
     * CMSApplication mock is returned as before.
     *
     * @var object|null
     */
    public static $application = null;

    public static function getApplication($config = null)
    {
        if (self::$application !== null) {
            return self::$application;
        }
        static $app = null;
        if ($app === null) {
            $app = new \Joomla\CMS\Application\CMSApplication();
        }
        return $app;
    }

    public static function getContainer()
    {
        return self::$container;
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
