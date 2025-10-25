<?php

namespace GLOBUSstudio\PHPuncss\Logger;

/**
 * Simple in-memory logger implementation
 */
class SimpleLogger implements LoggerInterface
{
    /**
     * @var array<int, array{level: string, message: string, time: string, timestamp: float}>
     */
    private array $logs = [];

    /**
     * @var bool
     */
    private bool $enabled = true;

    /**
     * @param bool $enabled Initial logging state
     */
    public function __construct(bool $enabled = true)
    {
        $this->enabled = $enabled;
    }

    /**
     * @inheritDoc
     */
    public function info(string $message): void
    {
        $this->log('INFO', $message);
    }

    /**
     * @inheritDoc
     */
    public function warning(string $message): void
    {
        $this->log('WARNING', $message);
    }

    /**
     * @inheritDoc
     */
    public function error(string $message): void
    {
        $this->log('ERROR', $message);
    }

    /**
     * @inheritDoc
     */
    public function debug(string $message): void
    {
        $this->log('DEBUG', $message);
    }

    /**
     * @inheritDoc
     */
    public function getLogs(): array
    {
        return $this->logs;
    }

    /**
     * Enable logging
     *
     * @return void
     */
    public function enable(): void
    {
        $this->enabled = true;
    }

    /**
     * Disable logging
     *
     * @return void
     */
    public function disable(): void
    {
        $this->enabled = false;
    }

    /**
     * Internal log method
     *
     * @param string $level Log level
     * @param string $message Log message
     * @return void
     */
    private function log(string $level, string $message): void
    {
        if (!$this->enabled) {
            return;
        }

        $this->logs[] = [
            'level' => $level,
            'message' => $message,
            'time' => date('Y-m-d H:i:s'),
            'timestamp' => microtime(true),
        ];
    }
}
