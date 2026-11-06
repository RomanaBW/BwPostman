<?php
namespace BoldtWebservice\Component\BwPostman\Interfaces;

interface BwFileServiceInterface
{
    public function exists(string $path): bool;
    public function write($handle, string $data);
    public function truncate($handle, int $size): bool;
    public function getTempPath(): string;
}
