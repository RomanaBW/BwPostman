<?php
namespace BoldtWebservice\Component\BwPostman\Interfaces;

interface BwLoggerInterface
{
    public function logDebug(string $message, ?string $category = null): void;
    public function logError(string $message, ?string $category = null): void;
    public function logInfo(string $message, ?string $category = null): void;
    public function logWarning(string $message, ?string $category = null): void;
    public function logDevelopment(string $message, ?string $category = null): void;
    public function getLogCategory(): string;
}
