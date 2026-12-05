<?php
/**
 * MY UGC VIDEO — Reusable Dynamic Blog Schema Markup Builder
 * Shared identically by Admin -> Create Blog and Admin -> Edit Blog.
 */
if (!defined('CMS_ROOT')) {
    define('CMS_ROOT', dirname(__DIR__, 2));
}
require_once CMS_ROOT . '/includes/schema-renderer.php';

$bsbPostId = isset($postId) ? (int)$postId : 0;
$bsbMode = (($schemaType ?? 'recommended') === 'upload') ? 'upload' : 'recommended';
$bsbCentralOrg = function_exists('getCentralizedOrganizationSchema') ? getCentralizedOrganizationSchema() : [];
$bsbSavedState = ($bsbPostId > 0 && function_exists('getBlogSchemaBuilderState')) ? getBlogSchemaBuilderState($bsbPostId) : null;

$bsbInitialFaqs = [];
if (!empty($faqsJson)) {
    $decF = json_decode((string)$faqsJson, true);
    if (is_array($decF)) {
        $bsbInitialFaqs = array_values(array_filter($decF, fn($f) => !empty(trim($f['question'] ?? '')) && !empty(trim($f['answer'] ?? ''))));
    }
}

$bsbDefaultSelected = ['Organization', 'BreadcrumbList', 'BlogPosting'];
if (!empty($bsbInitialFaqs)) {
    $bsbDefaultSelected[] = 'FAQPage';
}

$bsbAllowedKeys = ['Organization', 'BreadcrumbList', 'BlogPosting', 'FAQPage', 'Custom'];
$bsbSelectedTypes = array_values(array_filter(
    $bsbSavedState['selected_types'] ?? $bsbDefaultSelected,
    fn($t) => in_array($t, $bsbAllowedKeys, true)
));
$bsbCustomFlags = $bsbSavedState['custom_flags'] ?? [];
$bsbSavedEditors = $bsbSavedState['editors'] ?? [];
$bsbOriginalPublishedAt = !empty($post['published_at']) ? date('c', strtotime((string)$post['published_at'])) : '';
$bsbExistingFeaturedImg = '';
if (!empty($post['featured_image'])) {
    $fi = trim((string)$post['featured_image']);
    $bsbExistingFeaturedImg = str_starts_with($fi, 'http') ? $fi : (rtrim(SITE_URL, '/') . '/' . ltrim($fi, '/'));
}

$bsbSchemaTypesCatalog = [
    ['key' => 'Organization',   'label' => 'Organization Schema', 'title' => 'Organization Schema Editor (JSON-LD)'],
    ['key' => 'BreadcrumbList', 'label' => 'Breadcrumb Schema',   'title' => 'Breadcrumb Schema Editor (JSON-LD)'],
    ['key' => 'BlogPosting',    'label' => 'BlogPosting Schema',  'title' => 'BlogPosting Schema Editor (JSON-LD)'],
    ['key' => 'FAQPage',        'label' => 'FAQ Schema',          'title' => 'FAQ Schema Editor (JSON-LD)'],
    ['key' => 'Custom',         'label' => 'Custom Schema',       'title' => 'Custom Schema Editor (JSON-LD)'],
];
?>
<!-- 1. Schema Markup Card (Reusable Create/Edit Builder) -->
<div class="panel" id="blogSchemaBuilderPanel" style="margin-top: 1.5rem;">
  <div class="panel-header">
    <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
      <h2 class="panel-title" style="margin-bottom: 0;">
        <svg fill="none" viewBox="0 0 24 24" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg>
        <span>Schema Markup</span>
      </h2>
      <span id="schemaStatusBadge" class="schema-status-badge badge-active">Active &amp; Validated</span>
    </div>
  </div>
  <div class="panel-body">
    <p class="form-hint" style="margin-top: 0; margin-bottom: 1.25rem;">
      Select the structured data mode for this blog article. Recommended mode dynamically generates Schema.org JSON-LD per selected type, or upload a custom JSON file.
    </p>

    <!-- Mode Selector: Option A vs Option B -->
    <div style="display: flex; gap: 1.75rem; margin-bottom: 1.25rem; flex-wrap: wrap;">
      <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; color: var(--text-white); font-weight: 600; font-size: 0.9rem;">
        <input type="radio" id="schemaModeRecommended" name="schema_type" value="recommended" <?= $bsbMode !== 'upload' ? 'checked' : '' ?> onchange="toggleSchemaMode('recommended')">
        <span>Option A: Recommended (Default)</span>
      </label>
      <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; color: var(--text-white); font-weight: 600; font-size: 0.9rem;">
        <input type="radio" id="schemaModeUpload" name="schema_type" value="upload" <?= $bsbMode === 'upload' ? 'checked' : '' ?> onchange="toggleSchemaMode('upload')">
        <span>Option B: Upload JSON File</span>
      </label>
    </div>

    <!-- Option A: Recommended Multi-Schema Builder -->
    <div id="recommendedSchemaSection" style="<?= $bsbMode === 'upload' ? 'display: none;' : '' ?>">
      <!-- Schema Selection Checkboxes -->
      <div class="schema-checkboxes-row" style="display: flex; flex-wrap: wrap; gap: 1rem 1.35rem; margin: 0.75rem 0 1.25rem; padding: 0.85rem 1rem; background: #001411; border: 1px solid var(--border-sage-subtle); border-radius: var(--radius-sm);">
        <?php foreach ($bsbSchemaTypesCatalog as $sItem):
          $isChecked = in_array($sItem['key'], $bsbSelectedTypes, true);
        ?>
          <label style="display: inline-flex; align-items: center; gap: 0.45rem; cursor: pointer; color: var(--text-white); font-size: 0.86rem; font-weight: 500;">
            <input type="checkbox" class="schema-checkbox" value="<?= e($sItem['key']) ?>" <?= $isChecked ? 'checked' : '' ?> onchange="bsbOnCheckboxChange(this)">
            <span><?= e($sItem['label']) ?></span>
          </label>
        <?php endforeach; ?>
      </div>

      <!-- Individual Schema Editors (Rendered Vertically, No Parent Heading) -->
      <div id="schemaEditorsContainer" style="display: flex; flex-direction: column; gap: 1rem; margin-bottom: 1.25rem;"></div>

      <!-- Combined Generated JSON-LD Preview -->
      <div id="autoSchemaPreviewContainer" style="position: relative; border-top: 1px solid var(--border-sage-subtle); padding-top: 1.15rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.5rem;">
          <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
            <span style="font-size: 0.84rem; font-family: var(--font-mono); color: var(--text-white); font-weight: 700;">Generated Schema JSON-LD (Read-Only Preview)</span>
            <span id="combinedSchemaValidationBadge" class="schema-status-badge badge-active" style="font-size: 0.72rem; padding: 0.15rem 0.5rem;">Valid Combined JSON-LD</span>
          </div>
          <button type="button" class="btn btn-secondary btn-sm" onclick="copyAutoSchemaJson()" style="padding: 0.25rem 0.65rem; font-size: 0.76rem;">
            Copy Combined JSON
          </button>
        </div>
        <div id="combinedSchemaErrorBox" style="display: none; margin-bottom: 0.5rem; padding: 0.55rem 0.8rem; border-radius: 6px; font-size: 0.78rem; font-family: var(--font-mono); background: rgba(255, 82, 82, 0.12); color: #ff8a8a; border: 1px solid rgba(255, 82, 82, 0.35);"></div>
        <pre id="autoSchemaPreview" class="schema-code-box" style="margin: 0; white-space: pre-wrap; word-break: break-word;"></pre>
      </div>
    </div>

    <!-- Option B: Upload JSON File View -->
    <div id="uploadSchemaSection" style="<?= $bsbMode === 'upload' ? '' : 'display: none;' ?>">
      <div id="schemaUploadAlert" style="display: none; margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 6px; font-size: 0.85rem; font-family: var(--font-mono); background: rgba(255, 82, 82, 0.15); color: #ff5252; border: 1px solid rgba(255, 82, 82, 0.4);"></div>

      <div id="uploadedSchemaCard" class="schema-file-card" style="<?= !empty($customSchema) ? 'display: flex;' : 'display: none;' ?>">
        <div class="schema-file-info">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--accent-mint)" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
          <div>
            <div id="schemaFileNameDisplay" style="font-weight: 700; color: #fff; font-size: 0.9rem;"><?= e($schemaFilename ?: 'custom-schema.json') ?></div>
            <div style="font-size: 0.74rem; color: var(--text-muted); display: flex; gap: 0.5rem; align-items: center; margin-top: 0.2rem;">
              <span id="schemaFileSizeDisplay"><?= !empty($customSchema) ? round(strlen($customSchema) / 1024, 1) . ' KB' : '0 KB' ?></span>
              <span>&bull;</span>
              <span style="color: var(--accent-mint); font-weight: 600;">Validated JSON-LD</span>
            </div>
          </div>
        </div>
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
          <button type="button" class="btn btn-secondary btn-sm" onclick="bsbImportUploadedIntoEditors()">Import into Editors</button>
          <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('schema_file_input').click()">Replace File</button>
          <button type="button" class="table-context-btn btn-danger-subtle" onclick="removeUploadedSchema()" style="padding: 0.35rem 0.65rem;">Remove</button>
        </div>
      </div>

      <div id="schemaDropzone" class="schema-dropzone" style="<?= !empty($customSchema) ? 'display: none;' : 'display: block;' ?>" onclick="document.getElementById('schema_file_input').click()">
        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="var(--accent-mint)" stroke-width="2" style="margin-bottom: 0.5rem;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        <div style="font-weight: 700; color: #fff; font-size: 0.92rem; margin-bottom: 0.25rem;">Click to upload JSON file (.json)</div>
        <div style="font-size: 0.78rem; color: var(--text-muted);">Must contain Schema.org structured data (max 500KB)</div>
      </div>

      <input type="file" id="schema_file_input" name="schema_upload" accept=".json,application/json" style="display: none;" onchange="handleSchemaFileUpload(event)">
      <input type="hidden" id="custom_schema" name="custom_schema" value="<?= e($customSchema ?? '') ?>">
      <input type="hidden" id="schema_filename" name="schema_filename" value="<?= e($schemaFilename ?? '') ?>">

      <div id="uploadedSchemaPreviewContainer" style="<?= !empty($customSchema) ? 'display: block;' : 'display: none;' ?>">
        <div style="font-size: 0.74rem; font-family: var(--font-mono); color: var(--text-muted); margin-bottom: 0.4rem;">Uploaded Schema JSON-LD (Formatted Preview)</div>
        <div id="uploadedSchemaPreview" class="schema-code-box"><?= e($customSchema ?? '') ?></div>
      </div>
    </div>

    <input type="hidden" id="schema_builder_state_json" name="schema_builder_state_json" value="">
  </div>
</div>

<script>
window.__BSB_CONFIG__ = {
  siteUrl: <?= json_encode(rtrim(function_exists('getLlmCanonicalBaseUrl') ? getLlmCanonicalBaseUrl() : 'https://myugcvideo.in', '/')) ?>,
  centralOrg: <?= json_encode($bsbCentralOrg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>,
  originalPublishedAt: <?= json_encode($bsbOriginalPublishedAt) ?>,
  existingFeaturedImg: <?= json_encode($bsbExistingFeaturedImg) ?>,
  catalog: <?= json_encode($bsbSchemaTypesCatalog, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>,
  selectedTypes: <?= json_encode(array_values($bsbSelectedTypes)) ?>,
  customFlags: <?= json_encode((object)$bsbCustomFlags) ?>,
  savedEditors: <?= json_encode((object)$bsbSavedEditors, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
};
</script>
<script>
(function() {
  const cfg = window.__BSB_CONFIG__ || {};
  const state = {
    mode: '<?= $bsbMode ?>',
    selectedTypes: Array.isArray(cfg.selectedTypes) ? cfg.selectedTypes.slice() : ['Organization', 'BreadcrumbList', 'BlogPosting'],
    customFlags: Object.assign({}, cfg.customFlags || {}),
    editors: Object.assign({}, cfg.savedEditors || {}),
    collapsed: {}
  };
  const draftCache = {};

  function getTitleMap() {
    const map = {};
    (cfg.catalog || []).forEach(c => { map[c.key] = c.title; });
    return map;
  }

  function getFormValues() {
    const titleEl = document.getElementById('title');
    const slugEl = document.getElementById('slug');
    const excerptEl = document.getElementById('excerpt');
    const metaDescEl = document.getElementById('meta_description');
    const authorEl = document.getElementById('author_name');
    const catEl = document.getElementById('category_id');
    const kwEl = document.getElementById('keywords');
    const canonicalEl = document.getElementById('canonical_url');

    const title = (titleEl && titleEl.value.trim()) || 'Untitled Article';
    const rawSlug = (slugEl && slugEl.value.trim()) || (typeof slugifyClient === 'function' ? slugifyClient(title) : 'article-slug');
    const slug = rawSlug || 'article-slug';
    const base = cfg.siteUrl || 'https://myugcvideo.in';
    const canonical = (canonicalEl && canonicalEl.value.trim()) ? canonicalEl.value.trim() : (base + '/blog/' + slug);
    const metaDesc = (metaDescEl && metaDescEl.value.trim()) || '';
    const excerpt = (excerptEl && excerptEl.value.trim()) || '';
    const description = metaDesc || excerpt;
    const author = (authorEl && authorEl.value.trim()) || '';
    const catName = (catEl && catEl.selectedIndex > 0) ? catEl.options[catEl.selectedIndex].text.trim() : '';
    const kwRaw = (kwEl && kwEl.value.trim()) || '';
    const kwClean = kwRaw ? kwRaw.split(',').map(s => s.trim().replace(/^#/, '')).filter(Boolean).join(', ') : '';

    let imageUrl = '';
    if (typeof uploadedDataUrl !== 'undefined' && uploadedDataUrl && !uploadedDataUrl.startsWith('data:')) {
      imageUrl = uploadedDataUrl;
    } else if (cfg.existingFeaturedImg) {
      imageUrl = cfg.existingFeaturedImg;
    }

    const validFaqs = (typeof faqs !== 'undefined' && Array.isArray(faqs))
      ? faqs.filter(f => (f.question || '').trim() && (f.answer || '').trim())
      : [];

    return { base, title, slug, canonical, description, author, catName, kwClean, imageUrl, validFaqs };
  }

  function buildTemplateObj(typeKey) {
    const v = getFormValues();
    if (typeKey === 'Organization') {
      return cfg.centralOrg && cfg.centralOrg['@type'] ? cfg.centralOrg : {
        '@context': 'https://schema.org',
        '@type': 'Organization',
        '@id': v.base + '/#organization',
        'name': 'MY UGC VIDEO',
        'url': v.base + '/'
      };
    }
    if (typeKey === 'BreadcrumbList') {
      return {
        '@context': 'https://schema.org',
        '@type': 'BreadcrumbList',
        '@id': v.canonical + '#breadcrumb',
        'itemListElement': [
          { '@type': 'ListItem', 'position': 1, 'name': 'Home', 'item': v.base + '/' },
          { '@type': 'ListItem', 'position': 2, 'name': 'Blogs', 'item': v.base + '/blogs' },
          { '@type': 'ListItem', 'position': 3, 'name': v.title, 'item': v.canonical }
        ]
      };
    }
    if (typeKey === 'BlogPosting') {
      const bp = {
        '@context': 'https://schema.org',
        '@type': 'BlogPosting',
        '@id': v.canonical + '#article',
        'mainEntityOfPage': { '@type': 'WebPage', '@id': v.canonical },
        'headline': v.title,
        'description': v.description,
        'url': v.canonical,
        'inLanguage': 'en-IN'
      };
      if (v.author) bp.author = { '@type': 'Person', 'name': v.author };
      const pubDate = cfg.originalPublishedAt || new Date().toISOString();
      if (pubDate) bp.datePublished = pubDate;
      if (v.imageUrl) bp.image = v.imageUrl;
      if (v.catName) bp.articleSection = v.catName;
      if (v.kwClean) bp.keywords = v.kwClean;
      return bp;
    }
    if (typeKey === 'FAQPage') {
      if (v.validFaqs.length === 0) return null;
      return {
        '@context': 'https://schema.org',
        '@type': 'FAQPage',
        '@id': v.canonical + '#faq',
        'mainEntity': v.validFaqs.map(f => ({
          '@type': 'Question',
          'name': f.question.trim(),
          'acceptedAnswer': { '@type': 'Answer', 'text': f.answer.trim() }
        }))
      };
    }
    return {
      '@context': 'https://schema.org',
      '@type': 'Thing',
      'name': v.title,
      'url': v.canonical
    };
  }

  function validateSingleJson(rawText, typeKey) {
    const trimmed = (rawText || '').trim();
    if (!trimmed) {
      if (typeKey === 'FAQPage') {
        return { valid: true, optionalEmpty: true, errors: [], warnings: ['Optional / Not Generated: Add valid FAQs below to generate FAQPage JSON-LD.'] };
      }
      return { valid: false, errors: ['JSON-LD cannot be empty.'], warnings: [] };
    }
    try {
      const parsed = JSON.parse(trimmed);
      if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
        return { valid: false, errors: ['Root JSON-LD must be a JSON object.'], warnings: [] };
      }
      const errors = [];
      const warnings = [];
      const ctx = parsed['@context'] ? JSON.stringify(parsed['@context']) : '';
      const hasGraph = Array.isArray(parsed['@graph']);
      if (!ctx.includes('schema.org') && !hasGraph) {
        errors.push('Missing "@context": "https://schema.org".');
      }
      if (!parsed['@type'] && !hasGraph) {
        errors.push('Missing "@type" or "@graph" declaration.');
      }
      if (typeKey === 'FAQPage' && (!Array.isArray(parsed.mainEntity) || parsed.mainEntity.length === 0)) {
        return { valid: true, optionalEmpty: true, errors: [], warnings: ['Optional / Not Generated: Empty FAQPage will not be emitted publicly.'] };
      }
      return { valid: errors.length === 0, parsed, errors, warnings };
    } catch (err) {
      return { valid: false, errors: ['JSON Syntax Error: ' + err.message], warnings: [] };
    }
  }

  function syncHiddenState() {
    const hidden = document.getElementById('schema_builder_state_json');
    if (hidden) {
      hidden.value = JSON.stringify({
        mode: state.mode,
        selected_types: state.selectedTypes,
        custom_flags: state.customFlags,
        editors: state.editors
      });
    }
  }

  function renderValidationBox(boxEl, res) {
    if (!boxEl) return;
    if (res.errors && res.errors.length > 0) {
      boxEl.innerHTML = '<span style="color:#ff8a8a;">✗ ' + res.errors.map(e => String(e)).join(' ') + '</span>';
    } else if (res.warnings && res.warnings.length > 0) {
      boxEl.innerHTML = '<span style="color:#fbbf24;">ℹ ' + res.warnings.join(' ') + '</span>';
    } else {
      boxEl.innerHTML = '<span style="color:#36D9B0;">✓ Valid JSON-LD</span>';
    }
  }

  function renderEditors() {
    const container = document.getElementById('schemaEditorsContainer');
    if (!container) return;
    const titleMap = getTitleMap();
    container.innerHTML = '';

    state.selectedTypes.forEach(typeKey => {
      const isCustom = !!state.customFlags[typeKey];
      if (!isCustom) {
        const tmpl = buildTemplateObj(typeKey);
        state.editors[typeKey] = tmpl ? JSON.stringify(tmpl, null, 2) : '';
      }

      const rawVal = state.editors[typeKey] || '';
      const isCollapsed = !!state.collapsed[typeKey];
      const valRes = validateSingleJson(rawVal, typeKey);

      const card = document.createElement('div');
      card.className = 'schema-editor-pane';
      card.dataset.schemaKey = typeKey;
      card.style.cssText = 'border: 1px solid var(--border-sage); border-radius: var(--radius-sm); background: #001411; padding: 0.9rem 1rem;';

      const header = document.createElement('div');
      header.style.cssText = 'display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: ' + (isCollapsed ? '0' : '0.6rem') + ';';

      const leftHead = document.createElement('div');
      leftHead.style.cssText = 'display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap;';
      const titleSpan = document.createElement('span');
      titleSpan.style.cssText = 'font-size: 0.84rem; font-family: var(--font-mono); color: var(--accent-mint); font-weight: 700;';
      titleSpan.textContent = titleMap[typeKey] || (typeKey + ' Schema Editor (JSON-LD)');

      const modeTag = document.createElement('span');
      modeTag.style.cssText = 'font-size: 0.68rem; padding: 0.1rem 0.45rem; border-radius: 4px; font-weight: 600; background: ' + (isCustom ? 'rgba(251,191,36,0.15)' : 'rgba(54,217,176,0.12)') + '; color: ' + (isCustom ? '#fbbf24' : '#36D9B0') + ';';
      modeTag.textContent = isCustom ? 'Manual Override' : 'Auto-Generated';
      leftHead.appendChild(titleSpan);
      leftHead.appendChild(modeTag);

      const btns = document.createElement('div');
      btns.style.cssText = 'display: flex; gap: 0.35rem; flex-wrap: wrap;';

      const mkBtn = (label, onClick) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'btn btn-secondary btn-sm';
        b.style.cssText = 'padding: 0.18rem 0.5rem; font-size: 0.72rem;';
        b.textContent = label;
        b.addEventListener('click', onClick);
        return b;
      };

      const valBox = document.createElement('div');
      valBox.style.cssText = 'margin-top: 0.45rem; font-size: 0.75rem; font-family: var(--font-mono);';
      renderValidationBox(valBox, valRes);

      const ta = document.createElement('textarea');
      ta.id = 'bsbEditor_' + typeKey;
      ta.className = 'form-control';
      ta.spellcheck = false;
      ta.style.cssText = 'font-family: var(--font-mono); font-size: 0.8rem; line-height: 1.55; min-height: 200px; background: #000b09; color: #a7dfcf; border-color: var(--border-sage); resize: vertical; white-space: pre;';
      ta.value = rawVal;
      ta.placeholder = (typeKey === 'FAQPage') ? 'Optional: Add FAQs in the FAQ Builder below or enter valid FAQPage JSON-LD...' : 'Enter valid JSON-LD...';
      ta.addEventListener('input', function() {
        state.customFlags[typeKey] = true;
        state.editors[typeKey] = ta.value;
        modeTag.style.background = 'rgba(251,191,36,0.15)';
        modeTag.style.color = '#fbbf24';
        modeTag.textContent = 'Manual Override';
        renderValidationBox(valBox, validateSingleJson(ta.value, typeKey));
        refreshCombinedPreview();
      });

      btns.appendChild(mkBtn('Validate', () => {
        renderValidationBox(valBox, validateSingleJson(ta.value, typeKey));
        refreshCombinedPreview();
      }));
      btns.appendChild(mkBtn('Copy JSON', () => {
        navigator.clipboard.writeText(ta.value || '').then(() => alert(typeKey + ' JSON copied!'));
      }));
      btns.appendChild(mkBtn('Reset to Generated Template', () => {
        state.customFlags[typeKey] = false;
        const tmpl = buildTemplateObj(typeKey);
        const formatted = tmpl ? JSON.stringify(tmpl, null, 2) : '';
        state.editors[typeKey] = formatted;
        ta.value = formatted;
        modeTag.style.background = 'rgba(54,217,176,0.12)';
        modeTag.style.color = '#36D9B0';
        modeTag.textContent = 'Auto-Generated';
        renderValidationBox(valBox, validateSingleJson(formatted, typeKey));
        refreshCombinedPreview();
      }));
      btns.appendChild(mkBtn(isCollapsed ? 'Expand' : 'Collapse', () => {
        state.collapsed[typeKey] = !state.collapsed[typeKey];
        renderEditors();
      }));

      header.appendChild(leftHead);
      header.appendChild(btns);
      card.appendChild(header);

      const bodyWrap = document.createElement('div');
      bodyWrap.style.display = isCollapsed ? 'none' : 'block';
      bodyWrap.appendChild(ta);
      bodyWrap.appendChild(valBox);
      card.appendChild(bodyWrap);
      container.appendChild(card);
    });

    refreshCombinedPreview();
  }

  function refreshCombinedPreview() {
    const previewEl = document.getElementById('autoSchemaPreview');
    const badgeEl = document.getElementById('combinedSchemaValidationBadge');
    const errBox = document.getElementById('combinedSchemaErrorBox');
    const statusBadge = document.getElementById('schemaStatusBadge');
    if (!previewEl) return;

    const graph = [];
    const seenGraphKeys = new Set();
    const errors = [];
    const pushGraphNode = (item) => {
      if (!item || typeof item !== 'object') return;
      const copy = Object.assign({}, item);
      delete copy['@context'];
      const t = Array.isArray(copy['@type']) ? copy['@type'].join(',') : (copy['@type'] || '');
      const id = copy['@id'] || '';
      const singleton = ['Organization', 'BreadcrumbList', 'BlogPosting'].includes(t);
      const dedupKey = singleton ? (t + '::' + id) : (id ? (t + '::' + id) : '');
      if (dedupKey && seenGraphKeys.has(dedupKey)) return;
      if (dedupKey) seenGraphKeys.add(dedupKey);
      graph.push(copy);
    };
    state.selectedTypes.forEach(typeKey => {
      const raw = state.editors[typeKey] || '';
      const res = validateSingleJson(raw, typeKey);
      if (res.optionalEmpty) {
        return;
      }
      if (!res.valid) {
        errors.push(typeKey + ': ' + res.errors.join(', '));
        return;
      }
      if (res.parsed) {
        if (Array.isArray(res.parsed['@graph'])) {
          res.parsed['@graph'].forEach(pushGraphNode);
        } else {
          pushGraphNode(res.parsed);
        }
      }
    });

    const combined = { '@context': 'https://schema.org', '@graph': graph };
    previewEl.textContent = JSON.stringify(combined, null, 2);

    if (errors.length > 0) {
      if (badgeEl) {
        badgeEl.className = 'schema-status-badge badge-error';
        badgeEl.textContent = errors.length + ' Validation Error(s)';
      }
      if (errBox) {
        errBox.style.display = 'block';
        errBox.textContent = errors.join(' | ');
      }
      if (statusBadge && state.mode === 'recommended') {
        statusBadge.className = 'schema-status-badge badge-error';
        statusBadge.textContent = 'Validation Error';
      }
    } else {
      if (badgeEl) {
        badgeEl.className = 'schema-status-badge badge-active';
        badgeEl.textContent = 'Valid Combined JSON-LD (' + graph.length + ' entities)';
      }
      if (errBox) errBox.style.display = 'none';
      if (statusBadge && state.mode === 'recommended') {
        statusBadge.className = 'schema-status-badge badge-active';
        statusBadge.style.background = '';
        statusBadge.style.color = '';
        statusBadge.style.borderColor = '';
        statusBadge.textContent = 'Active & Validated';
      }
    }
    syncHiddenState();
  }

  window.bsbOnCheckboxChange = function(cb) {
    const typeKey = cb.value;
    if (cb.checked) {
      if (!state.selectedTypes.includes(typeKey)) {
        state.selectedTypes.push(typeKey);
      }
      if (draftCache[typeKey]) {
        state.editors[typeKey] = draftCache[typeKey].json;
        state.customFlags[typeKey] = draftCache[typeKey].custom;
      }
    } else {
      if (state.customFlags[typeKey]) {
        if (!confirm('Remove "' + typeKey + '" from this blog? Your custom edits will be hidden from output.')) {
          cb.checked = true;
          return;
        }
      }
      draftCache[typeKey] = { json: state.editors[typeKey] || '', custom: !!state.customFlags[typeKey] };
      state.selectedTypes = state.selectedTypes.filter(t => t !== typeKey);
    }
    renderEditors();
  };

  window.updateLiveSchema = function() {
    if (state.mode !== 'recommended') {
      if (typeof validateUploadedSchemaState === 'function') validateUploadedSchemaState();
      return;
    }
    renderEditors();
  };

  window.toggleSchemaMode = function(mode) {
    state.mode = (mode === 'upload' || mode === 'custom') ? 'upload' : 'recommended';
    const rRec = document.getElementById('schemaModeRecommended');
    const rUp = document.getElementById('schemaModeUpload');
    if (rRec) rRec.checked = (state.mode === 'recommended');
    if (rUp) rUp.checked = (state.mode === 'upload');
    const sRec = document.getElementById('recommendedSchemaSection');
    const sUp = document.getElementById('uploadSchemaSection');
    if (sRec) sRec.style.display = (state.mode === 'recommended') ? 'block' : 'none';
    if (sUp) sUp.style.display = (state.mode === 'upload') ? 'block' : 'none';
    syncHiddenState();
    if (state.mode === 'recommended') {
      renderEditors();
    } else {
      window.validateUploadedSchemaState();
    }
  };

  window.copyAutoSchemaJson = function() {
    const text = document.getElementById('autoSchemaPreview').textContent;
    navigator.clipboard.writeText(text).then(() => alert('Combined Schema JSON-LD copied to clipboard!'));
  };

  window.handleSchemaFileUpload = function(event) {
    const file = event.target.files[0];
    if (!file) return;
    if (!file.name.toLowerCase().endsWith('.json')) {
      window.showSchemaUploadError('Invalid file format. Only .json files are accepted.');
      return;
    }
    if (file.size > 524288) {
      window.showSchemaUploadError('File size exceeds maximum allowed 500KB.');
      return;
    }
    const existingCustom = (document.getElementById('custom_schema').value || '').trim();
    if (existingCustom && !confirm('Replace the currently uploaded JSON-LD file with "' + file.name + '"?')) {
      event.target.value = '';
      return;
    }
    const reader = new FileReader();
    reader.onload = function(e) {
      try {
        const parsed = JSON.parse(e.target.result);
        if (!parsed || typeof parsed !== 'object') throw new Error('Root JSON must be an object.');
        const ctx = parsed['@context'] ? JSON.stringify(parsed['@context']) : '';
        const hasGraph = Array.isArray(parsed['@graph']);
        if (!ctx.includes('schema.org') && !hasGraph) throw new Error('Missing "@context": "https://schema.org".');
        if (!parsed['@type'] && !hasGraph) throw new Error('Missing "@type" or "@graph" declaration.');
        const formatted = JSON.stringify(parsed, null, 2);
        document.getElementById('custom_schema').value = formatted;
        document.getElementById('schema_filename').value = file.name;
        document.getElementById('schemaFileNameDisplay').textContent = file.name;
        document.getElementById('schemaFileSizeDisplay').textContent = (file.size / 1024).toFixed(1) + ' KB';
        document.getElementById('uploadedSchemaCard').style.display = 'flex';
        document.getElementById('schemaDropzone').style.display = 'none';
        document.getElementById('uploadedSchemaPreview').textContent = formatted;
        document.getElementById('uploadedSchemaPreviewContainer').style.display = 'block';
        document.getElementById('schemaUploadAlert').style.display = 'none';
        const badge = document.getElementById('schemaStatusBadge');
        badge.className = 'schema-status-badge badge-active';
        badge.textContent = 'Active & Validated';
      } catch (err) {
        window.showSchemaUploadError('Schema Validation Error: ' + err.message);
      }
    };
    reader.readAsText(file);
  };

  window.bsbImportUploadedIntoEditors = function() {
    const raw = (document.getElementById('custom_schema').value || '').trim();
    if (!raw) return;
    const hasCustomEdits = Object.values(state.customFlags).some(Boolean);
    if (hasCustomEdits && !confirm('Importing entities into Option A editors will replace matching custom editor overrides. Continue?')) {
      return;
    }
    try {
      const parsed = JSON.parse(raw);
      const nodes = Array.isArray(parsed['@graph']) ? parsed['@graph'] : [parsed];
      const allowed = (cfg.catalog || []).map(c => c.key);
      nodes.forEach(n => {
        if (!n || typeof n !== 'object') return;
        let t = Array.isArray(n['@type']) ? n['@type'][0] : (n['@type'] || 'Custom');
        if (!allowed.includes(t)) t = 'Custom';
        if (!state.selectedTypes.includes(t)) state.selectedTypes.push(t);
        const withCtx = Object.assign({ '@context': 'https://schema.org' }, n);
        state.editors[t] = JSON.stringify(withCtx, null, 2);
        state.customFlags[t] = true;
      });
      document.querySelectorAll('.schema-checkbox').forEach(cb => {
        cb.checked = state.selectedTypes.includes(cb.value);
      });
      window.toggleSchemaMode('recommended');
    } catch (err) {
      alert('Import failed: ' + err.message);
    }
  };

  window.removeUploadedSchema = function() {
    document.getElementById('custom_schema').value = '';
    document.getElementById('schema_filename').value = '';
    document.getElementById('schema_file_input').value = '';
    document.getElementById('uploadedSchemaCard').style.display = 'none';
    document.getElementById('uploadedSchemaPreviewContainer').style.display = 'none';
    document.getElementById('schemaDropzone').style.display = 'block';
    document.getElementById('schemaUploadAlert').style.display = 'none';
    window.toggleSchemaMode('recommended');
  };

  window.showSchemaUploadError = function(msg) {
    const alertBox = document.getElementById('schemaUploadAlert');
    alertBox.style.display = 'block';
    alertBox.textContent = msg;
    const badge = document.getElementById('schemaStatusBadge');
    badge.className = 'schema-status-badge badge-error';
    badge.textContent = 'Validation Error';
  };

  window.validateUploadedSchemaState = function() {
    const customVal = (document.getElementById('custom_schema').value || '').trim();
    const alertBox = document.getElementById('schemaUploadAlert');
    const badge = document.getElementById('schemaStatusBadge');
    if (!customVal) {
      alertBox.style.display = 'none';
      badge.className = 'schema-status-badge';
      badge.style.background = 'rgba(255, 193, 7, 0.15)';
      badge.style.color = '#ffc107';
      badge.style.borderColor = 'rgba(255, 193, 7, 0.4)';
      badge.textContent = 'Awaiting JSON File';
      return;
    }
    try {
      const parsed = JSON.parse(customVal);
      const ctx = parsed['@context'] ? JSON.stringify(parsed['@context']) : '';
      const hasGraph = Array.isArray(parsed['@graph']);
      if (!ctx.includes('schema.org') && !hasGraph) throw new Error('Missing "@context": "https://schema.org"');
      alertBox.style.display = 'none';
      badge.className = 'schema-status-badge badge-active';
      badge.style.background = '';
      badge.style.color = '';
      badge.style.borderColor = '';
      badge.textContent = 'Active & Validated';
    } catch (err) {
      window.showSchemaUploadError('Validation Error: ' + err.message);
    }
  };

  document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    if (form) {
      form.addEventListener('submit', syncHiddenState);
    }
    if (state.mode === 'recommended') {
      renderEditors();
    } else {
      window.validateUploadedSchemaState();
    }
  });
})();
</script>
