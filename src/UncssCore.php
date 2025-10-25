<?php

namespace GLOBUSstudio\PHPuncss;

use RuntimeException;
use GLOBUSstudio\PHPuncss\Logger\LoggerInterface;
use GLOBUSstudio\PHPuncss\Logger\SimpleLogger;

/**
 * Core CSS optimization functionality
 */
trait UncssCore
{
    /**
     * @var array<int, string>
     */
    protected array $whitelistArray = [];

    /**
     * @var array<int, string>
     */
    protected array $styleSheetArray = [];

    /**
     * @var array<int, string>
     */
    protected array $htmlFileArray = [];

    /**
     * @var array<int, string>
     */
    protected array $foundHtmlFiles = [];

    /**
     * @var array<int, string>
     */
    protected array $foundCssFiles = [];

    /**
     * @var bool
     */
    protected bool $skipComment = false;

    /**
     * @var string|null
     */
    protected ?string $appendFilename = null;

    /**
     * @var string
     */
    protected string $cssFileComment = "/**\n * Generated at: :time:\n * \n * This file was created by PHPuncss (https://github.com/globusstudio/phpuncss)\n * Do not edit manually - re-run the optimization process instead\n */\n";

    /**
     * @var int Maximum file size in bytes (10MB default)
     */
    protected int $maxFileSize = 10485760;

    /**
     * @var LoggerInterface
     */
    protected LoggerInterface $logger;

    /**
     * Initialize logger if not set
     *
     * @return void
     */
    protected function initializeLogger(): void
    {
        if (!isset($this->logger)) {
            $this->logger = new SimpleLogger();
        }
    }

    /**
     * Set custom logger implementation
     *
     * @param LoggerInterface $logger Logger instance
     * @return self
     */
    public function setLogger(LoggerInterface $logger): self
    {
        $this->logger = $logger;
        return $this;
    }

    /**
     * Get current logger instance
     *
     * @return LoggerInterface
     */
    public function getLogger(): LoggerInterface
    {
        $this->initializeLogger();
        return $this->logger;
    }

    /**
     * Enable logging functionality
     *
     * @return self
     */
    public function enableLogging(): self
    {
        $this->initializeLogger();
        if ($this->logger instanceof SimpleLogger) {
            $this->logger->enable();
        }
        return $this;
    }

    /**
     * Disable logging functionality
     *
     * @return self
     */
    public function disableLogging(): self
    {
        $this->initializeLogger();
        if ($this->logger instanceof SimpleLogger) {
            $this->logger->disable();
        }
        return $this;
    }

    /**
     * Retrieve all log entries
     *
     * @return array<int, array{level: string, message: string, time: string, timestamp: float}>
     */
    public function getLogs(): array
    {
        $this->initializeLogger();
        return $this->logger->getLogs();
    }

    /**
     * Skip adding comment header to output
     *
     * @param bool $skip Skip flag
     * @return self
     */
    public function skipComment(bool $skip = true): self
    {
        $this->skipComment = $skip;
        return $this;
    }

    /**
     * Set custom comment header text
     *
     * @param string $text Comment text
     * @return self
     */
    public function comment(string $text): self
    {
        $this->cssFileComment = $text;
        return $this;
    }

    /**
     * Set output filename suffix
     *
     * @param string $suffix Suffix string
     * @return self
     */
    public function setFilenameSuffix(string $suffix = '.min'): self
    {
        $this->appendFilename = $suffix;
        return $this;
    }

    /**
     * Add selectors to preservation whitelist
     *
     * @param string ...$selectors Selectors to preserve
     * @return self
     */
    public function whitelist(string ...$selectors): self
    {
        foreach ($selectors as $selector) {
            if (!in_array($selector, $this->whitelistArray, true)) {
                $this->whitelistArray[] = $selector;
            }
        }
        return $this;
    }

    /**
     * Add CSS files for processing
     *
     * @param string ...$paths File paths (glob supported)
     * @return self
     */
    public function styleSheets(string ...$paths): self
    {
        foreach ($paths as $path) {
            if (!in_array($path, $this->styleSheetArray, true)) {
                $this->styleSheetArray[] = $path;
            }
        }
        return $this;
    }

    /**
     * Add HTML files for scanning
     *
     * @param string ...$paths File paths (glob supported)
     * @return self
     */
    public function htmlFiles(string ...$paths): self
    {
        foreach ($paths as $path) {
            if (!in_array($path, $this->htmlFileArray, true)) {
                $this->htmlFileArray[] = $path;
            }
        }
        return $this;
    }

    /**
     * Set maximum file size limit
     *
     * @param int $bytes Size in bytes
     * @return self
     */
    public function setMaxFileSize(int $bytes): self
    {
        $this->maxFileSize = $bytes;
        return $this;
    }

    /**
     * Get comment header for CSS files
     *
     * @return string
     */
    protected function getComment(): string
    {
        if ($this->skipComment) {
            return '';
        }
        return str_replace(':time:', date('jS M Y, g:ia'), $this->cssFileComment);
    }

    /**
     * Validate file size before processing
     *
     * @param string $file File path
     * @return void
     * @throws RuntimeException
     */
    protected function validateFileSize(string $file): void
    {
        $size = filesize($file);
        if ($size === false) {
            throw new RuntimeException("Cannot determine size of file: $file");
        }
        
        if ($size > $this->maxFileSize) {
            $maxMb = round($this->maxFileSize / 1048576, 2);
            $fileMb = round($size / 1048576, 2);
            throw new RuntimeException(
                "File size ($fileMb MB) exceeds maximum allowed size ($maxMb MB): $file"
            );
        }
    }

    /**
     * Find HTML files matching patterns
     *
     * @return void
     */
    protected function findAllHtmlFiles(): void
    {
        $this->initializeLogger();
        
        foreach ($this->htmlFileArray as $pattern) {
            $pattern = str_replace(['../', '..\\'], '', $pattern);
            
            $files = glob($pattern, GLOB_BRACE);
            if ($files !== false) {
                $this->foundHtmlFiles = array_merge($this->foundHtmlFiles, $files);
                $this->logger->debug("Pattern '$pattern' matched " . count($files) . " files");
            }
        }
        
        $this->foundHtmlFiles = array_unique($this->foundHtmlFiles);
    }

    /**
     * Find CSS files matching patterns
     *
     * @return void
     */
    protected function findAllStyleSheetFiles(): void
    {
        $this->initializeLogger();
        
        foreach ($this->styleSheetArray as $pattern) {
            $pattern = str_replace(['../', '..\\'], '', $pattern);
            
            $files = glob($pattern, GLOB_BRACE);
            if ($files !== false) {
                $this->foundCssFiles = array_merge($this->foundCssFiles, $files);
                $this->logger->debug("Pattern '$pattern' matched " . count($files) . " files");
            }
        }

        $this->foundCssFiles = array_unique($this->foundCssFiles);

        if ($this->appendFilename !== null) {
            $before = count($this->foundCssFiles);
            $this->foundCssFiles = array_filter(
                $this->foundCssFiles,
                fn($filename) => !str_contains($filename, $this->appendFilename)
            );
            $filtered = $before - count($this->foundCssFiles);
            if ($filtered > 0) {
                $this->logger->debug("Filtered out $filtered already processed files");
            }
        }
    }

    /**
     * Create file with content
     *
     * @param string $filename File path
     * @param string $content File content
     * @return void
     * @throws RuntimeException
     */
    protected function createFile(string $filename, string $content): void
    {
        $this->initializeLogger();
        
        $directory = dirname($filename);
        
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            $this->logger->error("Failed to create directory: $directory");
            throw new RuntimeException("Failed to create directory: $directory");
        }
        
        if (file_put_contents($filename, $content) === false) {
            $this->logger->error("Failed to write file: $filename");
            throw new RuntimeException("Failed to write file: $filename");
        }
        
        $this->logger->info("Created file: $filename (" . strlen($content) . " bytes)");
    }
}
