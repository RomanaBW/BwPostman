<?php
namespace Joomla\CMS\Installer;

/**
 * Mock of Joomla\CMS\Installer\Installer: the parent object of an installer
 * adapter. Provides getManifest() and set()/get() for the keys the package
 * installer script touches.
 */
class Installer
{
    /**
     * @var \SimpleXMLElement|null
     */
    private $manifest;

    /**
     * @var array
     */
    private $properties = [];

    /**
     * @param   \SimpleXMLElement|null  $manifest  The manifest to expose via getManifest()
     */
    public function __construct($manifest = null)
    {
        $this->manifest = $manifest;
    }

    /**
     * @return  \SimpleXMLElement|null
     */
    public function getManifest()
    {
        return $this->manifest;
    }

    /**
     * @param   string  $key    The property key
     * @param   mixed   $value  The value to set
     *
     * @return  mixed
     */
    public function set($key, $value)
    {
        $this->properties[$key] = $value;
        return $value;
    }

    /**
     * @param   string  $key      The property key
     * @param   mixed   $default  The default value
     *
     * @return  mixed
     */
    public function get($key, $default = null)
    {
        return $this->properties[$key] ?? $default;
    }
}
