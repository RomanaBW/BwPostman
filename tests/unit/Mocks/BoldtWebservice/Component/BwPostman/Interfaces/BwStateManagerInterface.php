<?php
namespace BoldtWebservice\Component\BwPostman\Interfaces;

interface BwStateManagerInterface
{
    public function setUserState(string $key, mixed $value): void;
    public function getUserState(string $key, mixed $default = null): mixed;
}
