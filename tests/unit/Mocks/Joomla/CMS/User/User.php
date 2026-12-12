<?php
namespace Joomla\CMS\User;

class User
{
    public $id = 0;

    public $guest = true;

    public $name = '';

    public $email = '';

    public function __construct()
    {
        // Empty constructor for testing
    }

}
