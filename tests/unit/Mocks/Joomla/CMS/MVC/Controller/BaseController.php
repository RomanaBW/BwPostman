<?php
namespace Joomla\CMS\MVC\Controller;

use Joomla\CMS\Factory;

/**
 * Minimal mock of Joomla\CMS\MVC\Controller\BaseController for unit tests.
 *
 * The display() method mirrors the real controller flow in simplified form:
 * resolve the view name and format from the request input, create the view
 * through the MVC factory, attach the model and let the view render itself.
 */
class BaseController
{
    /**
     * @var object|null
     */
    protected $app;

    /**
     * @var object|null
     */
    protected $input;

    /**
     * @var object|null
     */
    protected $factory;

    /**
     * Recorded redirect URL set via setRedirect(), null if never called
     *
     * @var string|null
     */
    protected $redirect = null;

    /**
     * @param array       $config  An optional associative array of configuration settings
     * @param object|null $factory The MVC factory of the component
     */
    public function __construct($config = [], $factory = null)
    {
        $this->app     = Factory::getApplication();
        $this->input   = $this->app->input ?? null;
        $this->factory = $factory;
    }

    /**
     * Proxy for the MVC factory createModel()
     *
     * @param   string  $name    The name of the model
     * @param   string  $prefix  The prefix for the PHP class name
     * @param   array   $config  An optional associative array of configuration settings
     *
     * @return  object|null
     */
    public function getModel($name = '', $prefix = '', $config = [])
    {
        return $this->factory ? $this->factory->createModel($name, $prefix, $config) : null;
    }

    /**
     * Proxy for the MVC factory createView()
     *
     * @param   string  $name    The name of the view
     * @param   string  $type    The format of the view (html, raw, ...)
     * @param   string  $prefix  The prefix for the PHP class name
     * @param   array   $config  An optional associative array of configuration settings
     *
     * @return  object|null
     */
    public function getView($name, $type = 'html', $prefix = '', $config = [])
    {
        return $this->factory ? $this->factory->createView($name, $type, $prefix, $config) : null;
    }

    /**
     * Record a redirect instead of sending it (headless unit test)
     *
     * @param   string  $url      The URL to redirect to
     * @param   mixed   $message  An optional message
     * @param   string  $type     An optional message type
     *
     * @return  object  This object to support chaining
     */
    public function setRedirect($url, $message = null, $type = null)
    {
        $this->redirect = $url;

        return $this;
    }

    /**
     * @return  string|null  The recorded redirect URL, null if none
     */
    public function getRedirect()
    {
        return $this->redirect;
    }

    /**
     * Simplified port of the real BaseController::display(): create the view
     * requested via input (view + format + layout), attach the model and let
     * the view render. Returns $this to support chaining like the real one.
     *
     * @param   boolean  $cachable   If true, the view output will be cached
     * @param   array    $urlparams  Safe URL parameters
     *
     * @return  object  This object to support chaining
     */
    public function display($cachable = false, $urlparams = false)
    {
        $viewName = (string) $this->input->get('view', '');
        $format   = (string) $this->input->get('format', 'html');
        $layout   = (string) $this->input->get('layout', '');

        $view = $this->getView($viewName, $format);

        if ($view)
        {
            $model = $this->getModel($viewName);

            if ($model)
            {
                $view->setModel($model, true);
            }

            if ($layout !== '' && method_exists($view, 'setLayout'))
            {
                $view->setLayout($layout);
            }

            $view->display();
        }

        return $this;
    }
}
