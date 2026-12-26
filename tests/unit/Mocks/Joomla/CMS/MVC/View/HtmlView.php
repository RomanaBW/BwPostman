<?php
namespace Joomla\CMS\MVC\View;

/**
 * Minimal mock of Joomla\CMS\MVC\View\HtmlView (AbstractView) for unit tests.
 *
 * get() mirrors the real AbstractView::get(): a call like $this->get('Content')
 * is delegated to the default model's getContent() method. display() does NOT
 * include a real template file (the real templates need the web asset manager
 * and more); it simulates the template rendering by echoing the newsletter
 * body the view carries, so tests can assert on the rendered output.
 */
class HtmlView
{
    /**
     * Registered models
     *
     * @var array
     */
    protected $_models = [];

    /**
     * The default model
     *
     * @var object|null
     */
    protected $_defaultModel = null;

    /**
     * The layout set via setLayout()
     *
     * @var string
     */
    protected $_layout = 'default';

    /**
     * Register a model on the view
     *
     * @param   object   $model    The model to register
     * @param   boolean  $default  True to set it as the default model
     *
     * @return  object  This object to support chaining
     */
    public function setModel($model, $default = false)
    {
        $this->_models[] = $model;

        if ($default || $this->_defaultModel === null)
        {
            $this->_defaultModel = $model;
        }

        return $this;
    }

    /**
     * Get data from the default model (method get<Property>()) or a view
     * property, mirroring the real AbstractView::get()
     *
     * @param   string  $property  The name of the model method suffix or view property
     * @param   mixed   $default   The default value if nothing is found
     *
     * @return  mixed
     */
    public function get($property, $default = null)
    {
        if ($this->_defaultModel !== null)
        {
            $method = 'get' . ucfirst($property);

            if (method_exists($this->_defaultModel, $method))
            {
                return $this->_defaultModel->$method();
            }
        }

        if (property_exists($this, $property))
        {
            return $this->$property;
        }

        return $default;
    }

    /**
     * Set the layout
     *
     * @param   string  $layout  The layout name
     *
     * @return  object  This object to support chaining
     */
    public function setLayout($layout)
    {
        $this->_layout = $layout;

        return $this;
    }

    /**
     * @return  string  The current layout
     */
    public function getLayout()
    {
        return $this->_layout;
    }

    /**
     * Simulated template rendering for unit tests. The real raw template
     * (tmpl/newsletter/nl_preview.php) does "echo $this->newsletter;" and the
     * real single view template renders the newsletter into the page; both are
     * simulated here by echoing the newsletter body carried by the view, so a
     * test can assert whether the body reached the output or not.
     *
     * @param   string|null  $tpl  The template name override (ignored here)
     *
     * @return  object  This object to support chaining
     */
    public function display($tpl = null)
    {
        if (property_exists($this, 'newsletter') && isset($this->newsletter))
        {
            $newsletter = $this->newsletter;

            echo is_object($newsletter)
                ? (string) ($newsletter->html_version ?? '')
                : (string) $newsletter;
        }

        return $this;
    }
}
