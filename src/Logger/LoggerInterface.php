<?php

namespace GLOBUSstudio\PHPuncss\Logger;

/**
 * Logger interface for CSS optimization process
 */
interface LoggerInterface
{
    /**
     * Log informational message
     *
     * @param string $message Message to log
     * @return void
     */
    public function info(string $message): void;

    /**
     * Log warning message
     *
     * @param string $message Message to log
     * @return void
     */
    public function warning(string $message): void;

    /**
     * Log error message
     *
     * @param string $message Message to log
     * @return void
     */
    public function error(string $message): void;

    /**
     * Log debug message
     *
     * @param string $message Message to log
     * @return void
     */
    public function debug(string $message): void;

    /**
     * Retrieve all logged messages
     *
     * @return array<int, array{level: string, message: string, time: string, timestamp: float}>
     */
    public function getLogs(): array;
}
