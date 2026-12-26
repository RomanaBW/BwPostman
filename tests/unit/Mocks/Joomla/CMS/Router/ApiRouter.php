<?php
namespace Joomla\CMS\Router;

/**
 * Mock of the api router. Like the real Joomla\CMS\Router\ApiRouter it has NO
 * build() method (the api router only parses requests), so calling build() on
 * it raises the fatal error pinned by the installer script tests.
 */
class ApiRouter
{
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
