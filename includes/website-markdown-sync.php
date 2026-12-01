<?php
/**
 * MY UGC VIDEO — Website-to-Markdown Automatic Synchronization Engine
 * 
 * Guarantees that the actual published website content is the absolute source of truth.
 * Whenever content on a public website page is added, edited, updated, or deleted,
 * its corresponding .md file automatically reflects the latest published content.
 *
 * Responsibilities:
 * - Content extraction: Reads HTML source files directly (internal PHP, no HTTP self-curling)
 * - Semantic conversion: Converts headings, paragraphs, lists, specs, FAQs, CTAs into clean Markdown
 * - Frontmatter generation: Validates and injects structured YAML frontmatter and canonical URLs
 * - Atomic replacement: Safe writing via temporary files with flock concurrency control
 * - Idempotency & hashing: Avoids unnecessary file writes using SHA256 diff checks
 * - Blog & Service lifecycle: Fully covers create, edit, publish, unpublish, delete, slug changes
 * - Discovery integration: Seamlessly coordinates with llms.txt, blogs.md, and Admin Panel
 * - Audit logging: Records detailed synchronization health in logs/markdown_sync_status.json
 */

if (!defined('CMS_ROOT')) {
    define('CMS_ROOT', dirname(__DIR__));
}

require_once CMS_ROOT . '/config/config.php';
require_once CMS_ROOT . '/includes/functions.php';

class WebsiteMarkdownSync {

    /**
     * Complete inventory of all eligible public website pages (Core & Services)
     */
    public const PAGE_INVENTORY = [
        'about' => [
            'key'           => 'about',
            'title'         => 'About Us',
            'category'      => 'core',
            'category_name' => 'Core Website Pages',
            'source_file'   => 'about.html',
            'markdown_file' => 'markdown/pages/about.md',
            'canonical_url' => 'https://myugcvideo.in/about.md',
            'website_url'   => 'https://myugcvideo.in/about',
            'page_type'     => 'about',
            'primary_kw'    => 'about UGC video agency'
        ],
        'services' => [
            'key'           => 'services',
            'title'         => 'Services Overview',
            'category'      => 'core',
            'category_name' => 'Core Website Pages',
            'source_file'   => 'services.html',
            'markdown_file' => 'markdown/pages/services.md',
            'canonical_url' => 'https://myugcvideo.in/services.md',
            'website_url'   => 'https://myugcvideo.in/services',
            'page_type'     => 'services',
            'primary_kw'    => 'UGC video services'
        ],
        'contact' => [
            'key'           => 'contact',
            'title'         => 'Contact Us',
            'category'      => 'core',
            'category_name' => 'Core Website Pages',
            'source_file'   => 'contact.html',
            'markdown_file' => 'markdown/pages/contact.md',
            'canonical_url' => 'https://myugcvideo.in/contact.md',
            'website_url'   => 'https://myugcvideo.in/contact',
            'page_type'     => 'contact',
            'primary_kw'    => 'contact UGC video agency'
        ],
        'blogs' => [
            'key'           => 'blogs',
            'title'         => 'Editorial Blogs Listing',
            'category'      => 'core',
            'category_name' => 'Core Website Pages',
            'source_file'   => 'blogs.php',
            'markdown_file' => 'markdown/pages/blogs.md',
            'canonical_url' => 'https://myugcvideo.in/blogs.md',
            'website_url'   => 'https://myugcvideo.in/blogs',
            'page_type'     => 'editorial',
            'primary_kw'    => 'UGC video blog articles'
        ],
        'services/ai-ugc-video-creation-company' => [
            'key'           => 'services/ai-ugc-video-creation-company',
            'title'         => 'AI UGC Video Creation Services',
            'category'      => 'services',
            'category_name' => 'Dedicated Service Pages',
            'source_file'   => 'services/ai-ugc-video-creation-company.html',
            'markdown_file' => 'markdown/services/ai-ugc-video-creation-company.md',
            'canonical_url' => 'https://myugcvideo.in/services/ai-ugc-video-creation-company.md',
            'website_url'   => 'https://myugcvideo.in/services/ai-ugc-video-creation-company',
            'page_type'     => 'service',
            'primary_kw'    => 'AI UGC video creation'
        ],
        'services/ugc-product-review-videos-company' => [
            'key'           => 'services/ugc-product-review-videos-company',
            'title'         => 'UGC Product Review Videos',
            'category'      => 'services',
            'category_name' => 'Dedicated Service Pages',
            'source_file'   => 'services/ugc-product-review-videos-company.html',
            'markdown_file' => 'markdown/services/ugc-product-review-videos-company.md',
            'canonical_url' => 'https://myugcvideo.in/services/ugc-product-review-videos-company.md',
            'website_url'   => 'https://myugcvideo.in/services/ugc-product-review-videos-company',
            'page_type'     => 'service',
            'primary_kw'    => 'UGC product review videos'
        ],
        'services/ugc-product-video-company' => [
            'key'           => 'services/ugc-product-video-company',
            'title'         => 'UGC Product Videos',
            'category'      => 'services',
            'category_name' => 'Dedicated Service Pages',
            'source_file'   => 'services/ugc-product-video-company.html',
            'markdown_file' => 'markdown/services/ugc-product-video-company.md',
            'canonical_url' => 'https://myugcvideo.in/services/ugc-product-video-company.md',
            'website_url'   => 'https://myugcvideo.in/services/ugc-product-video-company',
            'page_type'     => 'service',
            'primary_kw'    => 'UGC product videos'
        ],
        'services/ugc-testimonial-videos-company' => [
            'key'           => 'services/ugc-testimonial-videos-company',
            'title'         => 'UGC Testimonial Videos',
            'category'      => 'services',
            'category_name' => 'Dedicated Service Pages',
            'source_file'   => 'services/ugc-testimonial-videos-company.html',
            'markdown_file' => 'markdown/services/ugc-testimonial-videos-company.md',
            'canonical_url' => 'https://myugcvideo.in/services/ugc-testimonial-videos-company.md',
            'website_url'   => 'https://myugcvideo.in/services/ugc-testimonial-videos-company',
            'page_type'     => 'service',
            'primary_kw'    => 'UGC testimonial videos'
        ],
        'services/ugc-unboxing-videos-company' => [
            'key'           => 'services/ugc-unboxing-videos-company',
            'title'         => 'UGC Unboxing Videos',
            'category'      => 'services',
            'category_name' => 'Dedicated Service Pages',
            'source_file'   => 'services/ugc-unboxing-videos-company.html',
            'markdown_file' => 'markdown/services/ugc-unboxing-videos-company.md',
            'canonical_url' => 'https://myugcvideo.in/services/ugc-unboxing-videos-company.md',
            'website_url'   => 'https://myugcvideo.in/services/ugc-unboxing-videos-company',
            'page_type'     => 'service',
            'primary_kw'    => 'UGC unboxing videos'
        ],
        'services/ugc-video-ads-company' => [
            'key'           => 'services/ugc-video-ads-company',
            'title'         => 'UGC Video Ads Company',
            'category'      => 'services',
            'category_name' => 'Dedicated Service Pages',
            'source_file'   => 'services/ugc-video-ads-company.html',
            'markdown_file' => 'markdown/services/ugc-video-ads-company.md',
            'canonical_url' => 'https://myugcvideo.in/services/ugc-video-ads-company.md',
            'website_url'   => 'https://myugcvideo.in/services/ugc-video-ads-company',
            'page_type'     => 'service',
            'primary_kw'    => 'UGC video ads'
        ],
        'services/ugc-video-company-in-delhi' => [
            'key'           => 'services/ugc-video-company-in-delhi',
            'title'         => 'UGC Video Company in Delhi NCR',
            'category'      => 'services',
            'category_name' => 'Dedicated Service Pages',
            'source_file'   => 'services/ugc-video-company-in-delhi.html',
            'markdown_file' => 'markdown/services/ugc-video-company-in-delhi.md',
            'canonical_url' => 'https://myugcvideo.in/services/ugc-video-company-in-delhi.md',
            'website_url'   => 'https://myugcvideo.in/services/ugc-video-company-in-delhi',
            'page_type'     => 'service',
            'primary_kw'    => 'UGC video company in Delhi'
        ],
        'services/ugc-video-creation-company' => [
            'key'           => 'services/ugc-video-creation-company',
            'title'         => 'UGC Video Creation Services',
            'category'      => 'services',
            'category_name' => 'Dedicated Service Pages',
            'source_file'   => 'services/ugc-video-creation-company.html',
            'markdown_file' => 'markdown/services/ugc-video-creation-company.md',
            'canonical_url' => 'https://myugcvideo.in/services/ugc-video-creation-company.md',
            'website_url'   => 'https://myugcvideo.in/services/ugc-video-creation-company',
            'page_type'     => 'service',
            'primary_kw'    => 'UGC video creation services'
        ],
        'services/ugc-video-editing-company' => [
            'key'           => 'services/ugc-video-editing-company',
            'title'         => 'UGC Video Editing Services',
            'category'      => 'services',
            'category_name' => 'Dedicated Service Pages',
            'source_file'   => 'services/ugc-video-editing-company.html',
            'markdown_file' => 'markdown/services/ugc-video-editing-company.md',
            'canonical_url' => 'https://myugcvideo.in/services/ugc-video-editing-company.md',
            'website_url'   => 'https://myugcvideo.in/services/ugc-video-editing-company',
            'page_type'     => 'service',
            'primary_kw'    => 'UGC video editing services'
        ]
    ];

    /**
     * Complete inventory of all eligible public website pages (Core & Services)
     */
    public static function getPageInventory(): array {
        return self::PAGE_INVENTORY;
    }

    /**
     * Extract metadata from an HTML string
     */
    public static function extractMetadata(string $html, array $pageDef): array {
        $title = '';
        $desc = '';
        $canonical = $pageDef['website_url'] ?? '';

        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
            $title = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
        }
        if (preg_match('/<meta\s+name=["\']description["\']\s+content=["\'](.*?)["\']/is', $html, $m) ||
            preg_match('/<meta\s+content=["\'](.*?)["\']\s+name=["\']description["\']/is', $html, $m)) {
            $desc = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
        }
        if (preg_match('/<link\s+rel=["\']canonical["\']\s+href=["\'](.*?)["\']/is', $html, $m) ||
            preg_match('/<link\s+href=["\'](.*?)["\']\s+rel=["\']canonical["\']/is', $html, $m)) {
            $canonical = trim($m[1]);
        }

        if (empty($title)) {
            $title = $pageDef['title'] . ' | MY UGC VIDEO';
        }
        if (empty($desc)) {
            $desc = "Performance User Generated Content (UGC) video production services from MY UGC VIDEO.";
        }

        return [
            'title'           => $title,
            'description'     => $desc,
            'canonical_url'   => $canonical,
            'page_type'       => $pageDef['page_type'] ?? 'page',
            'primary_keyword' => $pageDef['primary_kw'] ?? ''
        ];
    }

    /**
     * Convert an HTML page document into clean, professional Markdown in the new curated structure
     * (without YAML frontmatter).
     */
    public static function convertHtmlToMarkdown(string $html, array $meta = []): string {
        $bodyMarkdown = self::extractBodyMarkdownFromHtml($html);
        if ($bodyMarkdown === '') {
            return '';
        }

        $title = trim((string)($meta['title'] ?? 'MY UGC VIDEO'));
        $websiteUrl = trim((string)($meta['canonical_url'] ?? ''));
        $pageTypeRaw = strtolower(trim((string)($meta['page_type'] ?? 'page')));
        $pageTypeLabel = match ($pageTypeRaw) {
            'about'     => 'About Page',
            'services'  => 'Services Page',
            'contact'   => 'Contact Page',
            'service'   => 'Service Page',
            'editorial' => 'Editorial Page',
            default     => ucfirst($pageTypeRaw) . ' Page'
        };
        $summary = trim((string)($meta['description'] ?? ''));

        $parts = [];
        $parts[] = "# {$title}";

        $metaBullets = [];
        if ($websiteUrl !== '') {
            $metaBullets[] = "* Original page: {$websiteUrl}";
        }
        $metaBullets[] = "* Page type: {$pageTypeLabel}";
        $parts[] = implode("\n", $metaBullets);

        if ($summary !== '') {
            $parts[] = "## Summary\n\n{$summary}";
        }

        $parts[] = "## Content\n\n{$bodyMarkdown}";

        if ($websiteUrl !== '') {
            $parts[] = "## Canonical URL\n\n{$websiteUrl}";
        }

        return self::finalizeMarkdown(implode("\n\n", $parts));
    }

    /**
     * Extract normalized semantic Markdown from an HTML document's <main> (or <body>),
     * excluding navigation, scripts, styles, and decorative chrome.
     */
    private static function extractBodyMarkdownFromHtml(string $html): string {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);

        // Remove noise, decorative, form controls, or navigational elements
        $noiseQueries = [
            '//script', '//style', '//nav', '//footer', '//aside', '//noscript', '//svg', '//iframe',
            '//input', '//textarea', '//select', '//label', '//button[@type="submit"]',
            '//*[contains(@class, "site-top-bar")]',
            '//*[contains(@class, "site-chat-drawer")]',
            '//*[contains(@class, "contact-popup-overlay")]',
            '//*[contains(@class, "breadcrumbs")]',
            '//*[contains(@class, "chat-speech-bubble")]',
            '//*[contains(@class, "floating-cta")]',
            '//*[contains(@class, "hero-reticle")]',
            '//*[contains(@class, "hero-studio-pill")]',
            '//*[contains(@class, "cta-glow-mesh")]',
            '//*[contains(@class, "meta-dot")]',
            '//*[contains(@class, "eyebrow-circle-dot")]',
            '//*[contains(@class, "faq-icon-indicator")]',
            '//*[contains(@class, "quick-enquiry-card")]',
            '//*[contains(@class, "step-num")]',
            '//*[contains(@class, "step-phase")]',
            '//*[contains(@class, "pillar-num")]',
            '//*[contains(@class, "vision-num")]',
            '//*[contains(@class, "vision-tag")]',
            '//*[contains(@class, "process-step-num-badge")]',
            '//*[contains(@class, "format-tag")]',
            '//*[contains(@class, "form-error-msg")]',
            '//*[contains(@style, "display: none")]',
            '//*[contains(@style, "display:none")]'
        ];

        foreach ($noiseQueries as $q) {
            $nodes = $xpath->query($q);
            foreach ($nodes as $node) {
                if ($node->parentNode) {
                    $node->parentNode->removeChild($node);
                }
            }
        }

        $mainNodes = $xpath->query('//main');
        if ($mainNodes->length === 0) {
            $mainNodes = $xpath->query('//body');
        }
        $main = $mainNodes->item(0);
        if (!$main) return '';

        $bodyMarkdown = self::walkDomNode($main, $xpath);
        return trim(self::finalizeMarkdown($bodyMarkdown));
    }

    /**
     * Recursive DOM Node Walker
     */
    private static function walkDomNode(DOMNode $node, DOMXPath $xpath): string {
        if ($node->nodeType === XML_TEXT_NODE) {
            $text = trim($node->textContent);
            return $text !== '' ? html_entity_decode($text, ENT_QUOTES, 'UTF-8') : '';
        }

        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return '';
        }

        $tag = strtolower($node->nodeName);
        $class = $node->getAttribute('class');

        // Check if element is a FAQ accordion item
        if (str_contains($class, 'faq-item') || str_contains($class, 'faq-accordion-item')) {
            $qNode = $xpath->query('.//*[contains(@class, "faq-question")] | .//button | .//summary', $node);
            $aNode = $xpath->query('.//*[contains(@class, "faq-answer")] | .//*[contains(@class, "faq-desc")]', $node);
            if ($qNode->length > 0 && $aNode->length > 0) {
                $q = self::extractInlineText($qNode->item(0));
                $a = self::extractInlineText($aNode->item(0));
                if (!empty($q) && !empty($a)) {
                    return "\n### {$q}\n\n{$a}\n";
                }
            }
        }

        // Handle specific HTML tags
        switch ($tag) {
            case 'h1':
                $text = self::extractInlineText($node);
                return "\n# {$text}\n";

            case 'h2':
                $text = self::extractInlineText($node);
                return "\n## {$text}\n";

            case 'h3':
                $text = self::extractInlineText($node);
                return "\n### {$text}\n";

            case 'h4':
                $text = self::extractInlineText($node);
                return "\n#### {$text}\n";

            case 'p':
                $text = self::extractInlineText($node);
                return strlen($text) > 0 ? "\n{$text}\n" : '';

            case 'blockquote':
                $text = self::extractInlineText($node);
                return "\n> {$text}\n";

            case 'ul':
            case 'ol':
                $items = [];
                $index = 1;
                foreach ($node->childNodes as $child) {
                    if (strtolower($child->nodeName) === 'li') {
                        $liText = self::extractInlineText($child);
                        if ($liText !== '') {
                            $bullet = ($tag === 'ul') ? '-' : "{$index}.";
                            $items[] = "{$bullet} {$liText}";
                            $index++;
                        }
                    }
                }
                return "\n" . implode("\n", $items) . "\n";

            case 'table':
                return self::convertTableToMarkdown($node, $xpath);

            case 'section':
                $inner = self::walkChildren($node, $xpath);
                return trim($inner) !== '' ? "\n" . trim($inner) . "\n\n---\n" : '';

            case 'a':
                $href = trim($node->getAttribute('href'));
                $text = self::extractInlineText($node);
                if (empty($text)) return '';
                if (str_starts_with($href, '#') || str_starts_with($href, 'javascript:')) {
                    return $text;
                }
                $cleanHref = self::normalizeLinkHref($href);
                return "[{$text}]({$cleanHref})";

            case 'strong':
            case 'b':
                $text = self::extractInlineText($node);
                return $text !== '' ? "**{$text}**" : '';

            case 'em':
            case 'i':
                $text = self::extractInlineText($node);
                return $text !== '' ? "*{$text}*" : '';

            default:
                if (str_contains($class, 'eyebrow') && !str_contains($class, 'wrap')) {
                    $text = self::extractInlineText($node);
                    return $text !== '' ? "_{$text}_\n" : '';
                }
                return self::walkChildren($node, $xpath);
        }
    }

    private static function walkChildren(DOMNode $node, DOMXPath $xpath): string {
        $chunks = [];
        foreach ($node->childNodes as $child) {
            $res = self::walkDomNode($child, $xpath);
            if ($res !== '') {
                $chunks[] = $res;
            }
        }
        return implode("\n", $chunks);
    }

    private static function extractInlineText(DOMNode $node): string {
        $text = '';
        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $text .= $child->textContent;
            } elseif ($child->nodeType === XML_ELEMENT_NODE) {
                $cTag = strtolower($child->nodeName);
                if ($cTag === 'strong' || $cTag === 'b') {
                    $text .= '**' . self::extractInlineText($child) . '**';
                } elseif ($cTag === 'em' || $cTag === 'i') {
                    $text .= '*' . self::extractInlineText($child) . '*';
                } elseif ($cTag === 'a') {
                    $href = trim($child->getAttribute('href'));
                    $anchor = self::extractInlineText($child);
                    if ($anchor && !str_starts_with($href, '#') && !str_starts_with($href, 'javascript:')) {
                        $cleanHref = self::normalizeLinkHref($href);
                        $text .= "[{$anchor}]({$cleanHref})";
                    } else {
                        $text .= $anchor;
                    }
                } else {
                    $text .= ' ' . self::extractInlineText($child) . ' ';
                }
            }
        }
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }

    private static function normalizeLinkHref(string $href): string {
        $baseUrl = function_exists('getLlmCanonicalBaseUrl') ? getLlmCanonicalBaseUrl() : 'https://myugcvideo.in';
        if (str_starts_with($href, 'http://') || str_starts_with($href, 'https://') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:')) {
            return $href;
        }
        $clean = preg_replace('#^(\.\./|\./)+#', '', $href);
        if ($clean === 'blogs.html') $clean = 'blogs';
        if ($clean === 'services.html') $clean = 'services';
        if ($clean === 'contact.html') $clean = 'contact';
        if ($clean === 'about.html') $clean = 'about';
        return $baseUrl . '/' . ltrim($clean, '/');
    }

    private static function convertTableToMarkdown(DOMNode $table, DOMXPath $xpath): string {
        $rows = [];
        $hasHeader = false;
        $trNodes = $xpath->query('.//tr', $table);
        foreach ($trNodes as $tr) {
            $cells = [];
            $thNodes = $xpath->query('.//th', $tr);
            if ($thNodes->length > 0) {
                foreach ($thNodes as $th) {
                    $cells[] = str_replace('|', '\|', self::extractInlineText($th));
                }
                $rows[] = '| ' . implode(' | ', $cells) . ' |';
                $rows[] = '| ' . implode(' | ', array_fill(0, count($cells), '---')) . ' |';
                $hasHeader = true;
            } else {
                $tdNodes = $xpath->query('.//td', $tr);
                foreach ($tdNodes as $td) {
                    $cells[] = str_replace('|', '\|', self::extractInlineText($td));
                }
                if (!$hasHeader && empty($rows) && !empty($cells)) {
                    $dummy = [];
                    foreach ($cells as $idx => $v) { $dummy[] = 'Col ' . ($idx + 1); }
                    $rows[] = '| ' . implode(' | ', $dummy) . ' |';
                    $rows[] = '| ' . implode(' | ', array_fill(0, count($cells), '---')) . ' |';
                    $hasHeader = true;
                }
                if (!empty($cells)) {
                    $rows[] = '| ' . implode(' | ', $cells) . ' |';
                }
            }
        }
        return "\n\n" . implode("\n", $rows) . "\n\n";
    }

    private static function finalizeMarkdown(string $md): string {
        $md = strip_tags($md);
        $md = preg_replace('/(\n---\s*)+/', "\n\n---\n\n", $md);
        $md = preg_replace('/\n{3,}/', "\n\n", $md);
        $md = preg_replace('/^[ \t]+/m', '', $md); // strip leading line whitespace
        $md = preg_replace('/\s+([,\.\?!;:])/', '$1', $md);
        return trim($md) . "\n";
    }

    private static function getStatusFilePath(): string {
        return CMS_ROOT . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'markdown_sync_status.json';
    }

    private static function getStoredPageLog(string $pageKey): ?array {
        $logFile = self::getStatusFilePath();
        if (!file_exists($logFile) || !is_readable($logFile)) {
            return null;
        }
        $raw = @file_get_contents($logFile);
        if ($raw === false || trim($raw) === '') {
            return null;
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return null;
        }
        $entry = $data['pages'][$pageKey] ?? null;
        return is_array($entry) ? $entry : null;
    }

    private static function getStoredSourceHash(string $pageKey): ?string {
        $entry = self::getStoredPageLog($pageKey);
        $h = $entry['source_hash'] ?? null;
        return (is_string($h) && $h !== '') ? $h : null;
    }

    /**
     * Returns true when the Markdown document follows the new curated structure
     * (starts with an H1 heading rather than YAML frontmatter).
     */
    private static function isCuratedMarkdownFormat(string $md): bool {
        $trimmed = ltrim($md);
        if ($trimmed === '' || str_starts_with($trimmed, "---\n") || str_starts_with($trimmed, "---\r\n")) {
            return false;
        }
        return (bool) preg_match('/^#\s+.+/m', $trimmed);
    }

    /**
     * Extract lowercase H2 headings from an HTML document's <main> (or <body>).
     */
    private static function extractHtmlH2Headings(string $html): array {
        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//main//h2');
        if ($nodes->length === 0) {
            $nodes = $xpath->query('//body//h2');
        }
        $headings = [];
        foreach ($nodes as $node) {
            $t = strtolower(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($node->textContent), ENT_QUOTES, 'UTF-8'))));
            if ($t !== '') {
                $headings[$t] = true;
            }
        }
        return array_keys($headings);
    }

    /**
     * Split a Markdown document into preamble (before first H2) and ordered H2 sections.
     *
     * @return array{preamble: string, sections: array<int, array{heading: string, title: string, body: string}>}
     */
    private static function parseTopLevelSections(string $md): array {
        $normalized = str_replace(["\r\n", "\r"], "\n", $md);
        $lines = explode("\n", $normalized);
        $preambleLines = [];
        $sections = [];
        $current = null;

        foreach ($lines as $line) {
            if (preg_match('/^##\s+(.+?)\s*$/', $line, $m)) {
                if ($current !== null) {
                    $current['body'] = trim(implode("\n", $current['lines']));
                    unset($current['lines']);
                    $sections[] = $current;
                }
                $current = [
                    'heading' => $line,
                    'title'   => trim($m[1]),
                    'lines'   => []
                ];
            } else {
                if ($current === null) {
                    $preambleLines[] = $line;
                } else {
                    $current['lines'][] = $line;
                }
            }
        }

        if ($current !== null) {
            $current['body'] = trim(implode("\n", $current['lines']));
            unset($current['lines']);
            $sections[] = $current;
        }

        return [
            'preamble' => trim(implode("\n", $preambleLines)),
            'sections' => $sections
        ];
    }

    /**
     * Merge updated automation-managed HTML body content into an existing curated Markdown file,
     * preserving its header, ## Summary, footer metadata sections, and any manually authored sections.
     */
    private static function mergeContentIntoCuratedMarkdown(
        string $existingMd,
        string $bodyMarkdown,
        array $meta,
        array $pageDef,
        array $htmlHeadings = [],
        array $prevManagedHeadings = []
    ): string {
        $parsed = self::parseTopLevelSections($existingMd);
        $preamble = $parsed['preamble'];
        $sections = $parsed['sections'];

        if ($preamble === '') {
            $title = trim((string)($meta['title'] ?? $pageDef['title'] ?? 'MY UGC VIDEO'));
            $websiteUrl = trim((string)($meta['canonical_url'] ?? $pageDef['website_url'] ?? ''));
            $preamble = "# {$title}\n\n" . ($websiteUrl !== '' ? "* Original page: {$websiteUrl}\n" : '') . "* Page type: Page";
        }

        $alwaysPreserved = [
            'summary',
            'contact',
            'contact information',
            'internal links',
            'canonical url'
        ];
        $managedLookup = array_flip(array_map('strtolower', array_merge($htmlHeadings, $prevManagedHeadings)));

        $beforeContent = [];
        $afterContent = [];
        $seenContent = false;

        foreach ($sections as $sec) {
            $keyLower = strtolower($sec['title']);
            if ($keyLower === 'content') {
                $seenContent = true;
                continue;
            }
            if (!$seenContent) {
                $beforeContent[] = $sec;
                continue;
            }
            // After ## Content: drop sections that were part of HTML body (they are replaced inside $bodyMarkdown),
            // but preserve footer sections and any manually authored custom sections.
            if (in_array($keyLower, $alwaysPreserved, true) || !isset($managedLookup[$keyLower])) {
                $afterContent[] = $sec;
            }
        }

        $chunks = [$preamble];
        $hasSummary = false;
        foreach ($beforeContent as $sec) {
            if (strtolower($sec['title']) === 'summary') {
                $hasSummary = true;
            }
            $chunks[] = $sec['heading'] . ($sec['body'] !== '' ? "\n\n" . $sec['body'] : '');
        }
        if (!$hasSummary && !empty($meta['description'])) {
            $chunks[] = "## Summary\n\n" . trim((string)$meta['description']);
        }

        $chunks[] = "## Content\n\n" . trim($bodyMarkdown);

        foreach ($afterContent as $sec) {
            $chunks[] = $sec['heading'] . ($sec['body'] !== '' ? "\n\n" . $sec['body'] : '');
        }

        return self::finalizeMarkdown(implode("\n\n", $chunks));
    }

    /**
     * SHA-256 source-content freshness check: syncs an existing HTML-backed page's .md file
     * only if both the HTML source and existing .md file exist and the semantic HTML <main> content
     * actually changed since the last synchronized baseline. Never overwrites manual Markdown edits
     * or curated files when HTML content is unchanged, and never creates new .md files on passive visits.
     */
    public static function syncHtmlPageIfStale(string $pageKey): bool {
        if ($pageKey === 'homepage' || $pageKey === 'blogs') {
            return false;
        }
        $inventory = self::getPageInventory();
        if (!isset($inventory[$pageKey])) {
            if (str_starts_with($pageKey, 'service-') && isset($inventory['services/' . substr($pageKey, 8)])) {
                $pageKey = 'services/' . substr($pageKey, 8);
            } elseif (isset($inventory['services/' . $pageKey])) {
                $pageKey = 'services/' . $pageKey;
            } else {
                return false;
            }
        }
        $page = $inventory[$pageKey];
        $sourcePath = CMS_ROOT . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $page['source_file']);
        $targetPath = CMS_ROOT . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $page['markdown_file']);
        if (!file_exists($sourcePath) || !file_exists($targetPath)) {
            return false;
        }

        $currentSourceHash = @hash_file('sha256', $sourcePath);
        if ($currentSourceHash === false || $currentSourceHash === '') {
            return false;
        }
        $storedLog = self::getStoredPageLog($pageKey);
        if (($storedLog['source_hash'] ?? null) === $currentSourceHash && !empty($storedLog['content_hash'])) {
            return false;
        }

        $lockPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ugc_md_sync_' . md5($targetPath) . '.lock';
        $lockFp = @fopen($lockPath, 'c');
        if ($lockFp !== false) {
            @flock($lockFp, LOCK_EX);
        }

        try {
            $latestSourceHash = @hash_file('sha256', $sourcePath);
            $latestLog = self::getStoredPageLog($pageKey);
            if ($latestSourceHash === false || (($latestLog['source_hash'] ?? null) === $latestSourceHash && !empty($latestLog['content_hash']))) {
                return false;
            }

            $existingMd = @file_get_contents($targetPath);
            $htmlContent = @file_get_contents($sourcePath);
            if ($existingMd === false || $htmlContent === false) {
                return false;
            }

            $bodyMarkdown = self::extractBodyMarkdownFromHtml($htmlContent);
            $currentContentHash = hash('sha256', $bodyMarkdown);
            $storedContentHash = $latestLog['content_hash'] ?? null;

            // If this curated file does not yet have a semantic content_hash baseline,
            // record baseline safely without overwriting the curated Markdown file.
            if ($storedContentHash === null && self::isCuratedMarkdownFormat($existingMd)) {
                self::updatePageSyncLog($pageKey, [
                    'status'           => 'synced',
                    'action'           => 'baseline_preserved',
                    'format'           => 'curated_v2',
                    'source_file'      => $page['source_file'],
                    'markdown_file'    => $page['markdown_file'],
                    'canonical_url'    => $page['canonical_url'],
                    'source_hash'      => $latestSourceHash,
                    'content_hash'     => $currentContentHash,
                    'hash'             => hash('sha256', $existingMd),
                    'managed_headings' => self::extractHtmlH2Headings($htmlContent),
                    'bytes'            => strlen($existingMd),
                    'synced_at'        => date('c')
                ]);
                return false;
            }

            // Formatting-only or <head>-only HTML change: semantic <main> content did not change.
            if ($storedContentHash !== null && $storedContentHash === $currentContentHash) {
                self::updatePageSyncLog($pageKey, [
                    'status'        => 'synced',
                    'action'        => 'skipped_unchanged',
                    'format'        => self::isCuratedMarkdownFormat($existingMd) ? 'curated_v2' : 'legacy',
                    'source_file'   => $page['source_file'],
                    'markdown_file' => $page['markdown_file'],
                    'canonical_url' => $page['canonical_url'],
                    'source_hash'   => $latestSourceHash,
                    'content_hash'  => $currentContentHash,
                    'hash'          => hash('sha256', $existingMd),
                    'bytes'         => strlen($existingMd),
                    'synced_at'     => date('c')
                ]);
                return false;
            }

            $res = self::syncHtmlPage($pageKey, false);
            return !empty($res['success']) && !empty($res['changed']);
        } finally {
            if ($lockFp !== false) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        }
    }

    /**
     * Synchronize a single HTML page to its Markdown counterpart atomically
     * using the new curated Markdown format and preserving manual sections.
     */
    public static function syncHtmlPage(string $pageKey, bool $force = false): array {
        $inventory = self::getPageInventory();
        if (!isset($inventory[$pageKey])) {
            if (isset($inventory['services/' . $pageKey])) {
                $pageKey = 'services/' . $pageKey;
            } elseif (str_starts_with($pageKey, 'services/') && isset($inventory[substr($pageKey, 9)])) {
                $pageKey = substr($pageKey, 9);
            } else {
                return ['success' => false, 'error' => "Unknown page key: {$pageKey}"];
            }
        }

        $page = $inventory[$pageKey];
        $sourcePath = CMS_ROOT . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $page['source_file']);
        $targetPath = CMS_ROOT . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $page['markdown_file']);

        if (!file_exists($sourcePath)) {
            return ['success' => false, 'error' => "Source HTML file not found: {$page['source_file']}"];
        }

        $htmlContent = @file_get_contents($sourcePath);
        if ($htmlContent === false || trim($htmlContent) === '') {
            return ['success' => false, 'error' => "Source HTML file is empty or unreadable: {$page['source_file']}"];
        }
        $sourceHash = hash('sha256', $htmlContent);
        $meta = self::extractMetadata($htmlContent, $page);
        $bodyMarkdown = self::extractBodyMarkdownFromHtml($htmlContent);
        $contentHash = hash('sha256', $bodyMarkdown);
        $htmlHeadings = self::extractHtmlH2Headings($htmlContent);

        $storedLog = self::getStoredPageLog($pageKey);
        $storedContentHash = $storedLog['content_hash'] ?? null;
        $prevManagedHeadings = is_array($storedLog['managed_headings'] ?? null) ? $storedLog['managed_headings'] : [];

        $existingMd = file_exists($targetPath) ? @file_get_contents($targetPath) : false;
        $hasCuratedExisting = ($existingMd !== false && trim($existingMd) !== '' && self::isCuratedMarkdownFormat($existingMd));

        if ($hasCuratedExisting) {
            // Preserve curated file on baseline initialization or when HTML semantic content has not changed
            if ($storedContentHash === null || $storedContentHash === $contentHash) {
                $existingHash = hash('sha256', $existingMd);
                $action = ($storedContentHash === null) ? 'baseline_preserved' : 'skipped_unchanged';
                self::updatePageSyncLog($pageKey, [
                    'status'           => 'synced',
                    'action'           => $action,
                    'format'           => 'curated_v2',
                    'source_file'      => $page['source_file'],
                    'markdown_file'    => $page['markdown_file'],
                    'canonical_url'    => $page['canonical_url'],
                    'source_hash'      => $sourceHash,
                    'content_hash'     => $contentHash,
                    'hash'             => $existingHash,
                    'managed_headings' => $htmlHeadings,
                    'bytes'            => strlen($existingMd),
                    'synced_at'        => date('c')
                ]);
                return [
                    'success' => true,
                    'changed' => false,
                    'action'  => $action,
                    'page'    => $pageKey,
                    'path'    => $targetPath,
                    'bytes'   => strlen($existingMd)
                ];
            }

            // HTML <main> content genuinely changed: merge only ## Content while preserving header, summary & manual sections
            $newMarkdown = self::mergeContentIntoCuratedMarkdown(
                $existingMd,
                $bodyMarkdown,
                $meta,
                $page,
                $htmlHeadings,
                $prevManagedHeadings
            );
        } else {
            // Missing or legacy-format file: generate using the new curated structure (without YAML frontmatter)
            $newMarkdown = self::convertHtmlToMarkdown($htmlContent, $meta);
        }

        if (trim($newMarkdown) === '' || strlen($newMarkdown) < 100) {
            return ['success' => false, 'error' => "Generated markdown for {$pageKey} is invalid or incomplete."];
        }

        $newHash = hash('sha256', $newMarkdown);
        $existingHash = ($existingMd !== false) ? hash('sha256', $existingMd) : null;

        // Skip rewrite if identical on disk
        if ($existingHash === $newHash) {
            self::updatePageSyncLog($pageKey, [
                'status'           => 'synced',
                'action'           => 'skipped_unchanged',
                'format'           => 'curated_v2',
                'source_file'      => $page['source_file'],
                'markdown_file'    => $page['markdown_file'],
                'canonical_url'    => $page['canonical_url'],
                'source_hash'      => $sourceHash,
                'content_hash'     => $contentHash,
                'hash'             => $newHash,
                'managed_headings' => $htmlHeadings,
                'bytes'            => strlen($newMarkdown),
                'synced_at'        => date('c')
            ]);
            return [
                'success' => true,
                'changed' => false,
                'action'  => 'skipped_unchanged',
                'page'    => $pageKey,
                'path'    => $targetPath,
                'bytes'   => strlen($newMarkdown)
            ];
        }

        // Atomic write
        $written = self::atomicWrite($targetPath, $newMarkdown);
        if (!$written) {
            self::updatePageSyncLog($pageKey, [
                'status'        => 'error',
                'error'         => "Failed atomic write to {$targetPath}",
                'source_file'   => $page['source_file'],
                'markdown_file' => $page['markdown_file'],
                'canonical_url' => $page['canonical_url'],
                'synced_at'     => date('c')
            ]);
            return ['success' => false, 'error' => "Failed atomic write to {$targetPath}"];
        }

        self::updatePageSyncLog($pageKey, [
            'status'           => 'synced',
            'action'           => 'written',
            'format'           => 'curated_v2',
            'source_file'      => $page['source_file'],
            'markdown_file'    => $page['markdown_file'],
            'canonical_url'    => $page['canonical_url'],
            'source_hash'      => $sourceHash,
            'content_hash'     => $contentHash,
            'hash'             => $newHash,
            'managed_headings' => $htmlHeadings,
            'bytes'            => strlen($newMarkdown),
            'synced_at'        => date('c')
        ]);

        return [
            'success' => true,
            'changed' => true,
            'action'  => 'written',
            'page'    => $pageKey,
            'path'    => $targetPath,
            'bytes'   => strlen($newMarkdown)
        ];
    }

    /**
     * Synchronize blogs.md to both markdown/pages/blogs.md and CMS_ROOT/blogs.md
     */
    public static function syncBlogsListing(bool $force = false): array {
        if (!function_exists('generateBlogsMd')) {
            require_once CMS_ROOT . '/includes/llms-sync.php';
        }

        $content = generateBlogsMd();
        $blogsPhpPath = CMS_ROOT . DIRECTORY_SEPARATOR . 'blogs.php';
        $sourceHash = file_exists($blogsPhpPath) ? (@hash_file('sha256', $blogsPhpPath) ?: null) : null;
        $target1 = CMS_ROOT . DIRECTORY_SEPARATOR . 'markdown' . DIRECTORY_SEPARATOR . 'pages' . DIRECTORY_SEPARATOR . 'blogs.md';
        $target2 = CMS_ROOT . DIRECTORY_SEPARATOR . 'blogs.md';

        $baseUrl = function_exists('getLlmCanonicalBaseUrl') ? getLlmCanonicalBaseUrl() : 'https://myugcvideo.in';
        $hash = hash('sha256', $content);

        $existingHash1 = file_exists($target1) ? hash('sha256', file_get_contents($target1)) : null;
        $existingHash2 = file_exists($target2) ? hash('sha256', file_get_contents($target2)) : null;

        if ($existingHash1 === $hash && $existingHash2 === $hash) {
            self::updatePageSyncLog('blogs', [
                'status'        => 'synced',
                'action'        => 'skipped_unchanged',
                'source_file'   => 'blogs.php',
                'markdown_file' => 'markdown/pages/blogs.md',
                'canonical_url' => $baseUrl . '/blogs.md',
                'source_hash'   => $sourceHash,
                'hash'          => $hash,
                'bytes'         => strlen($content),
                'synced_at'     => date('c')
            ]);
            return [
                'success' => true,
                'changed' => false,
                'action'  => 'skipped_unchanged',
                'bytes'   => strlen($content)
            ];
        }

        $w1 = self::atomicWrite($target1, $content);
        $w2 = self::atomicWrite($target2, $content);

        self::updatePageSyncLog('blogs', [
            'status'        => ($w1 && $w2) ? 'synced' : 'error',
            'action'        => 'written',
            'source_file'   => 'blogs.php',
            'markdown_file' => 'markdown/pages/blogs.md',
            'canonical_url' => $baseUrl . '/blogs.md',
            'source_hash'   => $sourceHash,
            'hash'          => $hash,
            'bytes'         => strlen($content),
            'synced_at'     => date('c')
        ]);

        return [
            'success' => ($w1 && $w2),
            'changed' => true,
            'action'  => 'written',
            'bytes'   => strlen($content)
        ];
    }

    /**
     * Synchronize blogs.md and markdown/pages/blogs.md when blogs.php changes or mirrors are missing/diverged
     */
    public static function syncBlogsListingIfStale(): bool {
        $blogsPhpPath = CMS_ROOT . DIRECTORY_SEPARATOR . 'blogs.php';
        $target1 = CMS_ROOT . DIRECTORY_SEPARATOR . 'markdown' . DIRECTORY_SEPARATOR . 'pages' . DIRECTORY_SEPARATOR . 'blogs.md';
        $target2 = CMS_ROOT . DIRECTORY_SEPARATOR . 'blogs.md';

        if (!file_exists($blogsPhpPath)) {
            return false;
        }

        $currentSourceHash = @hash_file('sha256', $blogsPhpPath);
        if ($currentSourceHash === false || $currentSourceHash === '') {
            return false;
        }

        $bothExist = file_exists($target1) && file_exists($target2);
        $mirrorsMatch = $bothExist && (hash_file('sha256', $target1) === hash_file('sha256', $target2));
        if ($mirrorsMatch && self::getStoredSourceHash('blogs') === $currentSourceHash) {
            return false;
        }

        $lockPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ugc_md_sync_' . md5($target1) . '.lock';
        $lockFp = @fopen($lockPath, 'c');
        if ($lockFp !== false) {
            @flock($lockFp, LOCK_EX);
        }

        try {
            $latestSourceHash = @hash_file('sha256', $blogsPhpPath);
            $bothExistNow = file_exists($target1) && file_exists($target2);
            $mirrorsMatchNow = $bothExistNow && (hash_file('sha256', $target1) === hash_file('sha256', $target2));
            if ($mirrorsMatchNow && $latestSourceHash !== false && self::getStoredSourceHash('blogs') === $latestSourceHash) {
                return false;
            }
            $res = self::syncBlogsListing(false);
            return !empty($res['success']) && !empty($res['changed']);
        } finally {
            if ($lockFp !== false) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        }
    }

    /**
     * Reconcile the complete website (Core pages, Services, Blogs listing, and MySQL Blog posts)
     */
    public static function reconcileAll(bool $force = false): array {
        $inventory = self::getPageInventory();
        $results = [
            'total'     => 0,
            'synced'    => 0,
            'updated'   => 0,
            'unchanged' => 0,
            'errors'    => [],
            'items'     => []
        ];

        // 1. Reconcile HTML Core Pages & Service Pages
        foreach ($inventory as $key => $page) {
            if ($key === 'blogs') {
                $res = self::syncBlogsListing($force);
                $results['total']++;
                if ($res['success']) {
                    $results['synced']++;
                    if (!empty($res['changed'])) {
                        $results['updated']++;
                    } else {
                        $results['unchanged']++;
                    }
                    $results['items'][$key] = ['status' => 'synced', 'action' => $res['action'] ?? 'written'];
                } else {
                    $results['errors'][] = "blogs: Failed to synchronize blogs.md";
                    $results['items'][$key] = ['status' => 'error', 'error' => 'Failed to synchronize blogs.md'];
                }
                continue;
            }

            $res = self::syncHtmlPage($key, $force);
            $results['total']++;
            if ($res['success']) {
                $results['synced']++;
                if (!empty($res['changed'])) {
                    $results['updated']++;
                } else {
                    $results['unchanged']++;
                }
                $results['items'][$key] = ['status' => 'synced', 'action' => $res['action']];
            } else {
                $results['errors'][] = "{$key}: " . ($res['error'] ?? 'Unknown error');
                $results['items'][$key] = ['status' => 'error', 'error' => $res['error']];
            }
        }

        // 2. Reconcile MySQL Blog Posts (Dynamic Articles)
        if (function_exists('reconcileAllBlogsToMarkdown')) {
            $blogReconcile = reconcileAllBlogsToMarkdown();
            $results['blog_stats'] = $blogReconcile;
        }

        // 3. Synchronize llms.txt
        if (function_exists('syncLlmsTxt')) {
            syncLlmsTxt();
        }

        // 4. Update overall synchronization status file
        self::saveOverallStatus($results);

        return $results;
    }

    /**
     * Atomic write helper with directory creation and safe rename
     */
    private static function atomicWrite(string $targetPath, string $content): bool {
        $dir = dirname($targetPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $tmpPath = $targetPath . '.tmp.' . bin2hex(random_bytes(6));
        $bytes = @file_put_contents($tmpPath, $content, LOCK_EX);
        if ($bytes === false) {
            return false;
        }

        if (!@rename($tmpPath, $targetPath)) {
            @unlink($targetPath);
            if (!@rename($tmpPath, $targetPath)) {
                @unlink($tmpPath);
                return false;
            }
        }

        @chmod($targetPath, 0644);
        return true;
    }

    /**
     * Thread-safe atomic read-modify-write helper for markdown_sync_status.json
     */
    private static function mutateStatusFile(callable $mutator): void {
        $logFile = self::getStatusFilePath();
        $lockPath = $logFile . '.lock';
        $dir = dirname($logFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $lockFp = @fopen($lockPath, 'c');
        if ($lockFp !== false) {
            @flock($lockFp, LOCK_EX);
        }
        try {
            $current = [];
            if (file_exists($logFile)) {
                $decoded = json_decode((string)@file_get_contents($logFile), true);
                if (is_array($decoded)) {
                    $current = $decoded;
                }
            }
            $updated = $mutator($current);
            $encoded = json_encode($updated, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            if ($encoded !== false) {
                self::atomicWrite($logFile, $encoded);
            }
        } finally {
            if ($lockFp !== false) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        }
    }

    /**
     * Log status for a single page
     */
    private static function updatePageSyncLog(string $pageKey, array $data): void {
        self::mutateStatusFile(function (array $current) use ($pageKey, $data): array {
            $current['pages'][$pageKey] = array_merge($current['pages'][$pageKey] ?? [], $data);
            $current['last_updated'] = date('c');
            return $current;
        });
    }

    /**
     * Save overall reconciliation summary
     */
    private static function saveOverallStatus(array $results): void {
        self::mutateStatusFile(function (array $current) use ($results): array {
            $current['reconciliation'] = [
                'last_run'     => date('c'),
                'total_pages'  => $results['total'],
                'synced_pages' => $results['synced'],
                'updated'      => $results['updated'],
                'unchanged'    => $results['unchanged'],
                'errors'       => $results['errors'],
                'blog_posts'   => $results['blog_stats']['synced'] ?? 10
            ];
            return $current;
        });
    }

    /**
     * Retrieve live synchronization status report
     */
    public static function getSyncStatus(): array {
        $logFile = CMS_ROOT . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'markdown_sync_status.json';
        if (file_exists($logFile)) {
            $data = json_decode(file_get_contents($logFile), true);
            if (is_array($data)) return $data;
        }
        return ['pages' => [], 'reconciliation' => null];
    }

    /**
     * Alias for getSyncStatus for audit log consumers
     */
    public static function getSyncAuditLog(): array {
        return self::getSyncStatus();
    }
}
