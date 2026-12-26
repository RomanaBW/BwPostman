<?php
namespace Joomla\CMS\HTML;

/**
 * Mock of Joomla\CMS\HTML\HTMLHelper: the _() dispatcher returns an empty
 * string for every helper key (e.g. 'image') used by the finish screen.
 */
class HTMLHelper
{
    /**
     * @param   string  $key   The helper key
     * @param   mixed   ...$args  Helper arguments
     *
     * @return  string
     */
    public static function _($key, ...$args)
    {
        return '';
    }
}
