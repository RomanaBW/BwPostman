<?php
namespace Joomla\CMS\Session;

/**
 * Mock of Joomla\CMS\Session\Session (the class the installer scripts import).
 * Provides the instance set()/get() used on the session returned by the
 * application and the static getFormToken() used by the finish screen.
 */
class Session
{
    /**
     * @var array
     */
    protected $data = [];

    /**
     * @param   string      $key       The key to set
     * @param   mixed       $value     The value
     * @param   string|null $namespace The optional namespace
     *
     * @return  mixed
     */
    public function set($key, $value, $namespace = null)
    {
        $this->data[$key] = $value;
        return $value;
    }

    /**
     * @param   string $key      The key to get
     * @param   mixed  $default  The default value
     *
     * @return  mixed
     */
    public function get($key, $default = null)
    {
        return $this->data[$key] ?? $default;
    }

    /**
     * @param   bool  $forceNew  Force a new token (ignored in the mock)
     *
     * @return  string
     */
    public static function getFormToken($forceNew = false)
    {
        return 'testtoken';
    }
}
