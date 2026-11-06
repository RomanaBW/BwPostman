<?php
namespace Joomla\CMS\Application;

interface CMSApplicationInterface
{
    public function setUserState($key, $value);
    public function getUserState($key, $default = null);
    public function enqueueMessage($message, $type = 'message');
}
