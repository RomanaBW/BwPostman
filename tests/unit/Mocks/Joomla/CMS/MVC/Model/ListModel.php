<?php
namespace Joomla\CMS\MVC\Model;

class ListModel extends BaseDatabaseModel
{
    public function __construct($config = []) {
        parent::__construct($config);
    }
    
    public function getItems() {
        return [];
    }
    
    public function getPagination() {
        return null;
    }
    
    public function getTotal() {
        return 0;
    }
}
