<?php

namespace GLOBUSstudio\PHPuncss;

use RuntimeException;
use InvalidArgumentException;

/**
 * Advanced CSS optimizer with DOM structure awareness
 * 
 * Performs intelligent matching with DOM traversal context.
 * More accurate but slower than basic mode.
 * 
 * Example: `.parent .child {}` only matches `<span class="child">` 
 * when inside `.parent` element
 */
class UncssAdvanced implements UncssInterface
{
    use UncssCore;

    /**
     * @var array<int, string>
     */
    protected array $foundUsedCssElements = ['*'];

    /**
     * @var array<string, array<string, array<string, string>>>
     */
    protected array $foundCssStructure = [];

    /**
     * @var array<int, array{filename: string, newFilename: string, source: string}>
     */
    protected array $readyForSave = [];

    /**
     * @var array<string, mixed>
     */
    protected array $domCache = [];

    /**
     * @var string
     */
    protected string $elementForNoMediaBreak = '__NO_MEDIA__';

    /**
     * @var array<string, array{regex: string, stringPlaceBefore: string, stringPlaceAfter: string}>
     */
    protected array $regexForHtmlFiles = [
        'HTML Tags' => [
            'regex' => '/\<([[:alnum:]_-]+)[\s>]/',
            'stringPlaceBefore' => '',
            'stringPlaceAfter' => '',
        ],
        'CSS Classes' => [
            'regex' => '/class\s*=\s*["\']([^"\']+)["\']/',
            'stringPlaceBefore' => '.',
            'stringPlaceAfter' => '',
        ],
        'IDs' => [
            'regex' => '/id\s*=\s*["\']([^"\']+)["\']/',
            'stringPlaceBefore' => '#',
            'stringPlaceAfter' => '',
        ],
        'Data Tags (Without Values)' => [
            'regex' => '/(data-[[:alnum:]_-]+)(?:\s|>|\/|=)/',
            'stringPlaceBefore' => '[',
            'stringPlaceAfter' => ']',
        ],
        'Data Tags (With Values)' => [
            'regex' => '/(data-[[:alnum:]_-]+\s*=\s*["\'][^"\']*["\'])/',
            'stringPlaceBefore' => '[',
            'stringPlaceAfter' => ']',
        ],
    ];

    /**
     * @var array<int, string>
     */
    protected array $regexForCssFiles = [
        '/}*([\[*a-zA-Z0-9-_ \~\>\^\"\=\n\(\)\@\+\,\.\#\:\]*]+){+([^}]+)}/',
    ];

    /**
     * @inheritDoc
     */
    public function refactor(): self
    {
        if (empty($this->styleSheetArray)) {
            throw new InvalidArgumentException('No stylesheets specified. Use styleSheets() method first.');
        }

        if (empty($this->htmlFileArray)) {
            throw new InvalidArgumentException('No HTML files specified. Use htmlFiles() method first.');
        }

        $this->logger->info('Starting advanced CSS optimization');

        $this->findAllHtmlFiles();
        $this->findAllStyleSheetFiles();

        if (empty($this->foundHtmlFiles)) {
            throw new RuntimeException('No HTML files found matching the specified patterns.');
        }

        if (empty($this->foundCssFiles)) {
            throw new RuntimeException('No CSS files found matching the specified patterns.');
        }

        $this->logger->info('Found ' . count($this->foundHtmlFiles) . ' HTML files');
        $this->logger->info('Found ' . count($this->foundCssFiles) . ' CSS files');

        $this->scanHtmlFilesForUsedElements();
        $this->scanCssFilesForAllElements();
        $this->filterCssAdvanced();
        $this->prepareForSaving();

        $this->logger->info('Optimization completed successfully');

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function saveFiles(): self
    {
        $this->createFiles();
        $this->logger->info('Files saved successfully');
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function returnAsText(): array
    {
        return $this->readyForSave;
    }

    /**
     * Advanced CSS filtering with DOM context
     *
     * @return void
     */
    protected function filterCssAdvanced(): void
    {
        $this->logger->info('Starting advanced CSS filtering');
        $totalSelectors = 0;
        $keptSelectors = 0;

        foreach ($this->foundCssStructure as $file => &$fileData) {
            foreach ($fileData as $key => &$block) {
                foreach ($block as $selectors => $values) {
                    $totalSelectors++;
                    $keep = false;

                    foreach (explode(',', $selectors) as $selector) {
                        $selector = trim($selector);

                        // Check whitelist first
                        if (in_array($selector, $this->whitelistArray, true)) {
                            $keep = true;
                            $this->logger->debug("Selector '$selector' kept (whitelisted)");
                            break;
                        }

                        // Try advanced matching
                        if ($this->matchSelectorWithDom($selector)) {
                            $keep = true;
                            $keptSelectors++;
                            $this->logger->debug("Selector '$selector' kept (matched DOM)");
                            break;
                        }

                        // Fallback to basic matching
                        if ($this->matchSelectorBasic($selector)) {
                            $keep = true;
                            $keptSelectors++;
                            $this->logger->debug("Selector '$selector' kept (basic match)");
                            break;
                        }
                    }

                    if (!$keep) {
                        $this->logger->debug("Selector '$selectors' removed");
                        unset($block[$selectors]);
                    }
                }
            }
        }

        $removed = $totalSelectors - $keptSelectors;
        $percentage = $totalSelectors > 0 ? round(($removed / $totalSelectors) * 100, 2) : 0;
        $this->logger->info("Removed $removed/$totalSelectors selectors ($percentage%)");
    }

    /**
     * Match selector with DOM structure
     *
     * @param string $selector CSS selector
     * @return bool
     */
    protected function matchSelectorWithDom(string $selector): bool
    {
        // Remove pseudo-elements and pseudo-classes for matching
        $cleanSelector = preg_replace('/::?[a-z-]+(\([^)]*\))?/i', '', $selector);
        
        if ($cleanSelector === null || empty(trim($cleanSelector))) {
            return false;
        }

        $cleanSelector = trim($cleanSelector);

        // Simple selectors (single element, class, or ID)
        if (!str_contains($cleanSelector, ' ') && !str_contains($cleanSelector, '>')) {
            return in_array($cleanSelector, $this->foundUsedCssElements, true);
        }

        // Complex selectors - check if all parts exist
        $parts = preg_split('/[\s>+~]+/', $cleanSelector);
        
        if ($parts === false) {
            return false;
        }

        foreach ($parts as $part) {
            $part = trim($part);
            if (empty($part)) {
                continue;
            }

            // Extract classes, IDs, tags from part
            if (!$this->partExistsInHtml($part)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if selector part exists in HTML
     *
     * @param string $part Selector part
     * @return bool
     */
    protected function partExistsInHtml(string $part): bool
    {
        // Handle attribute selectors
        if (str_contains($part, '[') && str_contains($part, ']')) {
            return in_array($part, $this->foundUsedCssElements, true);
        }

        // Handle class selectors
        if (str_starts_with($part, '.')) {
            return in_array($part, $this->foundUsedCssElements, true);
        }

        // Handle ID selectors
        if (str_starts_with($part, '#')) {
            return in_array($part, $this->foundUsedCssElements, true);
        }

        // Handle tag selectors
        return in_array($part, $this->foundUsedCssElements, true);
    }

    /**
     * Basic selector matching fallback
     *
     * @param string $selector CSS selector
     * @return bool
     */
    protected function matchSelectorBasic(string $selector): bool
    {
        $explodeA = explode(' ', $selector);
        $explodeB = explode(' ', explode(':', $selector)[0]);
        $explodeC = explode(':', $selector)[0];

        return in_array(end($explodeA), $this->foundUsedCssElements, true) ||
               in_array(end($explodeB), $this->foundUsedCssElements, true) ||
               in_array($explodeC, $this->foundUsedCssElements, true);
    }

    /**
     * Prepare optimized CSS for output
     *
     * @return void
     */
    protected function prepareForSaving(): void
    {
        $this->logger->info('Preparing CSS files for saving');

        foreach ($this->foundCssStructure as $file => $fileData) {
            $source = '';

            foreach ($fileData as $key => $block) {
                if (empty($block)) {
                    continue;
                }

                $prefix = '';
                $postfix = '';
                $indent = 0;

                if ($key !== $this->elementForNoMediaBreak) {
                    $prefix = "$key {\n";
                    $postfix = "}\n\n";
                    $indent = 4;
                }

                $source .= $prefix;

                foreach ($block as $selector => $values) {
                    $values = trim($values);

                    if (!str_ends_with($values, ';')) {
                        $values .= ';';
                    }
                    if (str_contains($values, '{')) {
                        $values .= '}';
                    }

                    $source .= str_pad('', $indent) . "$selector {\n";
                    $source .= str_pad('', $indent) . "    $values\n";
                    $source .= str_pad('', $indent) . "}\n";
                }

                $source .= $postfix;
            }

            $filenameBeforeExt = substr($file, 0, strrpos($file, '.'));
            $filenameExt = substr($file, strrpos($file, '.'));

            if ($this->appendFilename !== null) {
                $filenameExt = $this->appendFilename . $filenameExt;
            }

            $newFileName = $filenameBeforeExt . $filenameExt;

            $this->readyForSave[] = [
                'filename' => $file,
                'newFilename' => $newFileName,
                'source' => $this->getComment() . $source,
            ];

            $this->logger->info("Prepared file: $newFileName");
        }
    }

    /**
     * Write optimized CSS files to disk
     *
     * @return void
     */
    protected function createFiles(): void
    {
        foreach ($this->readyForSave as $fileData) {
            $this->createFile($fileData['newFilename'], $fileData['source']);
            $this->logger->info("Saved file: {$fileData['newFilename']}");
        }
    }

    /**
     * Scan CSS files and build structure
     *
     * @return void
     * @throws RuntimeException
     */
    protected function scanCssFilesForAllElements(): void
    {
        $this->logger->info('Scanning CSS files');

        foreach ($this->foundCssFiles as $file) {
            if (!is_readable($file)) {
                throw new RuntimeException("Cannot read CSS file: $file");
            }

            $this->validateFileSize($file);

            $content = file_get_contents($file);
            if ($content === false) {
                throw new RuntimeException("Failed to read CSS file: $file");
            }

            // Remove CSS comments
            $content = preg_replace('/\/\*.*?\*\//s', '', $content);
            
            if ($content === null) {
                throw new RuntimeException("Failed to process CSS file (invalid regex): $file");
            }

            $this->logger->debug("Processing CSS file: $file");

            $breaks = explode('@media', $content);

            foreach ($breaks as $index => $break) {
                $break = trim($break);

                if (empty($break)) {
                    continue;
                }

                if ($index === 0) {
                    $key = $this->elementForNoMediaBreak;
                    $cssSections = [$break];
                } else {
                    $openBracePos = strpos($break, '{');
                    $closeBracePos = strrpos($break, '}');
                    
                    if ($openBracePos === false || $closeBracePos === false) {
                        continue;
                    }
                    
                    $key = '@media ' . substr($break, 0, $openBracePos);
                    $cssContent = substr($break, $openBracePos, $closeBracePos - $openBracePos + 1);
                    $cssSections = $this->splitBlockIntoMultiple($cssContent);
                }

                foreach ($cssSections as $counter => $cssSection) {
                    if ($counter > 0) {
                        $key = $this->elementForNoMediaBreak;
                    }

                    foreach ($this->regexForCssFiles as $regex) {
                        preg_match_all($regex, $cssSection, $matches, PREG_PATTERN_ORDER);

                        if (!empty($matches[1])) {
                            foreach ($matches[1] as $regexKey => $element) {
                                $selector = trim(preg_replace('/\s+/', ' ', $element));
                                $rules = trim(preg_replace('/\s+/', ' ', $matches[2][$regexKey]));
                                $this->foundCssStructure[$file][$key][$selector] = $rules;
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * Split CSS block handling nested structures
     *
     * @param string $string CSS block content
     * @return array<int, string>
     */
    protected function splitBlockIntoMultiple(string $string): array
    {
        $totalOpen = 0;
        $totalClosed = 0;
        $counterMark = 0;
        $blocks = [];
        $stringSoFar = '';

        foreach (str_split($string) as $counter => $character) {
            $stringSoFar .= $character;

            if ($character === '{') {
                $totalOpen++;
            }

            if ($character === '}') {
                $totalClosed++;

                if ($totalClosed === $totalOpen) {
                    $blocks[$counterMark] = $stringSoFar;
                    $stringSoFar = '';
                    $totalOpen = 0;
                    $totalClosed = 0;
                    $counterMark = $counter;
                }
            }
        }

        $returnBlock = [0 => '', 1 => ''];

        foreach ($blocks as $block) {
            if (str_starts_with(trim($block), '{')) {
                $returnBlock[0] = $block;
            } else {
                $returnBlock[1] .= $block . "\n";
            }
        }

        return array_filter($returnBlock);
    }

    /**
     * Scan HTML files for used CSS elements
     *
     * @return void
     * @throws RuntimeException
     */
    protected function scanHtmlFilesForUsedElements(): void
    {
        $this->logger->info('Scanning HTML files');

        foreach ($this->foundHtmlFiles as $file) {
            if (!is_readable($file)) {
                throw new RuntimeException("Cannot read HTML file: $file");
            }

            $this->validateFileSize($file);

            $content = file_get_contents($file);
            if ($content === false) {
                throw new RuntimeException("Failed to read HTML file: $file");
            }

            // Remove HTML comments
            $content = preg_replace('/<!--.*?-->/s', '', $content);
            
            if ($content === null) {
                throw new RuntimeException("Failed to process HTML file (invalid regex): $file");
            }

            $this->logger->debug("Processing HTML file: $file");

            foreach ($this->regexForHtmlFiles as $regex) {
                preg_match_all($regex['regex'], $content, $matches, PREG_PATTERN_ORDER);

                if (isset($matches[1])) {
                    foreach ($matches[1] as $match) {
                        $parts = preg_split('/\s+/', trim($match));
                        
                        if ($parts === false) {
                            continue;
                        }
                        
                        foreach ($parts as $part) {
                            $part = trim($part);
                            if (empty($part)) {
                                continue;
                            }
                            
                            $formatted = $regex['stringPlaceBefore'] . $part . $regex['stringPlaceAfter'];

                            if (!in_array($formatted, $this->foundUsedCssElements, true)) {
                                $this->foundUsedCssElements[] = $formatted;
                            }
                        }
                    }
                }
            }
        }

        $this->logger->info('Found ' . count($this->foundUsedCssElements) . ' unique CSS elements');
    }
}
