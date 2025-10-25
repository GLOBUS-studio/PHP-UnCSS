<?php

namespace GLOBUSstudio\PHPuncss\Logger;

use RuntimeException;

/**
 * File-based logger implementation
 */
class FileLogger implements LoggerInterface
{
    /**
     * @var resource|null
     */
    private $fileHandle = null;

    /**
     * @var string
     */
    private string $filePath;

    /**
     * @var bool
     */
    private bool $appendMode;

    /**
     * @param string $filePath Log file path
     * @param bool $appendMode Append or overwrite mode
     * @throws RuntimeException
     */
    public function __construct(string $filePath, bool $appendMode = true)
    {
        $this->filePath = $filePath;
        $this->appendMode = $appendMode;

        $directory = dirname($filePath);
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException("Failed to create log directory: $directory");
        }

        $mode = $appendMode ? 'a' : 'w';
        $this->fileHandle = fopen($filePath, $mode);

        if ($this->fileHandle === false) {
            throw new RuntimeException("Failed to open log file: $filePath");
        }
    }

    /**
     * @inheritDoc
     */
    public function info(string $message): void
    {
        $this->write('INFO', $message);
    }

    /**
     * @inheritDoc
     */
    public function warning(string $message): void
    {
        $this->write('WARNING', $message);
    }

    /**
     * @inheritDoc
     */
    public function error(string $message): void
    {
        $this->write('ERROR', $message);
    }

    /**
     * @inheritDoc
     */
    public function debug(string $message): void
    {
        $this->write('DEBUG', $message);
    }

    /**
     * @inheritDoc
     */
    public function getLogs(): array
    {
        if (!file_exists($this->filePath)) {
            return [];
        }

        $content = file_get_contents($this->filePath);
        if ($content === false) {
            return [];
        }

        $lines = array_filter(explode("\n", $content));
        $logs = [];

        foreach ($lines as $line) {
            if (preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] \[([A-Z]+)\] (.+)$/', $line, $matches)) {
                $logs[] = [
                    'level' => $matches[2],
                    'message' => $matches[3],
                    'time' => $matches[1],
                    'timestamp' => (float)strtotime($matches[1]),
                ];
            }
        }

        return $logs;
    }

    /**
     * Write log entry to file
     *
     * @param string $level Log level
     * @param string $message Log message
     * @return void
     */
    private function write(string $level, string $message): void
    {
        if ($this->fileHandle === null) {
            return;
        }

        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] [$level] $message\n";

        fwrite($this->fileHandle, $logEntry);
        fflush($this->fileHandle);
    }

    /**
     * Close file handle on destruction
     */
    public function __destruct()
    {
        if ($this->fileHandle !== null) {
            fclose($this->fileHandle);
            $this->fileHandle = null;
        }
    }
}
