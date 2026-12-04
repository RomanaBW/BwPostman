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

        // Record a scalar priority as passed (mirrors the real LogEntry, which keeps
        // the priority it was constructed with) so tests can assert its type/value.
        if (\is_scalar($priorities)) {
            $this->priority = $priorities;
        }

        $this->category = $categories[0] ?? '';
        $this->date = $date;
    }
}
