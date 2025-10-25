<?php

namespace GLOBUSstudio\PHPuncss;

use GLOBUSstudio\PHPuncss\Logger\LoggerInterface;

/**
 * CSS optimization interface
 */
interface UncssInterface
{
    /**
     * Add CSS selectors to preservation whitelist
     *
     * @param string ...$selectors Selectors to preserve
     * @return self
     */
    public function whitelist(string ...$selectors): self;

    /**
     * Specify CSS files for processing
     *
     * @param string ...$paths File paths (glob patterns supported)
     * @return self
     */
    public function styleSheets(string ...$paths): self;

    /**
     * Specify HTML/template files to scan
     *
     * @param string ...$paths File paths (glob patterns supported)
     * @return self
     */
    public function htmlFiles(string ...$paths): self;

    /**
     * Set output filename suffix
     *
     * @param string $suffix Filename suffix (default: '.min')
     * @return self
     */
    public function setFilenameSuffix(string $suffix = '.min'): self;

    /**
     * Set maximum file size limit
     *
     * @param int $bytes Maximum size in bytes
     * @return self
     */
    public function setMaxFileSize(int $bytes): self;

    /**
     * Skip file header comment
     *
     * @param bool $skip Skip comment flag
     * @return self
     */
    public function skipComment(bool $skip = true): self;

    /**
     * Set custom file header comment
     *
     * @param string $text Comment text (use :time: for timestamp)
     * @return self
     */
    public function comment(string $text): self;

    /**
     * Execute CSS optimization
     *
     * @return self
     */
    public function refactor(): self;

    /**
     * Save optimized CSS to files
     *
     * @return self
     */
    public function saveFiles(): self;

    /**
     * Return optimized CSS as array
     *
     * @return array<int, array{filename: string, newFilename: string, source: string}>
     */
    public function returnAsText(): array;

    /**
     * Set custom logger instance
     *
     * @param LoggerInterface $logger Logger implementation
     * @return self
     */
    public function setLogger(LoggerInterface $logger): self;

    /**
     * Get current logger instance
     *
     * @return LoggerInterface
     */
    public function getLogger(): LoggerInterface;

    /**
     * Enable logging
     *
     * @return self
     */
    public function enableLogging(): self;

    /**
     * Disable logging
     *
     * @return self
     */
    public function disableLogging(): self;

    /**
     * Retrieve all log entries
     *
     * @return array<int, array{level: string, message: string, time: string, timestamp: float}>
     */
    public function getLogs(): array;
}
