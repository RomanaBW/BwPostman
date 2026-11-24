<?php
/**
 * Mock of the Psr\Log LogLevel value class for unit tests.
 * Mirrors the real psr/log constants; the unit test vendor set
 * does not include the psr/log package.
 */

namespace Psr\Log;

class LogLevel
{
    const EMERGENCY = 'emergency';
    const ALERT     = 'alert';
    const CRITICAL  = 'critical';
    const ERROR     = 'error';
    const WARNING   = 'warning';
    const NOTICE    = 'notice';
    const INFO      = 'info';
    const DEBUG     = 'debug';
}
