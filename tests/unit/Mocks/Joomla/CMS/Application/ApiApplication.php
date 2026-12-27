<?php
namespace Joomla\CMS\Application;

/**
 * Mock of the api client application. Like the real
 * Joomla\CMS\Application\ApiApplication its router is the ApiRouter, which has
 * NO build() method, so Route::_() inside the installer scripts raises the
 * fatal "Call to undefined method Joomla\CMS\Router\ApiRouter::build()".
 */
class ApiApplication
{
    /**
     * @var \Joomla\CMS\Session\Session|null
     */
    protected $session = null;

    /**
     * @var array
     */
    protected static $userState = [];

    /**
     * @return  \Joomla\CMS\Session\Session
     */
    public function getSession()
    {
        if ($this->session === null) {
            $this->session = new \Joomla\CMS\Session\Session();
        }
        return $this->session;
    }

    /**
     * @return  \Joomla\CMS\Router\ApiRouter
     */
    public function getRouter()
    {
        return new \Joomla\CMS\Router\ApiRouter();
    }

    /**
     * @return  \Joomla\CMS\Language\Language
     */
    public function getLanguage()
    {
        return new \Joomla\CMS\Language\Language();
    }

    /**
     * @param   string  $message  The message to enqueue
     * @param   string  $type     The message type
     *
     * @return  bool
     */
    public function enqueueMessage($message, $type = 'message')
    {
        return true;
    }

    /**
     * @param   string  $key    The user state key
     * @param   mixed   $value  The value to store
     *
     * @return  mixed
     */
    public function setUserState($key, $value)
    {
        self::$userState[$key] = $value;
        return $value;
    }

    /**
     * @param   string  $key      The user state key
     * @param   mixed   $default  The default value
     *
     * @return  mixed
     */
    public function getUserState($key, $default = null)
    {
        return self::$userState[$key] ?? $default;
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
