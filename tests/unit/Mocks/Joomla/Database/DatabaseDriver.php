<?php
namespace Joomla\Database;

/**
 * Concrete DatabaseDriver for testing purposes
 */
class DatabaseDriver
{
    public function __construct()
    {
        // Empty constructor for testing
    }

    /**
     * Get a database query object
     *
     * @param   boolean  $new  False to use a new query object, true to use an existing one
     *
     * @return  \Joomla\Database\DatabaseQuery  A query object
     */
    public function getQuery($new = false)
    {
        return new DatabaseQuery($this);
    }

    /**
     * Get the name of the database driver
     *
     * @return  string  The name of the database driver
     */
    public function getName()
    {
        return 'mysql';
    }

    /**
     * Get the connection's database prefix
     *
     * @return  string  The prefix of the database
     */
    public function getPrefix()
    {
        return 'jos_';
    }

    /**
     * Get the first row of a result set as an associative array
     *
     * @param   string  $query  The query
     * @param   int     $limit  The limit
     *
     * @return  array|null  The first row as an associative array, or null if no result
     */
    public function loadAssoc()
    {
        return null;
    }

    /**
     * Get the first column of a result set as an array
     *
     * @param   string  $query  The query
     *
     * @return  array  The first column as an array
     */
    public function loadColumn()
    {
        return [];
    }

    /**
     * Get all rows of a result set as an array of associative arrays
     *
     * @param   string  $query  The query
     *
     * @return  array  The result set as an array of associative arrays
     */
    public function loadObjectList()
    {
        return [];
    }

    /**
     * Set the query to be executed
     *
     * @param   DatabaseQuery  $query  The query to be executed
     *
     * @return  DatabaseDriver  Returns this object to allow chaining
     */
    public function setQuery(DatabaseQuery $query)
    {
        return $this;
    }

    /**
     * Execute the query
     *
     * @return  DatabaseDriver  Returns this object to allow chaining
     */
    public function execute()
    {
        return $this;
    }

    /**
     * Get the number of affected rows by the last executed query
     *
     * @return  int  The number of affected rows
     */
    public function getAffectedRows()
    {
        return 0;
    }

    /**
     * Get the last insert id
     *
     * @return  int  The last insert id
     */
    public function insertid()
    {
        return 0;
    }

    /**
     * Quote a string for use in a query
     *
     * @param   string  $text  The string to be quoted
     * @param   boolean  $escape  True to escape the string
     *
     * @return  string  The quoted string
     */
    public function quote($text, $escape = true)
    {
        return $text;
    }

    /**
     * Quote a name for use in a query
     *
     * @param   string  $name  The name to be quoted
     *
     * @return  string  The quoted name
     */
    public function quoteName($name)
    {
        return $name;
    }

    /**
     * Replace the prefix of a table name with the configured prefix
     *
     * @param   string  $name  The table name
     * @param   string  $prefix  The prefix to replace
     *
     * @return  string  The table name with the prefix replaced
     */
    public function replacePrefix($name, $prefix = '#__')
    {
        return $name;
    }
}

/**
 * Database query class for testing
 */
class DatabaseQuery
{
    /** @var DatabaseDriver */
    private $db;

    /**
     * Constructor
     *
     * @param   DatabaseDriver  $db  The database driver
     */
    public function __construct(DatabaseDriver $db)
    {
        $this->db = $db;
    }

    /**
     * Select statement
     *
     * @param   string|array  $columns  The columns to select
     *
     * @return  DatabaseQuery  Returns this object to allow chaining
     */
    public function select($columns = '*')
    {
        return $this;
    }

    /**
     * From statement
     *
     * @param   string  $table  The table to select from
     *
     * @return  DatabaseQuery  Returns this object to allow chaining
     */
    public function from($table)
    {
        return $this;
    }

    /**
     * Where statement
     *
     * @param   string  $condition  The where condition
     *
     * @return  DatabaseQuery  Returns this object to allow chaining
     */
    public function where($condition)
    {
        return $this;
    }

    /**
     * Order by statement
     *
     * @param   string  $columns  The columns to order by
     *
     * @return  DatabaseQuery  Returns this object to allow chaining
     */
    public function order($columns)
    {
        return $this;
    }

    /**
     * Clear the query
     *
     * @return  DatabaseQuery  Returns this object to allow chaining
     */
    public function clear()
    {
        return $this;
    }

    /**
     * Dump the query
     *
     * @return  string  The query string
     */
    public function dump()
    {
        return '';
    }

    /**
     * Cast the query to string
     *
     * @return  string  The query string
     */
    public function __toString()
    {
        return '';
    }
}
