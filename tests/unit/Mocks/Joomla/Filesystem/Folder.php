<?php
namespace Joomla\Filesystem;

class Folder
{
    public static function exists($path)
    {
        return is_dir($path);
    }

    public static function files($path, $filter = '.', $recurse = false, $full = false, $exclude = [], $naturalSort = false)
    {
        if (!self::exists($path)) {
            return [];
        }
        
        $files = [];
        $items = scandir($path);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $files[] = $full ? $path . '/' . $item : $item;
        }
        return $files;
    }

    public static function folders($path, $filter = '.', $recurse = false, $full = false, $exclude = [], $naturalSort = false)
    {
        return [];
    }

    public static function create($path, $mode = 0755)
    {
        if (!is_dir($path)) {
            return mkdir($path, $mode, true);
        }
        return true;
    }

    public static function delete($path)
    {
        return true;
    }
}
