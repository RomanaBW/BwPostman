<?php
namespace Joomla\Filesystem;

class File
{
    public static function exists($path): bool
    {
        return file_exists($path);
    }

    public static function read($path): string
    {
        return file_exists($path) ? file_get_contents($path) : '';
    }

    public static function write($path, $content): bool
    {
        return file_put_contents($path, $content) !== false;
    }

    public static function delete($path): bool
    {
        return file_exists($path) ? unlink($path) : true;
    }

    public static function getExt($filename): string
    {
        $parts = explode('.', $filename);
        return end($parts);
    }

    public static function makeSafe($filename): string
    {
        return $filename;
    }

    public static function stripExt($filename): string
    {
        $parts = explode('.', $filename);
        array_pop($parts);
        return implode('.', $parts);
    }

    public static function getName($filename): string
    {
        return basename($filename);
    }
}
