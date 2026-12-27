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
        if ($this->session === null) {
            $this->session = new \Joomla\CMS\Session\Session();
        }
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

    /**
     * Web clients (site, administrator) route through the site router, which
     * has a build() method.
     *
     * @return  \Joomla\CMS\Router\SiteRouter
     */
    public function getRouter()
    {
        return new \Joomla\CMS\Router\SiteRouter();
    }

    /**
     * @return  \Joomla\CMS\Language\Language
     */
    public function getLanguage()
    {
        return new \Joomla\CMS\Language\Language();
    }

    public function getConfig()
    {
        $config = new \Joomla\Registry\Registry();
        $config->set('tmp_path', sys_get_temp_dir());
        return $config;
    }

    /**
     * @var object|null  Component object returned by bootComponent() in tests
     */
    public $bootedComponent = null;

    /**
     * Seam for tests: returns the component object set via $bootedComponent.
     *
     * @param   string  $component  The component name
     *
     * @return  object|null
     */
    public function bootComponent($component)
    {
        return $this->bootedComponent;
    }
}
