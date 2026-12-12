<?php
namespace Joomla\CMS\Application;

class CMSApplication implements CMSApplicationInterface
{
    protected static $userState = [];

    protected $identity = null;

    protected $session = null;

    public function setIdentity($identity)
    {
        $this->identity = $identity;
        return $this;
    }

    public function getIdentity()
    {
        return $this->identity;
    }

    public function setSession($session)
    {
        $this->session = $session;
        return $this;
    }

    public function getSession()
    {
        return $this->session;
    }

    public function setUserState($key, $value)
    {
        self::$userState[$key] = $value;
        return $value;
    }

    public function getUserState($key, $default = null)
    {
        return self::$userState[$key] ?? $default;
    }

    public function enqueueMessage($message, $type = 'message')
    {
        return true;
    }

    public function getConfig()
    {
        $config = new \Joomla\Registry\Registry();
        $config->set('tmp_path', sys_get_temp_dir());
        return $config;
    }
}
