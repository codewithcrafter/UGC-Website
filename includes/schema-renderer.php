<?php
/**
 * MY UGC VIDEO — Centralized Schema Renderer & Manager Helper
 * 
 * Manages static page schemas, global blog templates, individual overrides,
 * server-side schema validation, duplicate prevention, and frontend JSON-LD rendering.
 */

if (!defined('CMS_ROOT')) {
    define('CMS_ROOT', dirname(__DIR__));
}
require_once CMS_ROOT . '/config/config.php';

/**
 * Supported Schema.org Types in the Manager
 */
function getSupportedSchemaTypes(): array {
    return [
        'Organization'        => 'Organization (Corporate & Brand Identity)',
        'ProfessionalService' => 'ProfessionalService (Agency / Local Service)',
        'WebPage'             => 'WebPage (Standard Webpage)',
        'AboutPage'           => 'AboutPage (About Us Page)',
        'ContactPage'         => 'ContactPage (Contact Us Page)',
        'CollectionPage'      => 'CollectionPage (Blog / Content Directory)',
        'Service'             => 'Service (Individual Service Offering)',
        'VideoObject'         => 'VideoObject (Hero / Showcase Video)',
        'BreadcrumbList'      => 'BreadcrumbList (Hierarchical Navigation)',
        'FAQPage'             => 'FAQPage (Frequently Asked Questions)',
        'Review'              => 'Review (Customer Testimonial / Review)',
        'BlogPosting'         => 'BlogPosting (Blog Article & Thought Leadership)',
        'Article'             => 'Article (General News & Editorial)',
        'Custom'              => 'Custom Schema (Freeform Custom JSON-LD / Upload)'
    ];
}

/**
 * Baseline JSON-LD templates for supported Schema types
 */
function getDefaultSchemaTemplate(string $type): string {
    $baseUrl = function_exists('getLlmCanonicalBaseUrl') ? getLlmCanonicalBaseUrl() : 'https://myugcvideo.in';
    $templates = [
        'Organization' => getApprovedDefaultOrganizationSchema(),
        'ProfessionalService' => [
            '@context' => 'https://schema.org',
            '@type' => 'ProfessionalService',
            'name' => 'MY UGC VIDEO',
            'url' => $baseUrl . '/',
            'logo' => $baseUrl . '/images/hero/hero-ugc-production.jpg',
            'image' => $baseUrl . '/images/hero/hero-ugc-production.jpg',
            'description' => 'Premium UGC video production agency specializing in creator-led video advertising.',
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => 'Delhi',
                'addressRegion' => 'DL',
                'addressCountry' => 'IN'
            ],
            'priceRange' => '$$'
        ],
        'WebSite' => [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'MY UGC VIDEO',
            'url' => $baseUrl . '/',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $baseUrl . '/blogs.php?search={search_term_string}',
                'query-input' => 'required name=search_term_string'
            ]
        ],
        'WebPage' => [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => 'MY UGC VIDEO',
            'url' => $baseUrl . '/',
            'description' => 'Performance UGC video production, creator sourcing, and high-impact social advertising.'
        ],
        'VideoObject' => [
            '@context' => 'https://schema.org',
            '@type' => 'VideoObject',
            'name' => 'Creator-Led Video Production — UGC Video Showcase',
            'description' => 'Watch our creator-led video production preview showcasing authentic 9:16 vertical UGC video content crafted for direct-to-consumer brand campaigns.',
            'thumbnailUrl' => [
                $baseUrl . '/images/hero/hero-ugc-production.jpg'
            ],
            'uploadDate' => '2026-01-01T00:00:00+05:30',
            'contentUrl' => $baseUrl . '/images/hero/hero-ugc-production.jpg',
            'embedUrl' => $baseUrl . '/#video-showcase'
        ],
        'Review' => [
            '@context' => 'https://schema.org',
            '@type' => 'Review',
            'itemReviewed' => [
                '@type' => 'Organization',
                'name' => 'MY UGC VIDEO'
            ],
            'author' => [
                '@type' => 'Person',
                'name' => 'Verified Client'
            ],
            'reviewRating' => [
                '@type' => 'Rating',
                'ratingValue' => '5',
                'bestRating' => '5'
            ],
            'reviewBody' => 'Exceptional performance UGC video production delivered on-brief.'
        ],
        'AboutPage' => [
            '@context' => 'https://schema.org',
            '@type' => 'AboutPage',
            '@id' => $baseUrl . '/about#aboutpage',
            'name' => 'About MY UGC VIDEO',
            'url' => $baseUrl . '/about',
            'description' => 'Discover MY UGC VIDEO — a premier platform bridging ambitious brands and authentic content creators to craft engaging, high-performing creator-led video content.'
        ],
        'ContactPage' => [
            '@context' => 'https://schema.org',
            '@type' => 'ContactPage',
            'name' => 'Contact MY UGC VIDEO',
            'url' => $baseUrl . '/contact.html',
            'description' => 'Get in touch with our creative production team for bespoke UGC video campaigns.'
        ],
        'Service' => [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => 'UGC Video Production Service',
            'serviceType' => 'UGC Video Marketing & Creation',
            'areaServed' => 'Global',
            'description' => 'End-to-end user-generated content video creation, actor sourcing, scripting, and post-production.'
        ],
        'Article' => [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => 'Article Headline',
            'description' => 'Summary of editorial article.',
            'author' => [
                '@type' => 'Organization',
                'name' => 'MY UGC VIDEO Editorial Team'
            ],
            'datePublished' => date('c')
        ],
        'BlogPosting' => [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            '@id' => $baseUrl . '/blog/example-post#article',
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $baseUrl . '/blog/example-post'
            ],
            'headline' => 'Blog Post Headline',
            'description' => 'Detailed summary of the blog post.',
            'url' => $baseUrl . '/blog/example-post',
            'inLanguage' => 'en-IN',
            'author' => [
                '@type' => 'Person',
                'name' => 'MY UGC VIDEO Editorial Team'
            ],
            'datePublished' => date('c'),
            'image' => $baseUrl . '/images/blogs/blog-1.jpg'
        ],
        'BreadcrumbList' => [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Home',
                    'item' => $baseUrl . '/'
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => 'Services',
                    'item' => $baseUrl . '/services'
                ]
            ]
        ],
        'CollectionPage' => [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => 'UGC Video Production Services',
            'url' => $baseUrl . '/services',
            'description' => 'Browse our full portfolio of UGC video production services for DTC and e-commerce brands.'
        ],
        'FAQPage' => [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => [
                [
                    '@type' => 'Question',
                    'name' => 'What is User Generated Content (UGC) video production?',
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => 'UGC video production creates authentic, creator-led product demonstrations, reviews, and unboxings specifically optimized for digital marketing campaigns and short-form social feeds.'
                    ]
                ]
            ]
        ],
        'Custom' => [
            '@context' => 'https://schema.org',
            '@type' => 'Thing',
            'name' => 'Custom Schema Entity',
            'description' => 'Custom structured data payload'
        ]
    ];

    $data = $templates[$type] ?? [
        '@context' => 'https://schema.org',
        '@type' => $type
    ];

    return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}

/**
 * Discover all project static pages dynamically (including individual service pages)
 */
function getManagedStaticPages(): array {
    $pages = [
        'homepage'     => ['title' => 'Homepage', 'file' => 'index.html', 'category' => 'Core Pages'],
        'about'        => ['title' => 'About Us', 'file' => 'about.html', 'category' => 'Core Pages'],
        'services'     => ['title' => 'Services Directory', 'file' => 'services.html', 'category' => 'Core Pages'],
        'contact'      => ['title' => 'Contact Us', 'file' => 'contact.html', 'category' => 'Core Pages'],
        'blog-listing' => ['title' => 'Blog Listing', 'file' => 'blogs.php', 'category' => 'Core Pages']
    ];

    // Dynamically discover all service pages in services/ directory
    $servicesDir = CMS_ROOT . DIRECTORY_SEPARATOR . 'services';
    if (is_dir($servicesDir)) {
        $files = scandir($servicesDir);
        foreach ($files as $f) {
            if (str_ends_with(strtolower($f), '.html')) {
                $slug = basename($f, '.html');
                $cleanTitle = ucwords(str_replace(['-', '_'], ' ', str_replace('-company', '', $slug)));
                $pages['service-' . $slug] = [
                    'title'    => $cleanTitle . ' Service',
                    'file'     => 'services/' . $f,
                    'category' => 'Individual Service Pages',
                    'service_slug' => $slug
                ];
            }
        }
    }

    return $pages;
}

/**
 * Complete website manageable pages inventory:
 * Core Pages (5), Service Pages (9), and All Published Blog Articles (10).
 */
function getAllWebsiteManageablePages(): array {
    $staticPages = getManagedStaticPages();
    $canonicalBase = function_exists('getLlmCanonicalBaseUrl') ? getLlmCanonicalBaseUrl() : 'https://myugcvideo.in';
    $pages = [];

    foreach ($staticPages as $key => $meta) {
        $canonicalPath = ($key === 'homepage') ? '/' : (($key === 'blog-listing') ? '/blogs' : '/' . cleanPublicPath($meta['file']));
        $pages[$key] = [
            'title'        => $meta['title'],
            'file'         => $meta['file'],
            'category'     => $meta['category'] ?? ($key === 'homepage' || $key === 'about' || $key === 'contact' || $key === 'services' || $key === 'blog-listing' ? 'Core Pages' : 'Individual Service Pages'),
            'url'          => $canonicalPath,
            'canonical_url'=> $canonicalBase . $canonicalPath,
            'is_static'    => true
        ];
    }

    // Add all blog posts from database
    try {
        $db = getDb();
        $stmt = $db->query("SELECT id, title, slug, status, schema_type, custom_schema, faqs_json, published_at, updated_at FROM blog_posts ORDER BY id DESC");
        while ($p = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $slug = $p['slug'] ?: (function_exists('slugify') ? slugify($p['title']) : strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $p['title']), '-')));
            $key = 'blog-' . $slug;
            $pages[$key] = [
                'title'        => $p['title'],
                'file'         => 'blog.php?slug=' . $slug,
                'category'     => 'Blog Articles',
                'url'          => '/blog/' . $slug,
                'canonical_url'=> $canonicalBase . '/blog/' . $slug,
                'blog_slug'    => $slug,
                'post_id'      => (int)$p['id'],
                'post_status'  => $p['status'],
                'schema_type'  => $p['schema_type'] ?? 'recommended',
                'custom_schema'=> $p['custom_schema'] ?? '',
                'faqs_json'    => $p['faqs_json'] ?? '[]',
                'published_at' => $p['published_at'] ?? null,
                'updated_at'   => $p['updated_at'] ?? null,
                'is_static'    => false
            ];
        }
    } catch (Throwable $e) {
        error_log("Error fetching blog posts for manageable pages: " . $e->getMessage());
    }

    return $pages;
}

/**
 * Fetch a setting from schema_settings
 */
function getSchemaSetting(string $key, $default = null) {
    try {
        $db = getDb();
        $stmt = $db->prepare("SELECT `setting_value` FROM `schema_settings` WHERE `setting_key` = :k LIMIT 1");
        $stmt->execute([':k' => $key]);
        $val = $stmt->fetchColumn();
        return ($val !== false) ? $val : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

/**
 * Save a setting in schema_settings
 */
function setSchemaSetting(string $key, $value): bool {
    try {
        $db = getDb();
        $stmt = $db->prepare("INSERT INTO `schema_settings` (`setting_key`, `setting_value`) 
                              VALUES (:k, :v) 
                              ON DUPLICATE KEY UPDATE `setting_value` = :v2");
        return $stmt->execute([':k' => $key, ':v' => $value, ':v2' => $value]);
    } catch (Throwable $e) {
        error_log("Schema Manager: Error saving setting {$key}: " . $e->getMessage());
        return false;
    }
}

/**
 * Strict Server-Side JSON-LD & Schema.org Validator
 */
function validateSchemaJsonLd(string $jsonString): array {
    $trimmed = trim($jsonString);
    if ($trimmed === '') {
        return [
            'valid' => false,
            'errors' => ['JSON payload cannot be empty.'],
            'warnings' => []
        ];
    }

    $decoded = json_decode($trimmed, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return [
            'valid' => false,
            'errors' => ['JSON Syntax Error: ' . json_last_error_msg()],
            'warnings' => []
        ];
    }

    if (!is_array($decoded)) {
        return [
            'valid' => false,
            'errors' => ['Root element must be a valid JSON Object.'],
            'warnings' => []
        ];
    }

    $errors = [];
    $warnings = [];

    // Validate @context
    $context = $decoded['@context'] ?? '';
    if (empty($context)) {
        $errors[] = 'Missing standard Schema.org context property: "@context": "https://schema.org".';
    } elseif (!str_contains((string)$context, 'schema.org')) {
        $errors[] = 'Invalid @context property. Must declare https://schema.org.';
    }

    // Validate @type or @graph (supports string @type, array @type, or @graph)
    $type = $decoded['@type'] ?? '';
    $hasGraph = isset($decoded['@graph']) && is_array($decoded['@graph']);

    if (empty($type) && !$hasGraph) {
        $errors[] = 'Missing "@type" declaration or "@graph" array.';
    }

    if ($hasGraph && empty($decoded['@graph'])) {
        $errors[] = '"@graph" array cannot be empty.';
    }

    // Warn (never block) on non-standard root @type; allow any valid Schema.org property
    $primaryTypes = is_array($type) ? $type : ($type !== '' ? [$type] : []);
    if (!empty($primaryTypes)) {
        $supportedTypes = array_keys(getSupportedSchemaTypes());
        foreach ($primaryTypes as $pt) {
            if (is_string($pt) && !in_array($pt, $supportedTypes, true)) {
                $warnings[] = "Schema type '{$pt}' is not in the standard recommended list. Ensure it conforms to Schema.org standards.";
            }
        }

        if (array_intersect($primaryTypes, ['BlogPosting', 'Article'])) {
            if (empty($decoded['headline'])) $warnings[] = 'Recommended property "headline" is missing for BlogPosting/Article.';
            if (empty($decoded['author'])) $warnings[] = 'Recommended property "author" is missing.';
            if (empty($decoded['datePublished'])) $warnings[] = 'Recommended property "datePublished" is missing.';
        } elseif (array_intersect($primaryTypes, ['Organization', 'ProfessionalService'])) {
            if (empty($decoded['name'])) $errors[] = "Missing required property 'name' for " . implode('/', $primaryTypes) . ".";
            if (empty($decoded['url'])) $warnings[] = 'Recommended property "url" is missing.';
        }
    }

    return [
        'valid' => empty($errors),
        'errors' => $errors,
        'warnings' => $warnings,
        'data' => $decoded
    ];
}

/**
 * Fetch all published schemas for a given static page
 */
function getPublishedPageSchemas(string $pageKey): array {
    try {
        $db = getDb();
        $stmt = $db->prepare("SELECT * FROM `page_schemas` WHERE `page_key` = :pk AND `status` = 'published' ORDER BY `id` ASC");
        $stmt->execute([':pk' => $pageKey]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log("Schema Manager: Error fetching page schemas: " . $e->getMessage());
        return [];
    }
}

/**
 * Resolve BlogPosting Schema for a blog post based on priority rules:
 * 1. If individual custom override is enabled and valid, use it.
 * 2. Otherwise, if automatic schema is enabled globally, use the active global template.
 * 3. If schema is disabled globally or for that blog, return null.
 * 4. Draft articles return null.
 */
function resolveBlogPostingSchema(array $post, array $faqs = []): ?array {
    // Critical: Drafts NEVER output public schema
    if (($post['status'] ?? 'draft') !== 'published') {
        return null;
    }

    // PRIORITY RULE 1: If Global Blog Schema is OFF, no blog BlogPosting schema is publicly output
    $autoEnabled = (string)getSchemaSetting('auto_blog_schema_enabled', '1');
    if ($autoEnabled !== '1') {
        return null;
    }

    $postId = (int)($post['id'] ?? 0);
    $db = getDb();

    // Check Individual Blog Schema Override
    if ($postId > 0) {
        try {
            $stmt = $db->prepare("SELECT * FROM `blog_schema_overrides` WHERE `post_id` = :id LIMIT 1");
            $stmt->execute([':id' => $postId]);
            $override = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($override) {
                // PRIORITY RULE 3: If explicitly disabled for this blog
                if ((int)$override['schema_disabled'] === 1) {
                    return null;
                }

                // PRIORITY RULE 2: If override is enabled and published
                if ((int)$override['override_enabled'] === 1) {
                    // Draft custom overrides must not be publicly exposed
                    if (($override['status'] ?? 'draft') !== 'published') {
                        return null;
                    }
                    if (!empty($override['custom_schema'])) {
                        $val = validateSchemaJsonLd($override['custom_schema']);
                        if ($val['valid']) {
                            return $val['data'];
                        }
                    }
                    return null;
                }
            }
        } catch (Throwable $e) {
            error_log("Schema Manager: Error checking blog override: " . $e->getMessage());
        }
    }

    // PRIORITY RULE 4: Inherit Active Global BlogPosting Template
    $globalStatus = (string)getSchemaSetting('global_template_status', 'published');
    if ($globalStatus !== 'published') {
        return null;
    }
    $globalTemplateJson = getSchemaSetting('global_blog_template');
    if (!empty($globalTemplateJson)) {
        $cleanSlug = $post['slug'] ?: slugify($post['title']);
        $canonicalBase = function_exists('getLlmCanonicalBaseUrl') ? getLlmCanonicalBaseUrl() : 'https://myugcvideo.in';
        
        $canonicalUrl = (!empty($post['canonical_url']) && !str_contains($post['canonical_url'], 'example.com') && !str_ends_with($post['canonical_url'], '.html') && !str_contains($post['canonical_url'], 'blog.php'))
            ? $post['canonical_url']
            : $canonicalBase . '/blog/' . urlencode($cleanSlug);

        $featuredImg = !empty($post['featured_image'])
            ? (str_starts_with($post['featured_image'], 'http') ? $post['featured_image'] : $canonicalBase . '/' . ltrim($post['featured_image'], '/'))
            : $canonicalBase . '/images/blogs/blog-1.jpg';

        $desc = !empty($post['meta_description']) ? trim($post['meta_description']) : (!empty($post['excerpt']) ? trim($post['excerpt']) : trim($post['title']));
        $author = !empty($post['author_name']) ? trim($post['author_name']) : 'MY UGC VIDEO Editorial Team';
        $role = !empty($post['author_role']) ? trim($post['author_role']) : 'UGC Creative Studio';
        $pubDate = !empty($post['published_at']) ? date('c', strtotime($post['published_at'])) : date('c');
        $modDate = !empty($post['updated_at']) ? date('c', strtotime($post['updated_at'])) : $pubDate;

        $replacements = [
            '{{canonical_url}}'  => $canonicalUrl,
            '{{title}}'          => addcslashes($post['title'], '"\\/'),
            '{{description}}'    => addcslashes($desc, '"\\/'),
            '{{featured_image}}' => $featuredImg,
            '{{author_name}}'    => addcslashes($author, '"\\/'),
            '{{author_role}}'    => addcslashes($role, '"\\/'),
            '{{published_at}}'   => $pubDate,
            '{{updated_at}}'     => $modDate
        ];

        $compiled = str_replace(array_keys($replacements), array_values($replacements), $globalTemplateJson);
        $val = validateSchemaJsonLd($compiled);
        if ($val['valid']) {
            return $val['data'];
        }
    }

    // Fallback to standard BlogPosting schema function if template is unavailable
    if (function_exists('generateBlogPostSchema')) {
        return generateBlogPostSchema($post);
    }

    return null;
}

/**
 * Normalize custom uploaded blog JSON-LD:
 * - Validates JSON syntax & basic Schema.org structure
 * - Recursively strips forbidden 'provider' and 'publisher' at every depth
 * - Merges/deduplicates Organization with central_organization_schema & blog canonical url
 * - Ensures centralized Organization appears exactly once even if omitted in upload
 * - Preserves all unrelated custom properties and entity types
 */
function normalizeUploadedBlogSchema(string $rawJson, array $post): ?array {
    $trimmed = trim($rawJson);
    if ($trimmed === '') {
        return null;
    }

    $decoded = json_decode($trimmed, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        return null;
    }

    // Must declare a valid Schema.org @type or @graph
    $hasType = !empty($decoded['@type']);
    $hasGraph = isset($decoded['@graph']) && is_array($decoded['@graph']);
    if (!$hasType && !$hasGraph) {
        return null;
    }
    if (!empty($decoded['@context']) && !str_contains((string)$decoded['@context'], 'schema.org')) {
        return null;
    }

    // Recursively strip forbidden properties at all depths
    $decoded = stripForbiddenSchemaPropertiesRecursive($decoded);

    $cleanSlug = !empty($post['slug']) ? (string)$post['slug'] : (function_exists('slugify') ? slugify((string)($post['title'] ?? '')) : '');
    $pageKey = 'blog-' . $cleanSlug;
    $canonicalBase = function_exists('getLlmCanonicalBaseUrl') ? rtrim(getLlmCanonicalBaseUrl(), '/') : 'https://myugcvideo.in';
    $blogUrl = $canonicalBase . '/blog/' . urlencode($cleanSlug);

    $rawItems = [];
    if (isset($decoded['@graph']) && is_array($decoded['@graph'])) {
        foreach ($decoded['@graph'] as $gItem) {
            if (is_array($gItem)) {
                $rawItems[] = $gItem;
            }
        }
    } else {
        $single = $decoded;
        unset($single['@context']);
        $rawItems[] = $single;
    }

    $cleanGraph = [];
    $hasOrganization = false;

    foreach ($rawItems as $item) {
        $item = normalizeSchemaEntity($item, $pageKey);
        unset($item['@context']);

        $type = $item['@type'] ?? '';
        $types = is_array($type) ? $type : [$type];

        if (in_array('Organization', $types, true)) {
            if ($hasOrganization) {
                continue; // Deduplicate multiple Organization entities
            }
            $orgEntity = mergeOrganizationWithCentral(array_merge($item, ['url' => $blogUrl]), $pageKey);
            unset($orgEntity['@context']);
            $cleanGraph[] = $orgEntity;
            $hasOrganization = true;
        } else {
            $cleanGraph[] = $item;
        }
    }

    if (!$hasOrganization) {
        $orgEntity = mergeOrganizationWithCentral(['url' => $blogUrl], $pageKey);
        unset($orgEntity['@context']);
        array_unshift($cleanGraph, $orgEntity);
    }

    return [
        '@context' => 'https://schema.org',
        '@graph'   => $cleanGraph
    ];
}

/**
 * Centralized Full Graph Generator for blog.php
 * Strictly prevents duplicate schema objects (Organization, Breadcrumbs, BlogPosting, FAQPage)
 */
function renderCentralizedBlogSchema(array $post, array $faqs = []): ?array {
    // Draft articles must NEVER expose public schema
    if (($post['status'] ?? 'draft') !== 'published') {
        return null;
    }

    // Priority: If post itself has an uploaded custom schema (Option B in Blog Create/Edit)
    if (($post['schema_type'] ?? '') === 'upload' && !empty($post['custom_schema'])) {
        $normalizedUpload = normalizeUploadedBlogSchema((string)$post['custom_schema'], $post);
        if ($normalizedUpload !== null) {
            return $normalizedUpload;
        }
    }

    $canonicalBase = function_exists('getLlmCanonicalBaseUrl') ? getLlmCanonicalBaseUrl() : 'https://myugcvideo.in';
    $cleanSlug = $post['slug'] ?: slugify($post['title']);
    $canonical = $canonicalBase . '/blog/' . urlencode($cleanSlug);

    $graph = [];

    // Fetch any saved/custom page-level schemas from page_schemas table
    $customSchemasByType = [];
    $otherCustomSchemas = [];
    try {
        $db = getDb();
        $customStmt = $db->prepare("SELECT `schema_type`, `schema_data` FROM `page_schemas` WHERE (`page_key` = :pk1 OR `page_key` = :pk2) AND `status` = 'published'");
        $customStmt->execute([':pk1' => 'blog-' . $cleanSlug, ':pk2' => 'blog:' . $cleanSlug]);
        $customRows = $customStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($customRows as $crow) {
            $cdata = json_decode($crow['schema_data'], true);
            if ($cdata && is_array($cdata)) {
                if (isset($cdata['@graph']) && is_array($cdata['@graph'])) {
                    foreach ($cdata['@graph'] as $gItem) {
                        $t = $gItem['@type'] ?? '';
                        if (in_array($t, ['Organization', 'BreadcrumbList', 'BlogPosting'], true)) {
                            $customSchemasByType[$t] = $gItem;
                        } else {
                            $otherCustomSchemas[] = $gItem;
                        }
                    }
                } else {
                    unset($cdata['@context']);
                    $t = $crow['schema_type'] ?: ($cdata['@type'] ?? '');
                    if (in_array($t, ['Organization', 'BreadcrumbList', 'BlogPosting'], true)) {
                        $customSchemasByType[$t] = $cdata;
                    } else {
                        $otherCustomSchemas[] = $cdata;
                    }
                }
            }
        }
    } catch (Throwable $e) {}

    // 1. Organization Schema (Always uses central published Organization configuration)
    $orgEntity = getCentralizedOrganizationSchema();
    unset($orgEntity['@context']);
    $graph[] = $orgEntity;

    // 2. Breadcrumbs Schema (Custom override from page_schemas or Canonical breadcrumbs)
    if (!empty($customSchemasByType['BreadcrumbList'])) {
        $graph[] = $customSchemasByType['BreadcrumbList'];
    } else {
        $homeUrl = rtrim($canonicalBase, '/');
        $breadcrumbs = [
            ["@type" => "ListItem", "position" => 1, "name" => "Home", "item" => $homeUrl . "/"],
            ["@type" => "ListItem", "position" => 2, "name" => "Blogs", "item" => $canonicalBase . "/blogs"],
            ["@type" => "ListItem", "position" => 3, "name" => (string)$post['title'], "item" => $canonical],
        ];

        $graph[] = [
            "@type" => "BreadcrumbList",
            "@id"   => $canonical . "#breadcrumb",
            "itemListElement" => $breadcrumbs
        ];
    }

    // 3. Unified Approved Single Blog BlogPosting Schema (#article + nested mainEntityOfPage WebPage)
    if (!empty($customSchemasByType['BlogPosting']) && is_array($customSchemasByType['BlogPosting']['mainEntityOfPage'] ?? null) && ($customSchemasByType['BlogPosting']['mainEntityOfPage']['@type'] ?? '') === 'WebPage' && ($customSchemasByType['BlogPosting']['inLanguage'] ?? '') === 'en-IN') {
        $graph[] = $customSchemasByType['BlogPosting'];
    } else {
        $bpBlock = buildApprovedSingleBlogPostingSchema($cleanSlug, $post);
        if ($bpBlock) {
            unset($bpBlock['@context']);
            $graph[] = $bpBlock;
        }
    }

    // 4. FAQPage Schema (Only if valid visible FAQs exist)
    $validFaqs = array_filter($faqs, fn($f) => !empty(trim($f['question'] ?? '')) && !empty(trim($f['answer'] ?? '')));
    if (!empty($validFaqs)) {
        $graph[] = [
            "@type" => "FAQPage",
            "@id"   => $canonical . "#faq",
            "mainEntity" => array_values(array_map(fn($f) => [
                "@type" => "Question",
                "name"  => trim($f['question']),
                "acceptedAnswer" => [
                    "@type" => "Answer",
                    "text"  => trim($f['answer'])
                ]
            ], $validFaqs))
        ];
    }

    // 5. Append any Other Page-Level Schemas from page_schemas table
    foreach ($otherCustomSchemas as $other) {
        $graph[] = $other;
    }

    return [
        "@context" => "https://schema.org",
        "@graph"   => $graph
    ];
}

/**
 * Render all published schemas for a page as individual <script type="application/ld+json"> blocks.
 * Supports Homepage, About, Contact, Services, Service Detail pages, Blog Listing, and Blog Detail pages.
 *
 * @param string $pageKey The unique page key (e.g. 'homepage', 'about', 'service-ugc-video-ads-company', 'blog-listing', 'blog-xyz')
 * @return string HTML containing separate <script type="application/ld+json"> blocks
 */
/**
 * Retrieve saved Blog Schema Builder state for a blog post ID (stored in schema_settings).
 */
function getBlogSchemaBuilderState(int $postId): ?array {
    if ($postId <= 0) return null;
    $raw = getSchemaSetting('blog_schema_builder_' . $postId, null);
    if (!is_string($raw) || trim($raw) === '') {
        return null;
    }
    $dec = json_decode($raw, true);
    if (!is_array($dec) || !isset($dec['selected_types']) || !is_array($dec['selected_types'])) {
        return null;
    }
    return $dec;
}

/**
 * Persist Blog Schema Builder state (selected types, mode, and per-type custom JSON edits)
 * without duplicating full Central Organization data unless explicitly customized.
 */
function saveBlogSchemaBuilderState(int $postId, string $rawStateJson, string $schemaMode = 'recommended'): bool {
    if ($postId <= 0) return false;
    $dec = json_decode($rawStateJson, true);
    if (!is_array($dec)) {
        return false;
    }
    $allowedTypes = ['Organization', 'BreadcrumbList', 'BlogPosting', 'FAQPage', 'Custom'];
    $selected = [];
    foreach (($dec['selected_types'] ?? []) as $t) {
        if (is_string($t) && in_array($t, $allowedTypes, true) && !in_array($t, $selected, true)) {
            $selected[] = $t;
        }
    }
    $editors = [];
    $customFlags = [];
    foreach ($selected as $t) {
        $isCustom = !empty($dec['custom_flags'][$t]);
        $customFlags[$t] = $isCustom;
        // Never duplicate full Central Organization data unless the user explicitly customized it for this blog
        if ($t === 'Organization' && !$isCustom) {
            continue;
        }
        $edVal = trim((string)($dec['editors'][$t] ?? ''));
        if ($edVal !== '' && $isCustom) {
            $editors[$t] = $edVal;
        }
    }
    $payload = [
        'mode' => ($schemaMode === 'upload') ? 'upload' : 'recommended',
        'selected_types' => $selected,
        'custom_flags' => $customFlags,
        'editors' => $editors,
        'updated_at' => date('c'),
    ];
    return setSchemaSetting('blog_schema_builder_' . $postId, json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}

/**
 * Build a single schema entity for a blog post by type using centralized approved generators.
 */
function buildBlogBuilderSchemaForType(string $type, array $post, array $faqs = []): ?array {
    $canonicalBase = function_exists('getLlmCanonicalBaseUrl') ? rtrim(getLlmCanonicalBaseUrl(), '/') : 'https://myugcvideo.in';
    $cleanSlug = (string)($post['slug'] ?? '');
    if ($cleanSlug === '' && !empty($post['title']) && function_exists('slugify')) {
        $cleanSlug = slugify((string)$post['title']);
    }
    $canonical = $canonicalBase . '/blog/' . urlencode($cleanSlug);
    $desc = trim((string)(!empty($post['meta_description']) ? $post['meta_description'] : ($post['excerpt'] ?? '')));

    switch ($type) {
        case 'Organization':
            return getCentralizedOrganizationSchema();
        case 'BreadcrumbList':
            return [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                '@id' => $canonical . '#breadcrumb',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $canonicalBase . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blogs', 'item' => $canonicalBase . '/blogs'],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => (string)($post['title'] ?? ''), 'item' => $canonical],
                ],
            ];
        case 'BlogPosting':
            return buildApprovedSingleBlogPostingSchema($cleanSlug, $post);
        case 'FAQPage':
            $validFaqs = array_values(array_filter($faqs, fn($f) => !empty(trim($f['question'] ?? '')) && !empty(trim($f['answer'] ?? ''))));
            if (empty($validFaqs)) {
                return null;
            }
            return [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                '@id' => $canonical . '#faq',
                'mainEntity' => array_map(fn($f) => [
                    '@type' => 'Question',
                    'name' => trim($f['question']),
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim($f['answer'])],
                ], $validFaqs),
            ];
        case 'Custom':
            return [
                '@context' => 'https://schema.org',
                '@type' => 'Thing',
                'name' => (string)($post['title'] ?? ''),
                'url' => $canonical,
            ];
    }
    return null;
}

/**
 * Render HTML <script type="application/ld+json"> tags for a published blog using its Schema Builder state.
 */
function renderBlogBuilderPublicSchemas(array $post, array $faqs, array $builderState): string {
    if (($post['status'] ?? 'draft') !== 'published') {
        return '';
    }
    $output = "\n  <!-- Dynamic Blog Schema Builder JSON-LD -->\n";
    $seenKeys = [];
    $allowedBuilderTypes = ['Organization', 'BreadcrumbList', 'BlogPosting', 'FAQPage', 'Custom'];
    foreach (($builderState['selected_types'] ?? []) as $sType) {
        if (!in_array($sType, $allowedBuilderTypes, true)) {
            continue;
        }
        $isCustom = !empty($builderState['custom_flags'][$sType]);
        $entity = null;
        if ($isCustom && !empty($builderState['editors'][$sType])) {
            $dec = json_decode((string)$builderState['editors'][$sType], true);
            if (is_array($dec)) {
                $entity = $dec;
            }
        }
        if ($entity === null) {
            $entity = buildBlogBuilderSchemaForType($sType, $post, $faqs);
        }
        if (!$entity || !is_array($entity)) {
            continue;
        }
        // Never emit empty FAQPage
        if (($entity['@type'] ?? '') === 'FAQPage' && empty($entity['mainEntity'])) {
            continue;
        }
        if (!isset($entity['@context'])) {
            $entity = array_merge(['@context' => 'https://schema.org'], $entity);
        }
        $eType = is_array($entity['@type'] ?? '') ? implode(',', $entity['@type']) : (string)($entity['@type'] ?? $sType);
        $eId = (string)($entity['@id'] ?? '');
        $dedupKey = $eType . '::' . $eId;
        $isSingletonType = in_array($eType, ['Organization', 'BreadcrumbList', 'BlogPosting'], true);
        if (($isSingletonType || $eId !== '') && isset($seenKeys[$dedupKey])) {
            continue;
        }
        if ($isSingletonType || $eId !== '') {
            $seenKeys[$dedupKey] = true;
        }
        $cleanJson = str_replace('</script>', '<\/script>', json_encode($entity, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $output .= "  <script type=\"application/ld+json\">\n  " . $cleanJson . "\n  </script>\n";
    }
    return $output;
}

function renderDynamicPageSchemas(string $pageKey): string {
    // Draft blogs must never expose public JSON-LD even if override rows exist in page_schemas
    if (str_starts_with($pageKey, 'blog-') && $pageKey !== 'blog-listing') {
        try {
            $db = getDb();
            $pubChk = $db->prepare(
                "SELECT p.*, c.name AS category_name
                 FROM `blog_posts` p
                 LEFT JOIN `categories` c ON p.category_id = c.id
                 WHERE p.`slug` = :slug AND p.`status` = 'published' AND (p.`published_at` IS NULL OR p.`published_at` <= NOW())
                 LIMIT 1"
            );
            $pubChk->execute([':slug' => substr($pageKey, 5)]);
            $publishedBlogRow = $pubChk->fetch(PDO::FETCH_ASSOC);
            if (!$publishedBlogRow) {
                return '';
            }
            $faqs = !empty($publishedBlogRow['faqs_json']) ? json_decode($publishedBlogRow['faqs_json'], true) : [];
            $faqsArr = is_array($faqs) ? $faqs : [];

            // Priority 1: Option B uploaded JSON file
            if (($publishedBlogRow['schema_type'] ?? '') === 'upload' && !empty($publishedBlogRow['custom_schema'])) {
                $uploaded = json_decode((string)$publishedBlogRow['custom_schema'], true);
                if (is_array($uploaded)) {
                    $cleanJson = str_replace('</script>', '<\/script>', json_encode($uploaded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                    return "\n  <!-- Uploaded Blog JSON-LD -->\n  <script type=\"application/ld+json\">\n  " . $cleanJson . "\n  </script>\n";
                }
            }

            // Priority 2: Per-blog Schema Builder configuration (if saved for this blog)
            $builderState = getBlogSchemaBuilderState((int)$publishedBlogRow['id']);
            if ($builderState !== null) {
                return renderBlogBuilderPublicSchemas($publishedBlogRow, $faqsArr, $builderState);
            }
        } catch (Throwable $e) {
            return '';
        }
    }

    $schemas = getPublishedPageSchemas($pageKey);
    
    // Fallback for blog detail pages if no direct page_schemas records exist yet
    if (empty($schemas) && str_starts_with($pageKey, 'blog-') && $pageKey !== 'blog-listing') {
        $blogSlug = substr($pageKey, 5);
        try {
            $db = getDb();
            $bStmt = $db->prepare("SELECT * FROM `blog_posts` WHERE `slug` = :slug AND `status` = 'published' LIMIT 1");
            $bStmt->execute([':slug' => $blogSlug]);
            $post = $bStmt->fetch(PDO::FETCH_ASSOC);
            if ($post) {
                $faqs = !empty($post['faqs_json']) ? json_decode($post['faqs_json'], true) : [];
                $centralized = renderCentralizedBlogSchema($post, is_array($faqs) ? $faqs : []);
                if ($centralized && !empty($centralized['@graph'])) {
                    $output = "\n  <!-- Dynamic Schema Manager JSON-LD (Blog Fallback) -->\n";
                    foreach ($centralized['@graph'] as $node) {
                        $nodeWithContext = array_merge(['@context' => 'https://schema.org'], $node);
                        $cleanJson = json_encode($nodeWithContext, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                        $cleanJson = str_replace('</script>', '<\/script>', $cleanJson);
                        $output .= "  <script type=\"application/ld+json\">\n  " . $cleanJson . "\n  </script>\n";
                    }
                    return $output;
                }
            }
        } catch (Throwable $e) {
            error_log("Schema Manager: Error generating blog fallback: " . $e->getMessage());
        }
        return '';
    }

    if (empty($schemas)) {
        return '';
    }

    $output = "\n  <!-- Centralized Dynamic Schema Manager JSON-LD -->\n";
    $seenIds = [];
    $hasOrganizationEmitted = false;
    $isSingleBlog = str_starts_with($pageKey, 'blog-') && $pageKey !== 'blog-listing';
    $singleBlogPostingEmitted = false;

    // If a Single Blog has a published BlogPosting override in page_schemas matching #article, honor it once
    if ($isSingleBlog) {
        foreach ($schemas as $chkS) {
            if (($chkS['schema_type'] ?? '') === 'BlogPosting' && !$singleBlogPostingEmitted) {
                $bpDec = json_decode(trim($chkS['schema_data'] ?? ''), true);
                if (is_array($bpDec) && is_array($bpDec['mainEntityOfPage'] ?? null) && ($bpDec['mainEntityOfPage']['@type'] ?? '') === 'WebPage' && ($bpDec['inLanguage'] ?? '') === 'en-IN') {
                    if (!isset($bpDec['@context'])) {
                        $bpDec = array_merge(['@context' => 'https://schema.org'], $bpDec);
                    }
                    $cleanJson = str_replace('</script>', '<\/script>', json_encode($bpDec, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                    $output .= "  <script type=\"application/ld+json\">\n  " . $cleanJson . "\n  </script>\n";
                    $singleBlogPostingEmitted = true;
                }
            }
        }
    }

    $hasWebSiteOnPage = false;
    foreach ($schemas as $chkS) {
        $chkDec = json_decode(trim($chkS['schema_data'] ?? ''), true);
        if (is_array($chkDec)) {
            $chkList = isset($chkDec['@graph']) && is_array($chkDec['@graph']) ? $chkDec['@graph'] : [$chkDec];
            foreach ($chkList as $ci) {
                if (is_array($ci) && (($ci['@type'] ?? '') === 'WebSite')) {
                    $hasWebSiteOnPage = true;
                    break 2;
                }
            }
        }
    }

    foreach ($schemas as $s) {
        $rawJson = trim($s['schema_data'] ?? '');
        if ($rawJson === '') {
            continue;
        }

        // Validate JSON syntax
        $decoded = json_decode($rawJson, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            error_log("Schema Manager: Skipping corrupted JSON-LD on page_key '{$pageKey}', schema ID {$s['id']}");
            continue;
        }

        // Handle either single entity or @graph array
        $itemsToRender = [];
        if (isset($decoded['@graph']) && is_array($decoded['@graph'])) {
            foreach ($decoded['@graph'] as $gItem) {
                if (is_array($gItem)) {
                    $itemsToRender[] = $gItem;
                }
            }
        } else {
            $itemsToRender[] = $decoded;
        }

        foreach ($itemsToRender as $item) {
            // On Single Blog pages, skip legacy BlogPosting / standalone WebPage rows so only the single approved BlogPosting+mainEntityOfPage JSON-LD is emitted
            if ($isSingleBlog && in_array($item['@type'] ?? '', ['BlogPosting', 'WebPage'], true)) {
                continue;
            }

            $item = normalizeSchemaEntity($item, $pageKey);

            // Replace any Organization entity with the single central published Organization record
            $rawType = $item['@type'] ?? '';
            $rawTypes = is_array($rawType) ? $rawType : [$rawType];
            if (in_array('Organization', $rawTypes, true)) {
                if ($hasOrganizationEmitted) {
                    continue;
                }
                $item = getCentralizedOrganizationSchema();
                $hasOrganizationEmitted = true;
            }

            // Duplicate protection on @type and @id to ensure different schema types (e.g. AboutPage and WebPage) both render independently
            $type = $item['@type'] ?? '';
            $typeKey = is_array($type) ? implode(',', $type) : (string)$type;
            $id = $item['@id'] ?? '';
            $entityKey = $typeKey . '::' . $id;

            // Remove unintended standalone CreativeWork entities
            if ($typeKey === 'CreativeWork') {
                continue;
            }

            // Prevent phantom CreativeWork nodes in validators from dangling isPartOf -> #website when WebSite is not on this page
            if (!$hasWebSiteOnPage && isset($item['isPartOf']['@id']) && str_ends_with((string)$item['isPartOf']['@id'], '/#website')) {
                unset($item['isPartOf']);
            }

            // Never emit empty FAQPage JSON-LD
            if ($typeKey === 'FAQPage' && empty($item['mainEntity'])) {
                continue;
            }

            // Enforce VideoObject rules: only on homepage/services and only when complete
            if ($typeKey === 'VideoObject') {
                if (!in_array($pageKey, ['homepage', 'services'], true) || !isCompleteVideoObjectSchema($item)) {
                    continue;
                }
            }

            // On blog-listing, preserve saved Schema Manager properties while refreshing live blog items
            if ($pageKey === 'blog-listing' && $typeKey === 'ItemList') {
                $liveItemList = buildBlogListingItemListSchema();
                if ($liveItemList) {
                    $item['@type'] = 'ItemList';
                    if (empty($item['@id'])) {
                        $item['@id'] = $liveItemList['@id'];
                    }
                    if (empty($item['name'])) {
                        $item['name'] = $liveItemList['name'];
                    }
                    if (empty($item['url'])) {
                        $item['url'] = $liveItemList['url'];
                    }
                    $item['numberOfItems']   = $liveItemList['numberOfItems'];
                    $item['itemListElement'] = $liveItemList['itemListElement'];
                    $id = $item['@id'];
                    $entityKey = $typeKey . '::' . $id;
                }
            }

            if ($id !== '' && isset($seenIds[$entityKey])) {
                continue;
            }
            if ($id !== '') {
                $seenIds[$entityKey] = true;
            }

            // Ensure top-level @context is present
            if (!isset($item['@context'])) {
                $item = array_merge(['@context' => 'https://schema.org'], $item);
            }

            $cleanJson = json_encode($item, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            // Script-closing protection
            $cleanJson = str_replace('</script>', '<\/script>', $cleanJson);

            $output .= "  <script type=\"application/ld+json\">\n  " . $cleanJson . "\n  </script>\n";
        }
    }

    // Ensure every relevant public page emits the single central published Organization schema exactly once
    if (!$hasOrganizationEmitted && in_array('Organization', getPageRecommendedSchemaTypes($pageKey), true)) {
        $centralOrg = getCentralizedOrganizationSchema();
        $orgKey = 'Organization::' . ($centralOrg['@id'] ?? '');
        if (!isset($seenIds[$orgKey])) {
            $seenIds[$orgKey] = true;
            $hasOrganizationEmitted = true;
            $cleanJson = str_replace('</script>', '<\/script>', json_encode($centralOrg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            $output .= "  <script type=\"application/ld+json\">\n  " . $cleanJson . "\n  </script>\n";
        }
    }

    // Append Services Listing ItemList only if no ItemList was already emitted for /services
    if ($pageKey === 'services') {
        $hasItemListEmitted = false;
        foreach (array_keys($seenIds) as $sk) {
            if (str_starts_with($sk, 'ItemList::')) {
                $hasItemListEmitted = true;
                break;
            }
        }
        if (!$hasItemListEmitted) {
            $svcList = buildServicesListingItemListSchema();
            if ($svcList) {
                $seenIds['ItemList::' . ($svcList['@id'] ?? '')] = true;
                $cleanJson = str_replace('</script>', '<\/script>', json_encode($svcList, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                $output .= "  <script type=\"application/ld+json\">\n  " . $cleanJson . "\n  </script>\n";
            }
        }
    }

    // On Single Blog pages, emit ONE dynamic BlogPosting JSON-LD block (#article, no separate WebPage block)
    if ($isSingleBlog) {
        $blogSlug = substr($pageKey, 5);
        if (!$singleBlogPostingEmitted) {
            $blogBp = buildApprovedSingleBlogPostingSchema($blogSlug);
            if ($blogBp) {
                $cleanJson = str_replace('</script>', '<\/script>', json_encode($blogBp, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                $output .= "  <script type=\"application/ld+json\">\n  " . $cleanJson . "\n  </script>\n";
            }
        }
        // Conditional FAQPage from blog_posts.faqs_json if not already emitted from page_schemas
        $hasFaqEmitted = false;
        foreach (array_keys($seenIds) as $sk) {
            if (str_starts_with($sk, 'FAQPage::')) {
                $hasFaqEmitted = true;
                break;
            }
        }
        if (!$hasFaqEmitted) {
            try {
                $db = getDb();
                $fStmt = $db->prepare("SELECT faqs_json FROM blog_posts WHERE slug = :s AND status = 'published' LIMIT 1");
                $fStmt->execute([':s' => $blogSlug]);
                $rawFaqs = $fStmt->fetchColumn();
                $decFaqs = is_string($rawFaqs) && $rawFaqs !== '' ? json_decode($rawFaqs, true) : [];
                $validFaqs = is_array($decFaqs) ? array_values(array_filter($decFaqs, fn($f) => !empty(trim($f['question'] ?? '')) && !empty(trim($f['answer'] ?? '')))) : [];
                if (!empty($validFaqs)) {
                    $base = function_exists('getLlmCanonicalBaseUrl') ? rtrim(getLlmCanonicalBaseUrl(), '/') : 'https://myugcvideo.in';
                    $faqNode = [
                        '@context' => 'https://schema.org',
                        '@type' => 'FAQPage',
                        '@id' => $base . '/blog/' . $blogSlug . '#faq',
                        'mainEntity' => array_map(fn($f) => [
                            '@type' => 'Question',
                            'name' => trim($f['question']),
                            'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim($f['answer'])],
                        ], $validFaqs),
                    ];
                    $cleanJson = str_replace('</script>', '<\/script>', json_encode($faqNode, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                    $output .= "  <script type=\"application/ld+json\">\n  " . $cleanJson . "\n  </script>\n";
                }
            } catch (Throwable $e) {}
        }
    }

    // Append published, complete Multi-VideoObject entities for homepage and services only
    if (in_array($pageKey, ['homepage', 'services'], true)) {
        foreach (getPublishedManagedVideoObjects($pageKey) as $vObj) {
            $vKey = !empty($vObj['@id'])
                ? ('VideoObject::' . $vObj['@id'])
                : ('VideoObject::hash::' . md5((string)json_encode($vObj)));
            if (isset($seenIds[$vKey])) {
                continue;
            }
            $seenIds[$vKey] = true;
            $cleanJson = str_replace('</script>', '<\/script>', json_encode($vObj, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            $output .= "  <script type=\"application/ld+json\">\n  " . $cleanJson . "\n  </script>\n";
        }
    }

    return $output;
}

/**
 * Resolves the canonical page_key from any requested URL or path string
 * Handles local XAMPP subdirectories, clean URLs, and production domains.
 *
 * @param string $urlOrPath
 * @return string|null
 */
function resolvePageKeyFromUrl(string $urlOrPath): ?string {
    $path = parse_url($urlOrPath, PHP_URL_PATH) ?? $urlOrPath;
    
    // Normalize path separators and decode
    $path = rawurldecode(str_replace('\\', '/', $path));
    
    // Strip query string and fragments if present
    $path = explode('?', $path)[0];
    $path = explode('#', $path)[0];
    
    // Strip local subdirectory (e.g. /UGC Website or /UGC%20Website)
    $path = preg_replace('#^/+(?:UGC[\s%20]+Website)?/*#i', '/', $path);
    $path = trim($path, '/');
    
    // Normalize root
    if ($path === '' || $path === 'index' || $path === 'index.html' || $path === 'index.php') {
        return 'homepage';
    }
    
    // Core pages
    if (in_array(strtolower($path), ['about', 'about.html', 'about.php'], true)) {
        return 'about';
    }
    if (in_array(strtolower($path), ['contact', 'contact.html', 'contact.php'], true)) {
        return 'contact';
    }
    if (in_array(strtolower($path), ['services', 'services.html', 'services.php'], true)) {
        return 'services';
    }
    if (in_array(strtolower($path), ['blogs', 'blogs.html', 'blogs.php'], true)) {
        return 'blog-listing';
    }
    
    // Service detail pages
    if (preg_match('#^services/([a-zA-Z0-9_\-]+)(?:\.html)?$#i', $path, $m)) {
        return 'service-' . strtolower($m[1]);
    }
    
    // Blog detail pages
    if (preg_match('#^blog/([a-zA-Z0-9_\-]+)(?:\.html|\.php)?$#i', $path, $m)) {
        return 'blog-' . strtolower($m[1]);
    }
    
    return null;
}

/**
 * Injects dynamic schema script blocks into an HTML string, replacing any existing
 * schema blocks in <head> to prevent duplicate schema rendering.
 *
 * @param string $html Original HTML page content
 * @param string $dynamicSchemasHtml Rendered <script type="application/ld+json"> blocks
 * @return string Modified HTML content
 */
function injectDynamicSchemasIntoHtml(string $html, string $dynamicSchemasHtml): string {
    // 1. Remove existing Centralized Schema block comment, its leading indentation, and any enclosed scripts
    $html = preg_replace('/[ \t]*<!-- Centralized (?:Dynamic )?Schema Manager JSON-LD -->\s*(?:<script\s+type=[\'"]application\/ld\+json[\'"][^>]*>.*?<\/script>\s*)*/is', '', $html);

    // 2. Remove any legacy/static application/ld+json scripts inside <head> to avoid duplicates
    if (preg_match('/<head\b[^>]*>(.*?)<\/head>/is', $html, $matches)) {
        $headContent = $matches[1];
        // Strip out existing JSON-LD scripts from <head>
        $cleanedHead = preg_replace('/[ \t]*<script\s+type=[\'"]application\/ld\+json[\'"][^>]*>.*?<\/script>\s*/is', '', $headContent);
        // Trim trailing whitespace/blank lines so repeated syncs never accumulate empty lines
        $cleanedHead = rtrim($cleanedHead);

        // Append our dynamic schemas right before </head>
        $dynamicInsertion = (!empty($dynamicSchemasHtml)) ? "\n  " . trim($dynamicSchemasHtml) . "\n" : "\n";
        $replacementHead = $cleanedHead . $dynamicInsertion;

        // Reconstruct HTML head
        $html = substr_replace($html, "<head>" . $replacementHead . "</head>", strpos($html, $matches[0]), strlen($matches[0]));
    }

    return $html;
}

/**
 * Render all published schemas for a static page into HTML <script> tags
 */
function renderStaticPageSchemas(string $pageKey): string {
    return renderDynamicPageSchemas($pageKey);
}

/**
 * Synchronize published schemas for a static HTML page directly to the physical file
 */
function syncPublishedSchemasToStaticFile(string $pageKey): bool {
    $pages = getManagedStaticPages();
    if (!isset($pages[$pageKey])) {
        return false;
    }

    $relFile = $pages[$pageKey]['file'];
    $filesToSync = [];
    if ($pageKey === 'blog-listing') {
        $filesToSync[] = CMS_ROOT . DIRECTORY_SEPARATOR . 'blogs.html';
    } else {
        $filesToSync[] = CMS_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relFile);
    }

    $newSchemaBlock = renderDynamicPageSchemas($pageKey);

    $allSuccess = true;
    foreach ($filesToSync as $absPath) {
        if (!file_exists($absPath) || !str_ends_with(strtolower($absPath), '.html')) {
            continue;
        }

        $content = file_get_contents($absPath);
        if ($content === false) {
            $allSuccess = false;
            continue;
        }

        $updatedContent = injectDynamicSchemasIntoHtml($content, $newSchemaBlock);

        if (file_put_contents($absPath, $updatedContent) === false) {
            $allSuccess = false;
        }
    }

    return $allSuccess;
}


/**
 * Append to includes/schema-renderer.php:
 * Complete Website-Wide Schema Audit, Generation, and Automation
 */

/**
 * Recommended schema types by page key per project specifications
 * Strictly implements the approved schema structure (Task 7):
 * - Homepage: Organization, WebPage, VideoObject
 * - About: Organization, BreadcrumbList, WebPage
 * - Services Listing: Organization, BreadcrumbList, WebPage, FAQPage
 * - Individual Service Pages: Organization, BreadcrumbList, FAQPage, WebPage (Review only if genuine data exists)
 * - Blogs Listing: BreadcrumbList, WebPage
 * - Individual Blog Pages: Organization, BreadcrumbList, BlogPosting
 * - Contact: BreadcrumbList, WebPage, Organization
 */
function getPageRecommendedSchemaTypes(string $pageKey): array {
    if ($pageKey === 'homepage') {
        return ['Organization', 'WebPage', 'ProfessionalService'];
    }
    if ($pageKey === 'about') {
        return ['Organization', 'WebPage', 'BreadcrumbList'];
    }
    if ($pageKey === 'services') {
        return ['Organization', 'WebPage', 'BreadcrumbList', 'ItemList', 'FAQPage'];
    }
    if (str_starts_with($pageKey, 'service-')) {
        return ['Service', 'Organization', 'BreadcrumbList', 'FAQPage', 'WebPage'];
    }
    if ($pageKey === 'blog-listing') {
        return ['Organization', 'WebPage', 'BreadcrumbList', 'CollectionPage'];
    }
    if ($pageKey === 'contact') {
        return ['Organization', 'WebPage', 'BreadcrumbList'];
    }
    if (str_starts_with($pageKey, 'blog-') || str_starts_with($pageKey, 'blog:')) {
        return ['Organization', 'BreadcrumbList', 'BlogPosting'];
    }
    return ['WebPage'];
}

/**
 * Approved Default Global Organization JSON-LD Configuration
 */
function getApprovedDefaultOrganizationSchema(): array {
    return [
        "@context" => "https://schema.org",
        "@type" => "Organization",
        "@id" => "https://myugcvideo.in/#organization",
        "name" => "MY UGC VIDEO",
        "url" => "https://myugcvideo.in/",
        "description" => "MY UGC VIDEO is a UGC video production agency helping brands create creator-led video ads, product videos, testimonials, unboxing videos, AI UGC content, and social media video content.",
        "email" => "hello@myugcvideo.in",
        "telephone" => "+91 98765 43210",
        "knowsAbout" => [
            "UGC Video Production",
            "UGC Video Ads",
            "Product Video Production",
            "Customer Testimonial Videos",
            "Unboxing Videos",
            "Product Review Videos",
            "AI UGC Video Creation",
            "UGC Video Editing",
            "Creator-Led Video Marketing",
            "Short-Form Social Media Videos"
        ],
        "contactPoint" => [
            "@type" => "ContactPoint",
            "telephone" => "+91 98765 43210",
            "email" => "hello@myugcvideo.in",
            "contactType" => "sales",
            "availableLanguage" => [
                "English",
                "Hindi"
            ]
        ]
    ];
}

/**
 * Sanitize Organization payload to keep ONLY approved global properties
 * and strip obsolete fields (image, logo, address, areaServed, sameAs, etc.).
 */
function sanitizeCentralOrganizationSchema(array $data): array {
    $defaults = getApprovedDefaultOrganizationSchema();
    $data = stripForbiddenSchemaPropertiesRecursive($data);

    $context = trim((string)($data['@context'] ?? ''));
    if ($context === '') $context = $defaults['@context'];

    $type = trim((string)($data['@type'] ?? ''));
    if ($type === '') $type = $defaults['@type'];

    $id = trim((string)($data['@id'] ?? ''));
    if ($id === '') $id = $defaults['@id'];

    $name = trim((string)($data['name'] ?? ''));
    if ($name === '') $name = $defaults['name'];

    $url = trim((string)($data['url'] ?? ''));
    if ($url === '') $url = $defaults['url'];

    $description = trim((string)($data['description'] ?? ''));
    $email = trim((string)($data['email'] ?? ''));
    $telephone = trim((string)($data['telephone'] ?? ''));

    // Sanitize knowsAbout (preserve order, trim, remove empty & case-insensitive duplicates)
    $knowsAbout = [];
    $seenKnows = [];
    $rawKnows = $data['knowsAbout'] ?? [];
    if (is_string($rawKnows)) {
        $rawKnows = explode(',', $rawKnows);
    }
    if (is_array($rawKnows)) {
        foreach ($rawKnows as $item) {
            if (!is_string($item) && !is_numeric($item)) continue;
            $clean = trim((string)$item);
            if ($clean === '') continue;
            $key = strtolower($clean);
            if (!isset($seenKnows[$key])) {
                $seenKnows[$key] = true;
                $knowsAbout[] = $clean;
            }
        }
    }

    // Sanitize contactPoint
    $rawCp = $data['contactPoint'] ?? [];
    if (is_array($rawCp) && isset($rawCp[0]) && is_array($rawCp[0])) {
        $rawCp = $rawCp[0];
    }
    if (!is_array($rawCp)) $rawCp = [];

    $cpType = trim((string)($rawCp['@type'] ?? 'ContactPoint'));
    if ($cpType === '') $cpType = 'ContactPoint';
    $cpTel = trim((string)($rawCp['telephone'] ?? $telephone));
    $cpEmail = trim((string)($rawCp['email'] ?? $email));
    $cpContactType = trim((string)($rawCp['contactType'] ?? 'sales'));
    if ($cpContactType === '') $cpContactType = 'sales';

    $langs = [];
    $seenLangs = [];
    $rawLangs = $rawCp['availableLanguage'] ?? [];
    if (is_string($rawLangs)) {
        $rawLangs = explode(',', $rawLangs);
    }
    if (is_array($rawLangs)) {
        foreach ($rawLangs as $lang) {
            if (!is_string($lang) && !is_numeric($lang)) continue;
            $cleanLang = trim((string)$lang);
            if ($cleanLang === '') continue;
            $lKey = strtolower($cleanLang);
            if (!isset($seenLangs[$lKey])) {
                $seenLangs[$lKey] = true;
                $langs[] = $cleanLang;
            }
        }
    }

    return [
        '@context' => $context,
        '@type' => $type,
        '@id' => $id,
        'name' => $name,
        'url' => $url,
        'description' => $description,
        'email' => $email,
        'telephone' => $telephone,
        'knowsAbout' => $knowsAbout,
        'contactPoint' => [
            '@type' => $cpType,
            'telephone' => $cpTel,
            'email' => $cpEmail,
            'contactType' => $cpContactType,
            'availableLanguage' => $langs,
        ],
    ];
}

/**
 * Retrieve central Organization draft, published state, and metadata.
 */
function getCentralizedOrganizationState(): array {
    $defaults = getApprovedDefaultOrganizationSchema();

    $pubRaw = getSchemaSetting('central_organization_schema', null);
    $published = null;
    if (is_string($pubRaw) && trim($pubRaw) !== '') {
        $dec = json_decode($pubRaw, true);
        if (is_array($dec) && !empty($dec['name'])) {
            $published = sanitizeCentralOrganizationSchema($dec);
        }
    }
    if ($published === null) {
        $published = $defaults;
    }

    $draftRaw = getSchemaSetting('central_organization_draft_json', null);
    $draft = null;
    if (is_string($draftRaw) && trim($draftRaw) !== '') {
        $decDraft = json_decode($draftRaw, true);
        if (is_array($decDraft) && !empty($decDraft['name'])) {
            $draft = sanitizeCentralOrganizationSchema($decDraft);
        }
    }
    if ($draft === null) {
        $draft = $published;
    }

    $metaRaw = getSchemaSetting('central_organization_meta', null);
    $meta = is_string($metaRaw) ? json_decode($metaRaw, true) : null;
    if (!is_array($meta)) {
        $meta = [
            'status' => 'published',
            'draft_updated_at' => null,
            'published_at' => null,
        ];
    }

    $hasUnpublishedChanges = json_encode($draft) !== json_encode($published);
    if ($hasUnpublishedChanges) {
        $meta['status'] = 'unpublished_changes';
    } elseif (empty($meta['status'])) {
        $meta['status'] = 'published';
    }

    return [
        'published' => $published,
        'draft' => $draft,
        'meta' => $meta,
        'has_unpublished_changes' => $hasUnpublishedChanges,
    ];
}

/**
 * Centralized Canonical Published Organization Entity.
 * Never exposes unpublished draft changes on public pages.
 */
function getCentralizedOrganizationSchema(): array {
    $state = getCentralizedOrganizationState();
    return $state['published'];
}

/**
 * Legacy helper retained for backward compatibility; always returns central Organization URL.
 */
function resolveOrganizationPageUrl(string $pageKey): string {
    $central = getCentralizedOrganizationSchema();
    return $central['url'] ?? 'https://myugcvideo.in/';
}

/**
 * Always returns the exact central published Organization schema (no per-page overrides).
 */
function mergeOrganizationWithCentral(array $pageOrg, string $pageKey = ''): array {
    return getCentralizedOrganizationSchema();
}

/**
 * Save central Organization schema as DRAFT ONLY (never exposed publicly).
 */
function saveCentralizedOrganizationDraft(array $orgData): array {
    $sanitized = sanitizeCentralOrganizationSchema($orgData);
    $json = json_encode($sanitized, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return ['success' => false, 'message' => 'Failed to encode Organization draft JSON.'];
    }

    $state = getCentralizedOrganizationState();
    $meta = $state['meta'];
    $now = date('c');
    $meta['draft_updated_at'] = $now;
    $hasUnpublished = json_encode($sanitized) !== json_encode($state['published']);
    $meta['status'] = $hasUnpublished ? 'unpublished_changes' : 'published';

    $ok1 = setSchemaSetting('central_organization_draft_json', $json);
    $ok2 = setSchemaSetting('central_organization_meta', json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

    return [
        'success' => $ok1 && $ok2,
        'draft' => $sanitized,
        'published' => $state['published'],
        'meta' => $meta,
        'has_unpublished_changes' => $hasUnpublished,
    ];
}

/**
 * Publish central Organization schema: updates central published config,
 * syncs all page_schemas Organization rows and static HTML files, and updates metadata.
 */
function publishCentralizedOrganizationSchema(array $orgData): array {
    $sanitized = sanitizeCentralOrganizationSchema($orgData);
    $json = json_encode($sanitized, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return ['success' => false, 'message' => 'Failed to encode Organization published JSON.'];
    }

    $now = date('c');
    $meta = [
        'status' => 'published',
        'draft_updated_at' => $now,
        'published_at' => $now,
    ];

    $okDraft = setSchemaSetting('central_organization_draft_json', $json);
    $okPub = setSchemaSetting('central_organization_schema', $json);
    $okMeta = setSchemaSetting('central_organization_meta', json_encode($meta, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

    if (!$okDraft || !$okPub || !$okMeta) {
        return ['success' => false, 'message' => 'Failed to persist central Organization settings.'];
    }

    // Sync all Organization rows in page_schemas to the exact central published JSON-LD
    try {
        $db = getDb();
        $stmt = $db->prepare("UPDATE page_schemas SET schema_data = :sd, status = 'published', updated_at = NOW() WHERE schema_type = 'Organization'");
        $stmt->execute([':sd' => $json]);
    } catch (Throwable $e) {
        error_log("Schema Manager: Error syncing page_schemas Organization rows: " . $e->getMessage());
    }

    $syncStatic = syncAllManagedStaticSchemas();

    return [
        'success' => true,
        'draft' => $sanitized,
        'published' => $sanitized,
        'meta' => $meta,
        'has_unpublished_changes' => false,
        'synced_static' => $syncStatic,
    ];
}

/**
 * Backward-compatible wrapper to publish central Organization properties.
 */
function saveCentralizedOrganizationSchema(array $orgData): bool {
    $res = publishCentralizedOrganizationSchema($orgData);
    return !empty($res['success']);
}

/**
 * Synchronize published schemas to all managed static HTML files.
 */
function syncAllManagedStaticSchemas(): array {
    $pages = getManagedStaticPages();
    $synced = 0;
    $failed = [];
    foreach ($pages as $pk => $_meta) {
        if (syncPublishedSchemasToStaticFile($pk)) {
            $synced++;
        } else {
            $failed[] = $pk;
        }
    }
    return ['synced' => $synced, 'failed' => $failed];
}

/**
 * Normalize legacy/demo/.html/.php URLs in schema fields to clean canonical production URLs.
 */
function cleanCanonicalSchemaUrl(string $url): string {
    $url = trim($url);
    if ($url === '') return '';
    $url = str_ireplace(['https://demo.myugcvideo.in', 'http://demo.myugcvideo.in', 'http://myugcvideo.in'], 'https://myugcvideo.in', $url);
    $frag = '';
    if (str_contains($url, '#')) {
        [$url, $frag] = explode('#', $url, 2);
        $frag = '#' . $frag;
    }
    $url = preg_replace('#/index\.html$#i', '/', $url);
    $url = preg_replace('#/(about|services|contact)\.html$#i', '/$1', $url);
    $url = preg_replace('#/blogs\.(?:html|php)$#i', '/blogs', $url);
    $url = preg_replace('#/blogs/([a-z0-9\-_]+?)(?:\.html|\.php)?$#i', '/blog/$1', $url);
    $url = preg_replace('#/blog/([a-z0-9\-_]+?)\.(?:html|php)$#i', '/blog/$1', $url);
    $url = preg_replace('#/services/([a-z0-9\-_]+?)\.(?:html|php)$#i', '/services/$1', $url);
    return $url . $frag;
}

/**
 * Deduplicate areaServed arrays/objects cleanly.
 */
function deduplicateAreaServed($areaServed) {
    if (!is_array($areaServed)) return $areaServed;
    if (isset($areaServed['@type']) || isset($areaServed['name'])) {
        return $areaServed;
    }
    $seen = [];
    $out = [];
    foreach ($areaServed as $a) {
        $key = is_array($a) ? strtolower(trim((string)($a['name'] ?? json_encode($a)))) : strtolower(trim((string)$a));
        if ($key !== '' && !isset($seen[$key])) {
            $seen[$key] = true;
            $out[] = $a;
        }
    }
    return count($out) === 1 ? $out[0] : $out;
}

/**
 * Normalize schema entity relationships, publisher references, canonical URLs, and areaServed.
 * Preserves all manually edited Organization/custom properties.
 */
/**
 * Retained as a no-op for backward compatibility; artificial property stripping is disabled
 * so user-authored JSON-LD properties (provider, publisher, etc.) are preserved verbatim.
 */
function stripForbiddenSchemaPropertiesRecursive(array $data): array {
    return $data;
}

/**
 * Backward-compatible no-op wrapper.
 */
function stripPublisherRecursive(array $data): array {
    return $data;
}

/**
 * Normalize central MY UGC VIDEO Organization references inside publisher/provider
 * to lightweight canonical @id references, while preserving external/custom Organization objects.
 */
function normalizeCentralOrgReferencesInPayload(array $data): array {
    $canonicalBase = function_exists('getLlmCanonicalBaseUrl') ? rtrim(getLlmCanonicalBaseUrl(), '/') : 'https://myugcvideo.in';
    $canonicalOrgId = $canonicalBase . '/#organization';

    if (isset($data['@graph']) && is_array($data['@graph'])) {
        foreach ($data['@graph'] as $idx => $node) {
            if (is_array($node)) {
                $data['@graph'][$idx] = normalizeCentralOrgReferencesInPayload($node);
            }
        }
        return $data;
    }

    $type = $data['@type'] ?? '';
    $types = is_array($type) ? $type : [$type];
    if (in_array('Organization', $types, true)) {
        return $data;
    }

    foreach (['publisher', 'provider'] as $refProp) {
        if (isset($data[$refProp]) && is_array($data[$refProp])) {
            $ref = $data[$refProp];
            $refId = trim((string)($ref['@id'] ?? ''));
            $refName = trim((string)($ref['name'] ?? ''));
            $isCentralOrgRef = ($refId === $canonicalOrgId)
                || (($ref['@type'] ?? '') === 'Organization' && ($refName === '' || stripos($refName, 'MY UGC VIDEO') !== false || stripos($refName, 'MyUGCVideo') !== false));
            if ($isCentralOrgRef) {
                $data[$refProp] = ['@id' => $canonicalOrgId];
            }
        }
    }
    return $data;
}

function normalizeSchemaEntity(array $item, string $pageKey = ''): array {
    if (!empty($item['@id']) && is_string($item['@id'])) {
        $item['@id'] = cleanCanonicalSchemaUrl($item['@id']);
    }
    if (!empty($item['url']) && is_string($item['url'])) {
        $item['url'] = cleanCanonicalSchemaUrl($item['url']);
    }

    $type = $item['@type'] ?? '';
    $types = is_array($type) ? $type : [$type];
    $item = normalizeCentralOrgReferencesInPayload($item);

    if (in_array('Organization', $types, true)) {
        if (isset($item['areaServed'])) {
            $item['areaServed'] = deduplicateAreaServed($item['areaServed']);
        }
        if (isset($item['contactPoint']) && is_array($item['contactPoint'])) {
            if (isset($item['contactPoint']['areaServed'])) {
                $item['contactPoint']['areaServed'] = deduplicateAreaServed($item['contactPoint']['areaServed']);
            } else {
                foreach ($item['contactPoint'] as $k => $cp) {
                    if (is_array($cp) && isset($cp['areaServed'])) {
                        $item['contactPoint'][$k]['areaServed'] = deduplicateAreaServed($cp['areaServed']);
                    }
                }
            }
        }
        return $item;
    }

    if (array_intersect($types, ['BlogPosting', 'Article'])) {
        if (isset($item['mainEntityOfPage']['@id']) && is_string($item['mainEntityOfPage']['@id'])) {
            $item['mainEntityOfPage']['@id'] = cleanCanonicalSchemaUrl($item['mainEntityOfPage']['@id']);
        } elseif (isset($item['mainEntityOfPage']) && is_string($item['mainEntityOfPage'])) {
            $item['mainEntityOfPage'] = cleanCanonicalSchemaUrl($item['mainEntityOfPage']);
        }
        return $item;
    }

    if (in_array('Service', $types, true)) {
        return $item;
    }

    if (in_array('BreadcrumbList', $types, true) && !empty($item['itemListElement']) && is_array($item['itemListElement'])) {
        foreach ($item['itemListElement'] as $idx => $el) {
            if (is_array($el) && !empty($el['item']) && is_string($el['item'])) {
                $item['itemListElement'][$idx]['item'] = cleanCanonicalSchemaUrl($el['item']);
            }
        }
        return $item;
    }

    return $item;
}

/**
 * Build live ItemList schema for Blog Listing (/blogs) from published blog_posts.
 */
function buildBlogListingItemListSchema(): ?array {
    try {
        $db = getDb();
        $rows = $db->query("SELECT title, slug FROM blog_posts WHERE status = 'published' AND (published_at IS NULL OR published_at <= NOW()) ORDER BY published_at DESC")->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) return null;
        $base = function_exists('getLlmCanonicalBaseUrl') ? rtrim(getLlmCanonicalBaseUrl(), '/') : 'https://myugcvideo.in';
        $items = [];
        foreach ($rows as $i => $r) {
            $items[] = [
                '@type'    => 'ListItem',
                'position' => $i + 1,
                'name'     => $r['title'],
                'url'      => $base . '/blog/' . $r['slug'],
            ];
        }
        return [
            '@context'        => 'https://schema.org',
            '@type'           => 'ItemList',
            '@id'             => $base . '/blogs#itemlist',
            'name'            => 'The Creator Journal — UGC Insights, Trends & Strategy',
            'url'             => $base . '/blogs',
            'numberOfItems'   => count($items),
            'itemListElement' => $items,
        ];
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Build ItemList schema for Services Listing (/services) from the 9 service pages.
 */
function buildServicesListingItemListSchema(): ?array {
    $services = getPublicServicePages();
    if (empty($services)) return null;
    $base = function_exists('getLlmCanonicalBaseUrl') ? rtrim(getLlmCanonicalBaseUrl(), '/') : 'https://myugcvideo.in';
    $items = [];
    foreach (array_values($services) as $i => $sp) {
        $items[] = [
            '@type'    => 'ListItem',
            'position' => $i + 1,
            'name'     => $sp['title'],
            'url'      => cleanCanonicalSchemaUrl($sp['url']),
        ];
    }
    return [
        '@context'        => 'https://schema.org',
        '@type'           => 'ItemList',
        '@id'             => $base . '/services#itemlist',
        'name'            => 'MY UGC VIDEO Services',
        'url'             => $base . '/services',
        'numberOfItems'   => count($items),
        'itemListElement' => $items,
    ];
}

/**
 * Build the single unified approved BlogPosting JSON-LD for a published Single Blog page (#article).
 * Omits missing optional properties safely without inventing values.
 */
function buildApprovedSingleBlogPostingSchema(string $slug, ?array $postOverride = null): ?array {
    try {
        $post = $postOverride;
        if ($post === null) {
            $db = getDb();
            $st = $db->prepare(
                "SELECT p.id, p.title, p.slug, p.excerpt, p.meta_description, p.author_name, p.published_at, p.featured_image, p.status, c.name AS category_name
                 FROM blog_posts p
                 LEFT JOIN categories c ON p.category_id = c.id
                 WHERE p.slug = :s AND p.status = 'published'
                 LIMIT 1"
            );
            $st->execute([':s' => $slug]);
            $post = $st->fetch(PDO::FETCH_ASSOC);
        }
        if (!$post || ($post['status'] ?? 'published') !== 'published') {
            return null;
        }
        $base = function_exists('getLlmCanonicalBaseUrl') ? rtrim(getLlmCanonicalBaseUrl(), '/') : 'https://myugcvideo.in';
        $url = $base . '/blog/' . $slug;

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            '@id' => $url . '#article',
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $url,
            ],
            'headline' => (string)($post['title'] ?? ''),
            'description' => trim((string)(!empty($post['meta_description']) ? $post['meta_description'] : ($post['excerpt'] ?? ''))),
            'url' => $url,
            'inLanguage' => 'en-IN',
        ];

        $authorName = trim((string)($post['author_name'] ?? ''));
        if ($authorName !== '') {
            $schema['author'] = [
                '@type' => 'Person',
                'name' => $authorName,
            ];
        }

        if (!empty($post['published_at'])) {
            $pubTs = strtotime((string)$post['published_at']);
            if ($pubTs !== false) {
                $schema['datePublished'] = date('c', $pubTs);
            }
        }

        $featImg = trim((string)($post['featured_image'] ?? ''));
        if ($featImg !== '') {
            $schema['image'] = str_starts_with($featImg, 'http') ? $featImg : ($base . '/' . ltrim($featImg, '/'));
        }

        $catName = trim((string)($post['category_name'] ?? ''));
        if ($catName !== '') {
            $schema['articleSection'] = $catName;
        }

        if (!empty($post['id']) && function_exists('getPostTags')) {
            $tagRows = getPostTags((int)$post['id']);
            $tagNames = [];
            foreach ($tagRows as $tr) {
                $tn = trim((string)($tr['name'] ?? ''));
                if ($tn !== '') {
                    $tagNames[] = $tn;
                }
            }
            if (!empty($tagNames)) {
                $schema['keywords'] = implode(', ', $tagNames);
            }
        }

        return $schema;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Backward-compatible alias used by Schema Manager preview; returns the unified BlogPosting (#article) schema.
 */
function buildBlogDetailWebPageSchema(string $slug): ?array {
    return buildApprovedSingleBlogPostingSchema($slug);
}

/**
 * Validate whether a VideoObject has genuine complete metadata (no empty/image video URLs).
 */
function isCompleteVideoObjectSchema(array $item): bool {
    if (($item['@type'] ?? '') !== 'VideoObject') {
        return false;
    }
    foreach (['name', 'description', 'duration'] as $req) {
        if (empty($item[$req]) || !is_string($item[$req]) || trim($item[$req]) === '') {
            return false;
        }
    }
    if (!preg_match('/^P(?:\d+Y)?(?:\d+M)?(?:\d+D)?(?:T(?:\d+H)?(?:\d+M)?(?:\d+S)?)?$/i', trim((string)$item['duration']))) {
        return false;
    }
    foreach (['contentUrl', 'publisher', 'provider', 'author', 'creator', 'interactionStatistic'] as $disallowed) {
        if (array_key_exists($disallowed, $item)) {
            return false;
        }
    }
    if (!empty($item['embedUrl']) && !filter_var($item['embedUrl'], FILTER_VALIDATE_URL)) {
        return false;
    }
    if (!empty($item['thumbnailUrl']) && !filter_var($item['thumbnailUrl'], FILTER_VALIDATE_URL)) {
        return false;
    }
    if (!empty($item['uploadDate']) && strtotime((string)$item['uploadDate']) === false) {
        return false;
    }
    return true;
}

function getManagedVideoSettingKey(string $pageKey): ?string {
    if ($pageKey === 'homepage') return 'homepage_videos_json';
    if ($pageKey === 'services') return 'services_videos_json';
    return null;
}

function getDefaultInitialVideoDrafts(string $pageKey): array {
    $drafts = [];
    for ($i = 1; $i <= 5; $i++) {
        $drafts[] = [
            'uid'           => $pageKey . '_v_' . $i,
            'video_id'      => 'video-' . $i,
            'name'          => '',
            'description'   => '',
            'thumbnailUrl'  => '',
            'contentUrl'    => '',
            'embedUrl'      => '',
            'uploadDate'    => '',
            'duration'      => '',
            'watchUrl'      => '',
            'status'        => 'draft',
            'display_order' => $i,
        ];
    }
    return $drafts;
}

function getManagedVideoEntries(string $pageKey): array {
    $key = getManagedVideoSettingKey($pageKey);
    if (!$key) return [];
    try {
        $db = getDb();
        $st = $db->prepare("SELECT setting_value FROM schema_settings WHERE setting_key = :k LIMIT 1");
        $st->execute([':k' => $key]);
        $raw = $st->fetchColumn();
        if ($raw === false || trim((string)$raw) === '') {
            $defaults = getDefaultInitialVideoDrafts($pageKey);
            saveManagedVideoEntries($pageKey, $defaults, false);
            return $defaults;
        }
        $arr = json_decode((string)$raw, true);
        if (!is_array($arr)) return [];
        usort($arr, fn($a, $b) => ((int)($a['display_order'] ?? 999)) <=> ((int)($b['display_order'] ?? 999)));
        return array_values($arr);
    } catch (Throwable $e) {
        return [];
    }
}

function saveManagedVideoEntries(string $pageKey, array $entries, bool $syncStatic = true): bool {
    $key = getManagedVideoSettingKey($pageKey);
    if (!$key) return false;
    usort($entries, fn($a, $b) => ((int)($a['display_order'] ?? 999)) <=> ((int)($b['display_order'] ?? 999)));
    $normalized = [];
    foreach (array_values($entries) as $idx => $e) {
        $e['display_order'] = $idx + 1;
        if (empty($e['uid'])) {
            $e['uid'] = $pageKey . '_v_' . bin2hex(random_bytes(4));
        }
        if (empty($e['video_id'])) {
            $e['video_id'] = 'video-' . ($idx + 1);
        }
        $e['status'] = (($e['status'] ?? 'draft') === 'published') ? 'published' : 'draft';
        $normalized[] = $e;
    }
    try {
        $db = getDb();
        $json = json_encode($normalized, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $st = $db->prepare("INSERT INTO schema_settings (setting_key, setting_value, updated_at) VALUES (:k, :v, NOW()) ON DUPLICATE KEY UPDATE setting_value = :v2, updated_at = NOW()");
        $st->execute([':k' => $key, ':v' => $json, ':v2' => $json]);
        if ($syncStatic && function_exists('syncPublishedSchemasToStaticFile')) {
            syncPublishedSchemasToStaticFile($pageKey);
        }
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function buildManagedVideoObjectEntity(array $entry, string $pageKey, int $fallbackIdx): ?array {
    if (($entry['status'] ?? 'draft') !== 'published') return null;

    if (!empty($entry['schema_json']) && is_string($entry['schema_json'])) {
        $decoded = json_decode($entry['schema_json'], true);
        if (!is_array($decoded)) return null;
        return isCompleteVideoObjectSchema($decoded) ? $decoded : null;
    }

    $obj = [
        '@context' => 'https://schema.org',
        '@type'    => 'VideoObject',
    ];
    if (!empty($entry['embedUrl']))     $obj['embedUrl']     = trim((string)$entry['embedUrl']);
    if (!empty($entry['thumbnailUrl'])) $obj['thumbnailUrl'] = cleanCanonicalSchemaUrl((string)$entry['thumbnailUrl']);
    $obj['name']        = trim((string)($entry['name'] ?? ''));
    $obj['description'] = trim((string)($entry['description'] ?? ''));
    $obj['duration']    = strtoupper(trim((string)($entry['duration'] ?? '')));
    if (!empty($entry['uploadDate']))   $obj['uploadDate']   = trim((string)$entry['uploadDate']);

    return isCompleteVideoObjectSchema($obj) ? $obj : null;
}

function getPublishedManagedVideoObjects(string $pageKey): array {
    $entries = getManagedVideoEntries($pageKey);
    $out = [];
    $idx = 1;
    foreach ($entries as $e) {
        $built = buildManagedVideoObjectEntity($e, $pageKey, $idx);
        if ($built !== null) {
            $out[] = $built;
            $idx++;
        }
    }
    return $out;
}

/**
 * Helper to get referenced organization entity for secondary pages
 * Always returns the complete canonical entity to ensure 100% validator pass
 */
function getReferencedOrganizationSchema(): array {
    return getCentralizedOrganizationSchema();
}

/**
 * Extract visible FAQs from physical HTML file
 */
function extractFaqsFromHtmlContent(string $html): array {
    $faqs = [];
    if (preg_match_all('/<div[^>]*class=[\'"][^\'"]*faq-item[^\'"]*[\'"][^>]*>.*?<button[^>]*class=[\'"][^\'"]*faq-question[^\'"]*[\'"][^>]*>\s*<span>(.*?)<\/span>.*?<div[^>]*class=[\'"][^\'"]*faq-answer[^\'"]*[\'"][^>]*>\s*<p>(.*?)<\/p>/is', $html, $m)) {
        for ($i = 0; $i < count($m[1]); $i++) {
            $q = trim(html_entity_decode(strip_tags($m[1][$i]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $a = trim(html_entity_decode(strip_tags($m[2][$i]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($q && $a) {
                $faqs[] = ['question' => $q, 'answer' => $a];
            }
        }
    }
    return $faqs;
}

/**
 * Build automatic content-accurate Schema for any page & schema type
 */
function buildAutomaticPageSchema(string $pageKey, string $schemaType): ?array {
    $canonicalBase = function_exists('getLlmCanonicalBaseUrl') ? getLlmCanonicalBaseUrl() : 'https://myugcvideo.in';
    $pages = getAllWebsiteManageablePages();
    if (!isset($pages[$pageKey])) {
        return null;
    }

    $pageMeta = $pages[$pageKey];
    $relFile = $pageMeta['file'] ?? '';
    $absPath = CMS_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relFile);
    $htmlContent = (!empty($relFile) && file_exists($absPath)) ? file_get_contents($absPath) : '';

    // Custom Schema
    if ($schemaType === 'Custom') {
        return [
            "@context" => "https://schema.org",
            "@type" => "Thing",
            "name" => $pageMeta['title'] . " Custom Schema",
            "url" => $pageMeta['canonical_url'] ?? ($canonicalBase . '/' . ltrim($pageMeta['url'] ?? '', '/'))
        ];
    }

    // ProfessionalService (Agency Local / Professional Service)
    if ($schemaType === 'ProfessionalService') {
        if ($pageKey === 'homepage') {
            $homeUrl = rtrim($canonicalBase, '/');
            return [
                "@context" => "https://schema.org",
                "@type" => "ProfessionalService",
                "@id" => $homeUrl . "/#professionalservice",
                "name" => "MY UGC VIDEO",
                "url" => $homeUrl . "/",
                "image" => $homeUrl . "/images/hero/hero-ugc-production.jpg",
                "description" => "Premium UGC video production agency specializing in creator-led video advertising, product demonstrations, unboxings, and direct-response social media video production.",
                "parentOrganization" => ["@id" => $homeUrl . "/#organization"],
                "address" => [
                    "@type" => "PostalAddress",
                    "addressLocality" => "Delhi",
                    "addressRegion" => "DL",
                    "addressCountry" => "IN"
                ]
            ];
        }
        return null;
    }

    // AboutPage
    if ($schemaType === 'AboutPage') {
        if ($pageKey === 'about') {
            $homeUrl = rtrim($canonicalBase, '/');
            return [
                "@context" => "https://schema.org",
                "@type" => "AboutPage",
                "@id" => $canonicalBase . "/about#aboutpage",
                "url" => $canonicalBase . "/about",
                "name" => "About MY UGC VIDEO",
                "description" => "Discover MY UGC VIDEO — a premier platform bridging ambitious brands and authentic content creators to craft engaging, high-performing creator-led video content.",
                "mainEntityOfPage" => $canonicalBase . "/about",
                "isPartOf" => ["@id" => $homeUrl . "/#website"]
            ];
        }
        return null;
    }

    // ContactPage
    if ($schemaType === 'ContactPage') {
        if ($pageKey === 'contact') {
            return [
                "@context" => "https://schema.org",
                "@type" => "ContactPage",
                "@id" => $canonicalBase . "/contact#contactpage",
                "url" => $canonicalBase . "/contact",
                "name" => "Contact MY UGC VIDEO",
                "description" => "Contact channels and project inquiry form for MY UGC VIDEO production agency."
            ];
        }
        return null;
    }

    // CollectionPage
    if ($schemaType === 'CollectionPage') {
        if ($pageKey === 'blog-listing') {
            return [
                "@context" => "https://schema.org",
                "@type" => "CollectionPage",
                "@id" => $canonicalBase . "/blogs#collection",
                "url" => $canonicalBase . "/blogs",
                "name" => "The Creator Journal — UGC Insights, Trends & Strategy",
                "description" => "Explore in-depth articles on UGC video strategy, creator management, paid social performance, and e-commerce content marketing from MY UGC VIDEO."
            ];
        }
        return null;
    }

    // Single Blog WebPage (Auto-generated from published Blog CMS data)
    if ($schemaType === 'WebPage' && str_starts_with($pageKey, 'blog-') && $pageKey !== 'blog-listing') {
        return buildBlogDetailWebPageSchema(substr($pageKey, 5));
    }

    // Single Blog BlogPosting (Auto-generated from published Blog CMS data)
    if ($schemaType === 'BlogPosting' && str_starts_with($pageKey, 'blog-') && $pageKey !== 'blog-listing') {
        return buildApprovedSingleBlogPostingSchema(substr($pageKey, 5));
    }

    // ItemList for Services Directory
    if ($schemaType === 'ItemList' && $pageKey === 'services') {
        return buildServicesListingItemListSchema();
    }

    // Service
    if ($schemaType === 'Service') {
        if (str_starts_with($pageKey, 'service-')) {
            $slug = $pageMeta['service_slug'] ?? str_replace('service-', '', $pageKey);
            $pageUrl = $canonicalBase . '/services/' . $slug;
            $homeUrl = rtrim($canonicalBase, '/');
            return [
                "@context" => "https://schema.org",
                "@type" => "Service",
                "@id" => $pageUrl . "#service",
                "name" => $pageMeta['title'],
                "url" => $pageUrl,
                "description" => "End-to-end " . $pageMeta['title'] . " delivered with high-converting creator-led content.",
                "areaServed" => [
                    "@type" => "Country",
                    "name" => "India"
                ]
            ];
        }
        return null;
    }

    // 1. Organization
    if ($schemaType === 'Organization') {
        return mergeOrganizationWithCentral(['url' => resolveOrganizationPageUrl($pageKey)], $pageKey);
    }

    // 2. BreadcrumbList
    if ($schemaType === 'BreadcrumbList') {
        $homeUrl = rtrim($canonicalBase, '/');
        $crumbs = [
            ["@type" => "ListItem", "position" => 1, "name" => "Home", "item" => $homeUrl]
        ];
        if ($pageKey === 'about') {
            $crumbs[] = ["@type" => "ListItem", "position" => 2, "name" => "About Us", "item" => $canonicalBase . "/about"];
        } elseif ($pageKey === 'services') {
            $crumbs[] = ["@type" => "ListItem", "position" => 2, "name" => "Services", "item" => $canonicalBase . "/services"];
        } elseif (str_starts_with($pageKey, 'service-')) {
            $slug = $pageMeta['service_slug'] ?? str_replace('service-', '', $pageKey);
            $crumbs[] = ["@type" => "ListItem", "position" => 2, "name" => "Services", "item" => $canonicalBase . "/services"];
            $crumbs[] = ["@type" => "ListItem", "position" => 3, "name" => $pageMeta['title'], "item" => $canonicalBase . "/services/" . $slug];
        } elseif ($pageKey === 'blog-listing') {
            $crumbs[] = ["@type" => "ListItem", "position" => 2, "name" => "Blogs", "item" => $canonicalBase . "/blogs"];
        } elseif ($pageKey === 'contact') {
            $crumbs[] = ["@type" => "ListItem", "position" => 2, "name" => "Contact Us", "item" => $canonicalBase . "/contact"];
        } elseif (str_starts_with($pageKey, 'blog-') || str_starts_with($pageKey, 'blog:')) {
            $slug = $pageMeta['blog_slug'] ?? str_replace(['blog-', 'blog:'], '', $pageKey);
            $crumbs[] = ["@type" => "ListItem", "position" => 2, "name" => "Blogs", "item" => $canonicalBase . "/blogs"];
            $crumbs[] = ["@type" => "ListItem", "position" => 3, "name" => $pageMeta['title'], "item" => $canonicalBase . "/blog/" . $slug];
        }

        $lastItem = end($crumbs)['item'];
        return [
            "@context" => "https://schema.org",
            "@type" => "BreadcrumbList",
            "@id" => $lastItem . "#breadcrumb",
            "itemListElement" => $crumbs
        ];
    }

    // BlogPosting for blog article
    if ($schemaType === 'BlogPosting' && (str_starts_with($pageKey, 'blog-') || str_starts_with($pageKey, 'blog:'))) {
        $slug = $pageMeta['blog_slug'] ?? str_replace(['blog-', 'blog:'], '', $pageKey);
        try {
            $db = getDb();
            $s = $db->prepare("SELECT * FROM blog_posts WHERE slug = :slug LIMIT 1");
            $s->execute([':slug' => $slug]);
            $p = $s->fetch(PDO::FETCH_ASSOC);
            if ($p) {
                return resolveBlogPostingSchema($p);
            }
        } catch (Throwable $e) {}
    }

    // 3. WebPage (Standard page entity across Homepage, About, Services, Contact, Blog Listing, and Individual Services)
    if ($schemaType === 'WebPage') {
        $homeUrl = rtrim($canonicalBase, '/');
        if ($pageKey === 'homepage') {
            return [
                "@context" => "https://schema.org",
                "@type" => "WebPage",
                "@id" => $homeUrl . "/#webpage",
                "url" => $homeUrl . "/",
                "name" => "MY UGC VIDEO — Premier UGC Video Production Agency",
                "description" => "High-performing user-generated content video ads, product demonstrations, and creator-led marketing campaigns.",
                "about" => ["@id" => $homeUrl . "/#organization"]
            ];
        }
        if ($pageKey === 'about') {
            return [
                "@context" => "https://schema.org",
                "@type" => "WebPage",
                "@id" => $canonicalBase . "/about#webpage",
                "url" => $canonicalBase . "/about",
                "name" => "About MY UGC VIDEO",
                "description" => "Discover MY UGC VIDEO — a premier platform bridging ambitious brands and authentic content creators to craft engaging, high-performing creator-led video content."
            ];
        }
        if ($pageKey === 'services') {
            return [
                "@context" => "https://schema.org",
                "@type" => "WebPage",
                "@id" => $canonicalBase . "/services#webpage",
                "url" => $canonicalBase . "/services",
                "name" => "UGC Video Production Services Directory",
                "description" => "Explore our comprehensive suite of user-generated content video production services, from performance video ads to unboxings and reviews."
            ];
        }
        if ($pageKey === 'contact') {
            return [
                "@context" => "https://schema.org",
                "@type" => "WebPage",
                "@id" => $canonicalBase . "/contact#webpage",
                "url" => $canonicalBase . "/contact",
                "name" => "Contact MY UGC VIDEO",
                "description" => "Contact channels and project inquiry form for MY UGC VIDEO production agency."
            ];
        }
        if ($pageKey === 'blog-listing') {
            return [
                "@context" => "https://schema.org",
                "@type" => "WebPage",
                "@id" => $canonicalBase . "/blogs#webpage",
                "url" => $canonicalBase . "/blogs",
                "name" => "The Creator Journal — UGC Insights, Trends & Strategy",
                "description" => "Explore in-depth articles on UGC video strategy, creator management, paid social performance, and e-commerce content marketing from MY UGC VIDEO."
            ];
        }
        if (str_starts_with($pageKey, 'service-')) {
            $slug = $pageMeta['service_slug'] ?? str_replace('service-', '', $pageKey);
            $pageUrl = $canonicalBase . '/services/' . $slug;
            $desc = "Professional " . $pageMeta['title'] . " delivered with high-converting creator-led content.";
            if (preg_match('/<meta\s+name=[\'"]description[\'"]\s+content=[\'"]([^\'"]+)[\'"]/i', $htmlContent, $dm)) {
                $desc = trim($dm[1]);
            }
            return [
                "@context" => "https://schema.org",
                "@type" => "WebPage",
                "@id" => $pageUrl . "#webpage",
                "url" => $pageUrl,
                "name" => $pageMeta['title'] . " — MY UGC VIDEO",
                "description" => $desc
            ];
        }
    }

    // 4. VideoObject (Homepage Hero Video Showcase)
    if ($schemaType === 'VideoObject') {
        if ($pageKey === 'homepage') {
            $homeUrl = rtrim($canonicalBase, '/');
            return [
                "@context" => "https://schema.org",
                "@type" => "VideoObject",
                "@id" => $homeUrl . "/#video-showcase",
                "name" => "Creator-Led Video Production — UGC Video Showcase",
                "description" => "Watch our creator-led video production preview showcasing authentic 9:16 vertical UGC video content crafted for direct-to-consumer brand campaigns.",
                "thumbnailUrl" => [
                    $homeUrl . "/images/hero/hero-ugc-production.jpg"
                ]
            ];
        }
        return null;
    }

    // 5. FAQPage schema (Strictly generated only when visible FAQs exist on page)
    if ($schemaType === 'FAQPage') {
        $faqs = extractFaqsFromHtmlContent($htmlContent);
        if (empty($faqs)) {
            return null;
        }

        $pageUrl = $canonicalBase . ($pageKey === 'services' ? '/services' : '/services/' . ($pageMeta['service_slug'] ?? str_replace('service-', '', $pageKey)));
        return [
            "@context" => "https://schema.org",
            "@type" => "FAQPage",
            "@id" => $pageUrl . "#faq",
            "mainEntity" => array_map(fn($f) => [
                "@type" => "Question",
                "name" => $f['question'],
                "acceptedAnswer" => ["@type" => "Answer", "text" => $f['answer']]
            ], $faqs)
        ];
    }

    // 6. Review schema (Special Review condition: strictly genuine data only; if not present, return null)
    if ($schemaType === 'Review') {
        return null;
    }

    // All unapproved/legacy schema types return null to prevent generation
    return null;
}

/**
 * Execute Complete Website-Wide Schema Audit
 * Returns structured metrics and page-by-page audit results
 */
function runWebsiteWideSchemaAudit(): array {
    $canonicalBase = function_exists('getLlmCanonicalBaseUrl') ? getLlmCanonicalBaseUrl() : 'https://myugcvideo.in';
    $db = getDb();
    $managedPages = getAllWebsiteManageablePages();

    // Fetch existing records in page_schemas
    $existingSchemas = [];
    try {
        $stmt = $db->query("SELECT * FROM page_schemas ORDER BY page_key ASC, id ASC");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $existingSchemas[$row['page_key']][] = $row;
        }
    } catch (Throwable $e) {
        $existingSchemas = [];
    }

    $pagesReport = [];
    $totalExisting = 0;
    $totalValid = 0;
    $totalInvalid = 0;
    $totalMissing = 0;
    $totalPublished = 0;
    $totalDraft = 0;
    $totalDuplicate = 0;

    foreach ($managedPages as $pKey => $pMeta) {
        $canonicalUrl = $pMeta['canonical_url'] ?? ($canonicalBase . ($pKey === 'homepage' ? '' : ($pKey === 'blog-listing' ? '/blogs' : '/' . cleanPublicPath($pMeta['file']))));
        $recommended = getPageRecommendedSchemaTypes($pKey);
        $configured = $existingSchemas[$pKey] ?? [];

        $configuredByType = [];
        $pageErrors = [];
        $seenTypes = [];

        foreach ($configured as $s) {
            $totalExisting++;
            $t = $s['schema_type'];
            if (isset($seenTypes[$t])) {
                $totalDuplicate++;
            }
            $seenTypes[$t] = true;

            $val = validateSchemaJsonLd($s['schema_data']);
            $isValid = $val['valid'];
            if ($isValid) {
                $totalValid++;
            } else {
                $totalInvalid++;
                $pageErrors[] = "{$t}: " . implode('; ', $val['errors']);
            }

            if ($s['status'] === 'published') {
                $totalPublished++;
            } else {
                $totalDraft++;
            }

            $configuredByType[$t] = [
                'id' => $s['id'],
                'name' => $s['schema_name'],
                'type' => $s['schema_type'],
                'status' => $s['status'],
                'valid' => $isValid,
                'errors' => $val['errors'] ?? [],
                'updated_at' => $s['updated_at'],
                'source' => 'Custom Page Schema'
            ];
        }

        // For Blog Articles: check if dynamic schemas or uploaded JSON are active
        $isBlog = !empty($pMeta['category']) && $pMeta['category'] === 'Blog Articles';
        if ($isBlog) {
            $isUploadMode = ($pMeta['schema_type'] ?? '') === 'upload' && !empty($pMeta['custom_schema']);

            if ($isUploadMode) {
                if (!isset($configuredByType['Custom']) && !isset($configuredByType['BlogPosting'])) {
                    $val = validateJsonLd($pMeta['custom_schema']);
                    $isValid = $val['valid'];
                    $totalExisting++;
                    if ($isValid) $totalValid++; else $totalInvalid++;
                    $totalPublished++;
                    $configuredByType['Custom (Uploaded JSON)'] = [
                        'id' => 'blog_' . ($pMeta['post_id'] ?? 0) . '_upload',
                        'name' => 'Uploaded Custom JSON-LD',
                        'type' => 'Custom',
                        'status' => 'published',
                        'valid' => $isValid,
                        'errors' => $val['errors'] ?? [],
                        'updated_at' => $pMeta['updated_at'] ?? date('Y-m-d H:i:s'),
                        'source' => 'Uploaded JSON File'
                    ];
                }
            } else {
                // Dynamic Recommended Schemas from Centralized Blog Schema
                $faqs = json_decode($pMeta['faqs_json'] ?? '[]', true) ?: [];
                $hasFaqs = false;
                foreach ($faqs as $f) {
                    if (!empty($f['question']) && !empty($f['answer'])) {
                        $hasFaqs = true;
                        break;
                    }
                }

                $dynTypes = ['Organization', 'BreadcrumbList', 'BlogPosting'];
                if ($hasFaqs) {
                    $dynTypes[] = 'FAQPage';
                }

                foreach ($dynTypes as $dt) {
                    if (!isset($configuredByType[$dt])) {
                        $totalExisting++;
                        $totalValid++;
                        $totalPublished++;
                        $configuredByType[$dt] = [
                            'id' => 'dyn_' . ($pMeta['post_id'] ?? 0) . '_' . strtolower($dt),
                            'name' => $pMeta['title'] . ' ' . $dt . ' (Dynamic)',
                            'type' => $dt,
                            'status' => 'published',
                            'valid' => true,
                            'errors' => [],
                            'updated_at' => $pMeta['updated_at'] ?? date('Y-m-d H:i:s'),
                            'source' => 'Dynamic Centralized Schema'
                        ];
                    }
                }
            }
        }

        $missingTypes = [];
        foreach ($recommended as $recType) {
            if ($isBlog && isset($configuredByType['Custom (Uploaded JSON)'])) {
                continue;
            }
            if (!isset($configuredByType[$recType])) {
                $missingTypes[] = $recType;
                $totalMissing++;
            }
        }

        // Determine Page Status
        $pageStatus = 'Already Correct';
        if (!empty($missingTypes)) {
            $pageStatus = 'Missing Recommended';
        } elseif (!empty($pageErrors)) {
            $pageStatus = 'Requires Fix';
        }

        $pagesReport[$pKey] = [
            'page_key' => $pKey,
            'title' => $pMeta['title'],
            'canonical_url' => $canonicalUrl,
            'category' => $pMeta['category'],
            'file' => $pMeta['file'],
            'recommended_types' => $recommended,
            'configured_schemas' => $configuredByType,
            'missing_types' => $missingTypes,
            'errors' => $pageErrors,
            'page_status' => $pageStatus,
            'has_drafts' => !empty(array_filter($configuredByType, fn($c) => $c['status'] === 'draft'))
        ];
    }

    return [
        'timestamp' => date('c'),
        'metrics' => [
            'total_pages' => count($managedPages),
            'existing_schemas' => $totalExisting,
            'valid_schemas' => $totalValid,
            'invalid_schemas' => $totalInvalid,
            'missing_schemas' => $totalMissing,
            'duplicate_schemas' => $totalDuplicate,
            'published_schemas' => $totalPublished,
            'draft_schemas' => $totalDraft
        ],
        'pages' => $pagesReport
    ];
}

/**
 * Automatically Create, Validate, Save, Publish and Sync all missing recommended schemas
 */
function autoCreateAndPublishAllMissingSchemas(): array {
    $db = getDb();
    $managedPages = getManagedStaticPages();
    $createdCount = 0;
    $updatedCount = 0;
    $errors = [];

    foreach ($managedPages as $pKey => $pMeta) {
        $recommended = getPageRecommendedSchemaTypes($pKey);

        // Remove obsolete / unapproved schema types for this page
        $recEscaped = implode("','", array_map('addslashes', $recommended));
        $delStmt = $db->prepare("DELETE FROM page_schemas WHERE page_key = :pk AND schema_type NOT IN ('$recEscaped')");
        $delStmt->execute([':pk' => $pKey]);

        foreach ($recommended as $recType) {
            // Check if already exists in DB
            $stmt = $db->prepare("SELECT id, status FROM page_schemas WHERE page_key = :pk AND schema_type = :st LIMIT 1");
            $stmt->execute([':pk' => $pKey, ':st' => $recType]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            // Generate Schema JSON
            $schemaData = buildAutomaticPageSchema($pKey, $recType);
            if (!$schemaData) {
                continue;
            }

            $jsonStr = json_encode($schemaData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            $val = validateSchemaJsonLd($jsonStr);
            if (!$val['valid']) {
                $errors[] = "Failed validation for {$pKey} > {$recType}: " . implode('; ', $val['errors']);
                continue;
            }

            $pageTitle = $pMeta['title'] ?? 'Page';
            $schemaName = $pageTitle . ' ' . $recType . ' Schema';
            if ($recType === 'Organization' && $pKey !== 'homepage') {
                $schemaName = 'Referenced Organization';
            }

            if ($existing) {
                // Update and ensure published
                $uStmt = $db->prepare("UPDATE page_schemas SET page_title = :pt, schema_name = :sn, schema_data = :sd, status = 'published', updated_at = NOW() WHERE id = :id");
                $uStmt->execute([
                    ':pt' => $pageTitle,
                    ':sn' => $schemaName,
                    ':sd' => $jsonStr,
                    ':id' => $existing['id']
                ]);
                $updatedCount++;
            } else {
                // Insert new published schema
                $iStmt = $db->prepare("INSERT INTO page_schemas (page_key, page_title, schema_name, schema_type, schema_data, status, created_at, updated_at) 
                                       VALUES (:pk, :pt, :sn, :st, :sd, 'published', NOW(), NOW())");
                $iStmt->execute([
                    ':pk' => $pKey,
                    ':pt' => $pageTitle,
                    ':sn' => $schemaName,
                    ':st' => $recType,
                    ':sd' => $jsonStr
                ]);
                $createdCount++;
            }
        }

        // Sync to physical file
        syncPublishedSchemasToStaticFile($pKey);
    }

    // Also sync blogs.html
    syncPublishedSchemasToStaticFile('blog-listing');
    $blogsHtmlPath = CMS_ROOT . DIRECTORY_SEPARATOR . 'blogs.html';
    if (file_exists($blogsHtmlPath)) {
        $schemas = getPublishedPageSchemas('blog-listing');
        if (!empty($schemas)) {
            $newSchemaBlock = "  <!-- Centralized Schema Manager JSON-LD -->\n";
            $hasWebSiteOnPage = false;
    foreach ($schemas as $chkS) {
        $chkDec = json_decode(trim($chkS['schema_data'] ?? ''), true);
        if (is_array($chkDec)) {
            $chkList = isset($chkDec['@graph']) && is_array($chkDec['@graph']) ? $chkDec['@graph'] : [$chkDec];
            foreach ($chkList as $ci) {
                if (is_array($ci) && (($ci['@type'] ?? '') === 'WebSite')) {
                    $hasWebSiteOnPage = true;
                    break 2;
                }
            }
        }
    }

    foreach ($schemas as $s) {
                $json = trim($s['schema_data']);
                if ($json !== '') {
                    $newSchemaBlock .= "  <script type=\"application/ld+json\">\n  " . $json . "\n  </script>\n";
                }
            }
            $c = file_get_contents($blogsHtmlPath);
            if (preg_match('/<!-- Centralized Schema Manager JSON-LD -->\s*(<script type="application\/ld\+json">.*?<\/script>\s*)+/s', $c)) {
                $c = preg_replace('/<!-- Centralized Schema Manager JSON-LD -->\s*(<script type="application\/ld\+json">.*?<\/script>\s*)+/s', $newSchemaBlock, $c, 1);
            } elseif (preg_match('/(<script type="application\/ld\+json">.*?<\/script>)/s', $c)) {
                $c = preg_replace('/(<script type="application\/ld\+json">.*?<\/script>)/s', $newSchemaBlock, $c, 1);
            }
            file_put_contents($blogsHtmlPath, $c);
        }
    }

    return [
        'success' => empty($errors),
        'created' => $createdCount,
        'updated' => $updatedCount,
        'errors' => $errors
    ];
}
