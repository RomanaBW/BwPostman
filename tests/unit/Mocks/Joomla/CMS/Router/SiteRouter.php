<?php
namespace Joomla\CMS\Router;

/**
 * Mock of the web (site/administrator) router. Unlike the api router it HAS a
 * build() method, so Route::_() works in the site and administrator clients.
 */
class SiteRouter
{
    /**
     * @param   string  $url  The URL to build
     *
     * @return  string
     */
    public function build($url)
    {
        return $url;
    }

    /**
     * @param   array  $url  The URL to parse
     *
     * @return  array
     */
    public function parse(&$url)
    {
        return [];
    }
}
