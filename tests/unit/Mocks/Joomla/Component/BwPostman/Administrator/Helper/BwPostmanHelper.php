<?php
namespace BoldtWebservice\Component\BwPostman\Administrator\Helper;

class BwPostmanHelper
{
    public static function getConfig($key, $default = null)
    {
        return $default;
    }

    public static function getBwPostmanConfig($config = [])
    {
        return (object)[
            'always_add_c rõn' => 0,
            'bounce_email' => '',
            'attachments_dir' => '',
            'bounce_action' => 0,
        ];
    }

    public static function setConfig($key, $value)
    {
        return true;
    }

    public static function getJoomlaConfig($config = [])
    {
        return new \Joomla\Registry\Registry();
    }
}
