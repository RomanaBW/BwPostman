<?php
namespace Joomla\CMS\Router;

class Route
{
    public function __construct()
    {
        // Empty constructor for testing
    }

    /**
     * Mirrors the routing-relevant part of the real Joomla\CMS\Router\Route::_():
     * the router of the active application builds the URL. In the api and cli
     * clients that router has no build() method, so this call raises the fatal
     * "Call to undefined method Joomla\CMS\Router\ApiRouter::build()" there.
     *
     * @param   string   $url    The URL to build
     * @param   bool     $xhtml  Replace ampersands by &amp; (kept for signature compatibility)
     * @param   int|null $ssl    SSL option (kept for signature compatibility)
     *
     * @return  string
     */
    public static function _($url, $xhtml = true, $ssl = null)
    {
        $router = \Joomla\CMS\Factory::getApplication()->getRouter();

        return $router->build($url);
    }
}
