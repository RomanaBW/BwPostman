<?php
namespace Joomla\CMS\Log;

class LogEntry
{
    public $priority = 6; // INFO level
    public $message = '';
    public $category = '';
    public $date = null;
    
    public function __construct($message, $priorities = [], $categories = [], $date = null)
    {
        $this->message = $message;
        $this->category = $categories[0] ?? '';
        $this->date = $date;
    }
}
