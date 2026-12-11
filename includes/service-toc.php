<?php
/**
 * Reusable Table of Contents (TOC) generator for /services and /services/{slug} pages.
 * Dynamically extracts actual content sections (<section id="..."> with <h2>) from the page HTML.
 */

function getServiceTocIconSvg(string $id, string $title): string {
    $haystack = strtolower($id . ' ' . $title);
    if (str_contains($haystack, 'faq') || str_contains($haystack, 'question')) {
        return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';
    }
    if (str_contains($haystack, 'why') || str_contains($haystack, 'benefit') || str_contains($haystack, 'advantage') || str_contains($haystack, 'trust')) {
        return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>';
    }
    if (str_contains($haystack, 'process') || str_contains($haystack, 'workflow') || str_contains($haystack, 'step')) {
        return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>';
    }
    if (str_contains($haystack, 'philosophy') || str_contains($haystack, 'approach') || str_contains($haystack, 'creative')) {
        return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>';
    }
    if (str_contains($haystack, 'spec') || str_contains($haystack, 'format') || str_contains($haystack, 'deliverable')) {
        return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>';
    }
    if (str_contains($haystack, 'industr') || str_contains($haystack, 'brand') || str_contains($haystack, 'niche')) {
        return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
    }
    return '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>';
}

function injectServicePageToc(string $html, string $pageKey): string {
    if ($pageKey !== 'services' && !str_starts_with($pageKey, 'service-')) {
        return $html;
    }
    if (str_contains($html, 'id="services-toc"')) {
        return $html;
    }

    $mainPos = stripos($html, '<main');
    if ($mainPos === false) {
        return $html;
    }

    // Locate the end of the first <section> (hero) inside <main>
    if (!preg_match('#<section\b[^>]*>.*?</section>#is', $html, $heroMatch, PREG_OFFSET_CAPTURE, $mainPos)) {
        return $html;
    }
    $insertPos = $heroMatch[0][1] + strlen($heroMatch[0][0]);

    // Extract subsequent <section id="..."> blocks that have an <h2>
    $afterHero = substr($html, $insertPos);
    if (!preg_match_all('#<section\b([^>]*)>(.*?)</section>#is', $afterHero, $secMatches, PREG_SET_ORDER)) {
        return $html;
    }

    $items = [];
    foreach ($secMatches as $sec) {
        $attrs = $sec[1];
        $body  = $sec[2];

        if (!preg_match('/\bid=["\']([^"\']+)["\']/i', $attrs, $idM)) {
            continue;
        }
        $secId = trim($idM[1]);
        if ($secId === '' || $secId === 'services-toc') {
            continue;
        }

        if (!preg_match('#<h2\b[^>]*>(.*?)</h2>#is', $body, $h2M)) {
            continue;
        }
        $title = trim(html_entity_decode(strip_tags($h2M[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $title = preg_replace('/\s+/', ' ', $title);
        if ($title === '') {
            continue;
        }

        $eyebrow = '';
        if (preg_match('#<span\b[^>]*class=["\'][^"\']*\beyebrow\b[^"\']*["\'][^>]*>(.*?)</span>#is', $body, $ebM)) {
            $eyebrow = strtoupper(trim(html_entity_decode(strip_tags($ebM[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        }
        if ($eyebrow === '') {
            $eyebrow = strtoupper(str_replace(['-', '_'], ' ', $secId));
        }

        $items[] = [
            'id'      => $secId,
            'eyebrow' => $eyebrow,
            'title'   => $title,
            'icon'    => getServiceTocIconSvg($secId, $title),
        ];
    }

    $count = count($items);
    if ($count < 2) {
        return $html;
    }

    $cardsHtml = '';
    foreach ($items as $idx => $item) {
        $num = str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT);
        $activeClass = $idx === 0 ? ' is-active' : '';
        $idEsc = htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8');
        $eyebrowEsc = htmlspecialchars($item['eyebrow'], ENT_QUOTES, 'UTF-8');
        $titleEsc = htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8');

        $cardsHtml .= <<<HTML
          <a href="#{$idEsc}" class="services-toc-card{$activeClass}" data-toc-target="{$idEsc}">
            <div class="services-toc-card-top">
              <span class="services-toc-num">{$num}</span>
              <span class="services-toc-icon">{$item['icon']}</span>
            </div>
            <span class="services-toc-eyebrow">{$eyebrowEsc}</span>
            <span class="services-toc-card-title">{$titleEsc}</span>
            <div class="services-toc-card-foot">
              <span>Jump to Section</span>
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </div>
          </a>

HTML;
    }

    $tocBlock = <<<HTML

    <section class="services-toc-section" id="services-toc" aria-label="Table of Contents">
      <div class="container">
        <div class="services-toc-shell">
          <div class="services-toc-header">
            <div class="services-toc-header-left">
              <span class="services-toc-badge">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
                PAGE NAVIGATION
              </span>
              <h2 class="services-toc-title font-display">Table of Contents</h2>
              <p class="services-toc-subtitle">Direct access to all {$count} core sections of this page.</p>
            </div>
            <div class="services-toc-header-right">
              <span class="services-toc-count">{$count} Core Sections</span>
              <button type="button" class="services-toc-toggle" id="servicesTocToggle" aria-expanded="true" aria-controls="servicesTocGrid">
                <span class="services-toc-toggle-text">Hide Outline</span>
                <svg class="services-toc-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="18 15 12 9 6 15"/></svg>
              </button>
            </div>
          </div>
          <div class="services-toc-divider"></div>
          <div class="services-toc-grid" id="servicesTocGrid">
{$cardsHtml}          </div>
        </div>
      </div>
    </section>

HTML;

    return substr($html, 0, $insertPos) . $tocBlock . substr($html, $insertPos);
}
