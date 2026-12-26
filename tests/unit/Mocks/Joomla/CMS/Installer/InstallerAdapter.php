<?php
namespace Joomla\CMS\Installer;

/**
 * Mock of Joomla\CMS\Installer\InstallerAdapter as passed to the package
 * installer script methods install($installer) / update($installer).
 */
class InstallerAdapter
{
    /**
     * @var Installer|null
     */
    private $parent;

    /**
     * @param   Installer|null  $parent  The parent installer object
     */
    public function __construct($parent = null)
    {
        $this->parent = $parent;
    }

    /**
     * @return  Installer|null
     */
    public function getParent()
    {
        return $this->parent;
    }
}
