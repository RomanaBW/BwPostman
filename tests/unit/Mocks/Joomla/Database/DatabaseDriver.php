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
     * Settable server type for tests (the real driver reports 'mysql' or 'mariadb')
     *
     * @var   string
     */
    public static $serverType = 'mysql';

    /**
     * Get the database server type
     *
     * @return  string  The server type ('mysql', 'mariadb', ...)
     */
    public function getServerType()
    {
        return self::$serverType;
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
     * Get the first column of the first row of a result set
     *
     * @return  mixed  The first column of the first row, or null
     */
    public function loadResult()
    {
        return null;
    }

    /**
     * Get all rows of a result set as an array of associative arrays
     *
     * @return  array  The result set as an array of associative arrays
     */
    public function loadAssocList()
    {
        return [];
    }

    /**
     * Escape a string for use in a query
     *
     * @param   string  $text  The string to escape
     *
     * @return  string  The escaped string
     */
    public function escape($text)
    {
        return $text;
    }

    /**
     * Drops a table from the database
     *
     * @param   string  $table  The table to drop
     * @param   bool    $ifExists  Not used in the mock
     *
     * @return  bool  True on success
     */
    public function dropTable($table, $ifExists = true)
    {
        return true;
    }

    /**
     * Get the columns of a table
     *
     * @param   string  $table  The table name
     *
     * @return  array  Column objects with Field/Type/Null/Key/Default/Extra
     */
    public function getTableColumns($table, $typeOnly = true)
    {
        return [];
    }

    /**
     * Get the keys of a table
     *
     * @param   string|array  $tables  The table name(s)
     *
     * @return  array  Key objects
     */
    public function getTableKeys($tables)
    {
        return [];
    }

    /**
     * Get the CREATE statement(s) of a table
     *
     * @param   string|array  $tables  The table name(s)
     *
     * @return  array  Map of table name => CREATE statement
     */
    public function getTableCreate($tables)
    {
        return [];
    }

    /**
     * Set the query to be executed (string or DatabaseQuery, like the real driver)
     *
     * @param   string|DatabaseQuery  $query  The query to be executed
     *
     * @return  DatabaseDriver  Returns this object to allow chaining
     */
    public function setQuery($query)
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
     * Delete statement
     *
     * @param   string  $table  The table to delete from
     *
     * @return  DatabaseQuery  Returns this object to allow chaining
     */
    public function delete($table = null)
    {
        return $this;
    }

    /**
     * Update statement
     *
     * @param   string  $table  The table to update
     *
     * @return  DatabaseQuery  Returns this object to allow chaining
     */
    public function update($table = null)
    {
        return $this;
    }

    /**
     * Set statement
     *
     * @param   string  $condition  The set condition
     *
     * @return  DatabaseQuery  Returns this object to allow chaining
     */
    public function set($condition)
    {
        return $this;
    }

    /**
     * Insert statement
     *
     * @param   string  $table  The table to insert into
     *
     * @return  DatabaseQuery  Returns this object to allow chaining
     */
    public function insert($table)
    {
        return $this;
    }

    /**
     * Columns of an insert statement
     *
     * @param   array  $columns  The column names
     *
     * @return  DatabaseQuery  Returns this object to allow chaining
     */
    public function columns($columns)
    {
        return $this;
    }

    /**
     * Values of an insert statement
     *
     * @param   string  $values  The values
     *
     * @return  DatabaseQuery  Returns this object to allow chaining
     */
    public function values($values)
    {
        return $this;
    }

    /**
     * Group statement
     *
     * @param   string  $columns  The columns to group by
     *
     * @return  DatabaseQuery  Returns this object to allow chaining
     */
    public function group($columns)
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
