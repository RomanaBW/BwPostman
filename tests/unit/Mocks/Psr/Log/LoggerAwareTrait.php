<?php
namespace Psr\Log;

trait LoggerAwareTrait
{
    protected $logger;
    
    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }
}
