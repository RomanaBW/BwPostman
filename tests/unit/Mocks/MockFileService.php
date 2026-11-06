<?php
namespace BoldtWebservice\Component\BwPostman\Administrator\Service;

class MockFileService implements BwFilesystemInterface
{
    public function exists(string $path): bool
    {
        return false;
    }

    public function write(string $path, string $content): bool
    {
        return true;
    }

    public function delete(string $path): bool
    {
        return true;
    }

    public function fileGetContents($filename): string
    {
        return '';
    }

    public function filePutContents($filename, $data): bool
    {
        return true;
    }

    public function isFile($filename): bool
    {
        return false;
    }

    public function isDir($path): bool
    {
        return false;
    }

    public function folderExists($path): bool
    {
        return false;
    }

    public function copy($src, $dest): bool
    {
        return true;
    }

    public function getFileExtension($filename): string
    {
        return '';
    }
}
