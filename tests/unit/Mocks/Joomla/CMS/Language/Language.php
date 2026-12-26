<?php
namespace Joomla\CMS\Language;

/**
 * Mock of Joomla\CMS\Language\Language for the installer script tests:
 * load() only records the requested extensions, getTag() reports en-GB.
 */
class Language
{
    /**
     * @var array
     */
    public $loaded = [];

    /**
     * @param   string      $extension  The extension to load
     * @param   string|null $basePath   The base path (ignored in the mock)
     * @param   string|null $lang       The language tag (ignored in the mock)
     * @param   bool        $reload     Whether to reload (ignored in the mock)
     *
     * @return  bool
     */
    public function load($extension, $basePath = null, $lang = null, $reload = false)
    {
        $this->loaded[] = $extension;
        return true;
    }

    /**
     * @return  string
     */
    public function getTag()
    {
        return 'en-GB';
    }
}
