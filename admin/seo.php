<?php
require_once __DIR__ . '/includes/auth.php';

$defaults = get_default_page_seo();
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Enforce strict RBAC on GET sub-actions upfront
if ($action === 'create_page') {
    require_permission('custom_pages', 'create');
} elseif ($action === 'edit_page') {
    require_permission('custom_pages', 'edit');
} elseif ($action === 'toggle_page') {
    require_permission('custom_pages', 'edit');
} elseif ($action === 'delete_custom_page') {
    require_permission('custom_pages', 'delete');
}

// -------------------------------------------------------------
// Handle GET Toggle / Move / Delete Actions (with RBAC + CSRF)
// -------------------------------------------------------------
if ($action === 'toggle_page' && $id > 0) {
    require_permission('custom_pages', 'edit');
    verify_csrf();
    $page = get_custom_page_by_id($id);
    if (!$page) {
        if (is_admin_ajax_request()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Page not found.']);
            exit;
        }
        set_flash('danger', 'Page not found.');
        header('Location: seo');
        exit;
    }

    $oldStatus = ($page['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
    $newStatus = $oldStatus === 'published' ? 'draft' : 'published';
    $page['status'] = $newStatus;
    $saved = save_custom_page($page);

    $isPubInt = $newStatus === 'published' ? 1 : 0;
    $msg = $isPubInt
        ? 'Page "' . ($page['title'] ?? '') . '" is now Published (accessible publicly).'
        : 'Page "' . ($page['title'] ?? '') . '" is now Draft (hidden from public).';

    log_activity(
        'STATUS_CHANGE',
        'custom_pages',
        $id,
        ($isPubInt ? 'Published' : 'Unpublished') . " custom page '" . ($page['title'] ?? "#{$id}") . "'",
        ['status' => $oldStatus],
        ['status' => $newStatus]
    );

    if (is_admin_ajax_request()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'        => true,
            'is_active' => $isPubInt,
            'label'     => $isPubInt ? 'Published' : 'Draft',
            'message'   => $msg
        ]);
        exit;
    }

    set_flash('success', $msg);
    header('Location: seo');
    exit;
}

if ($action === 'delete_custom_page' && $id > 0) {
    require_permission('custom_pages', 'delete');
    verify_csrf();
    $oldPage = get_custom_page_by_id($id);
    if ($oldPage) {
        delete_custom_page($id);
        log_activity('DELETE', 'custom_pages', $id, "Deleted custom page '" . ($oldPage['title'] ?? "#{$id}") . "'", $oldPage, null);
        set_flash('success', 'Dynamic page "' . ($oldPage['title'] ?? '') . '" deleted successfully.');
    } else {
        set_flash('danger', 'Page not found.');
    }
    header('Location: seo');
    exit;
}

// -------------------------------------------------------------
// Handle POST Submissions
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $actionType = $_POST['action_type'] ?? 'save_all';

    // A. Save / Create Custom Dynamic Page
    if ($actionType === 'save_custom_page') {
        $cpId = !empty($_POST['custom_page_id']) ? (int)$_POST['custom_page_id'] : 0;
        if ($cpId > 0) {
            require_permission('custom_pages', 'edit');
            $oldPage = get_custom_page_by_id($cpId);
            if (!$oldPage) {
                set_flash('danger', 'Custom page not found.');
                header('Location: seo');
                exit;
            }
        } else {
            require_permission('custom_pages', 'create');
            $oldPage = null;
        }

        $title = trim((string)($_POST['title'] ?? ''));
        $rawSlug = trim((string)($_POST['slug'] ?? ''));
        $slug = normalize_page_slug($rawSlug !== '' ? $rawSlug : $title);
        $metaTitle = trim((string)($_POST['meta_title'] ?? ''));
        if ($metaTitle === '' && $title !== '') {
            $metaTitle = $title . ' | Varion Consulting';
        }
        $metaDesc = trim((string)($_POST['meta_desc'] ?? ''));
        $metaKeywords = trim((string)($_POST['meta_keywords'] ?? ''));
        $content = sanitize_custom_page_html($_POST['content'] ?? '');
        $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
        $showInHeader = !empty($_POST['show_in_header']) ? 1 : 0;

        $backUrl = $cpId > 0 ? ('seo?action=edit_page&id=' . $cpId) : 'seo?action=create_page';
        $oldForm = [
            'title' => $title,
            'slug' => $rawSlug !== '' ? $rawSlug : $slug,
            'meta_title' => trim((string)($_POST['meta_title'] ?? '')),
            'meta_desc' => $metaDesc,
            'meta_keywords' => $metaKeywords,
            'content' => (string)($_POST['content'] ?? ''),
            'status' => $status,
            'show_in_header' => $showInHeader
        ];

        if ($title === '') {
            $_SESSION['seo_page_form_old'] = $oldForm;
            set_flash('danger', 'Page Title is required.');
            header('Location: ' . $backUrl);
            exit;
        }

        if ($slug === '' || strlen($slug) < 2) {
            $_SESSION['seo_page_form_old'] = $oldForm;
            set_flash('danger', 'Please enter a valid URL slug (at least 2 letters/numbers).');
            header('Location: ' . $backUrl);
            exit;
        }

        if (!is_custom_page_slug_available($slug, $cpId > 0 ? $cpId : null)) {
            $_SESSION['seo_page_form_old'] = $oldForm;
            set_flash('danger', "The URL slug '{$slug}' is already in use or reserved by an existing route. Please choose a unique slug.");
            header('Location: ' . $backUrl);
            exit;
        }

        unset($_SESSION['seo_page_form_old']);

        $payload = [
            'id'             => $cpId > 0 ? $cpId : null,
            'title'          => $title,
            'slug'           => $slug,
            'meta_title'     => $metaTitle,
            'meta_desc'      => $metaDesc,
            'meta_keywords'  => $metaKeywords,
            'content'        => $content,
            'status'         => $status,
            'show_in_header' => $showInHeader,
            'created_by'     => (int)($_SESSION['admin_user_id'] ?? 1)
        ];

        $savedPage = save_custom_page($payload);
        $savedId = (int)($savedPage['id'] ?? $cpId);

        if (has_permission('header_menu', 'edit') || has_permission('header_menu', 'create')) {
            sync_custom_page_header_menu($savedId, $title, $slug, $showInHeader);
        }

        log_activity(
            $cpId > 0 ? 'UPDATE' : 'CREATE',
            'custom_pages',
            $savedId,
            ($cpId > 0 ? 'Updated' : 'Created') . " dynamic page '{$title}' (/{$slug})",
            $oldPage,
            $savedPage
        );

        set_flash('success', 'Page "' . $title . '" ' . ($cpId > 0 ? 'updated' : 'created') . ' successfully!');
        header('Location: seo');
        exit;
    }

    // B. Reset System Page SEO to Default
    if ($actionType === 'reset_page') {
        require_permission('seo', 'edit');
        $resetKey = trim($_POST['page_key'] ?? '');
        if ($resetKey && isset($defaults[$resetKey])) {
            $oldMap = get_all_page_seo();
            $oldRow = $oldMap[$resetKey] ?? null;
            save_page_seo($resetKey, $defaults[$resetKey]);
            log_activity('UPDATE', 'seo', $resetKey, "Reset SEO metadata for '{$resetKey}' to default", $oldRow, $defaults[$resetKey]);
            set_flash('success', 'SEO metadata for "' . ($defaults[$resetKey]['page_name'] ?? $resetKey) . '" reset to default.');
        }
        header('Location: seo');
        exit;
    }

    // D. Save Single Page SEO via Modal (built-in OR custom page)
    if ($actionType === 'save_page') {
        $pageKey = trim($_POST['page_key'] ?? '');
        if (strpos($pageKey, 'custom_page:') === 0) {
            require_permission('custom_pages', 'edit');
            $targetCpId = (int)substr($pageKey, strlen('custom_page:'));
            $cpRow = $targetCpId > 0 ? get_custom_page_by_id($targetCpId) : null;
            if ($cpRow) {
                $oldDiff = [
                    'meta_title'    => $cpRow['meta_title'] ?? '',
                    'meta_desc'     => $cpRow['meta_desc'] ?? '',
                    'meta_keywords' => $cpRow['meta_keywords'] ?? ''
                ];
                $cpRow['meta_title'] = trim($_POST['meta_title'] ?? '');
                $cpRow['meta_desc'] = trim($_POST['meta_desc'] ?? '');
                $cpRow['meta_keywords'] = trim($_POST['meta_keywords'] ?? '');
                save_custom_page($cpRow);
                log_activity(
                    'UPDATE',
                    'custom_pages',
                    $targetCpId,
                    'Updated SEO metadata for custom page "' . ($cpRow['title'] ?? '') . '"',
                    $oldDiff,
                    ['meta_title' => $cpRow['meta_title'], 'meta_desc' => $cpRow['meta_desc'], 'meta_keywords' => $cpRow['meta_keywords']]
                );
                set_flash('success', 'SEO metadata updated for "' . ($cpRow['title'] ?? '') . '"!');
            } else {
                set_flash('danger', 'Custom page not found.');
            }
            header('Location: seo');
            exit;
        }

        require_permission('seo', 'edit');
        if ($pageKey && isset($defaults[$pageKey])) {
            $oldMap = get_all_page_seo();
            $prev = $oldMap[$pageKey] ?? [];
            $newPayload = [
                'page_name'     => $defaults[$pageKey]['page_name'],
                'meta_title'    => trim($_POST['meta_title'] ?? ''),
                'meta_desc'     => trim($_POST['meta_desc'] ?? ''),
                'meta_keywords' => trim($_POST['meta_keywords'] ?? '')
            ];

            $oldDiff = [
                'meta_title'    => $prev['meta_title'] ?? '',
                'meta_desc'     => $prev['meta_desc'] ?? '',
                'meta_keywords' => $prev['meta_keywords'] ?? ''
            ];

            save_page_seo($pageKey, $newPayload);
            log_activity(
                'UPDATE',
                'seo',
                $pageKey,
                'Updated SEO metadata for "' . $newPayload['page_name'] . '"',
                $oldDiff,
                $newPayload
            );
            set_flash('success', 'SEO metadata updated for "' . $newPayload['page_name'] . '" and synchronized with the database!');
        } else {
            set_flash('danger', 'Invalid SEO page selected.');
        }
        header('Location: seo');
        exit;
    }

    // E. Legacy Bulk Save
    require_permission('seo', 'edit');
    $oldMap = get_all_page_seo();
    $postedSeo = $_POST['seo'] ?? [];
    $updatedCount = 0;
    $changedPages = [];
    if (is_array($postedSeo)) {
        foreach ($postedSeo as $pageKey => $fields) {
            if (!isset($defaults[$pageKey]) || !is_array($fields)) {
                continue;
            }
            $newPayload = [
                'page_name'     => $defaults[$pageKey]['page_name'],
                'meta_title'    => trim($fields['meta_title'] ?? ''),
                'meta_desc'     => trim($fields['meta_desc'] ?? ''),
                'meta_keywords' => trim($fields['meta_keywords'] ?? '')
            ];
            $prev = $oldMap[$pageKey] ?? [];
            if (
                ($prev['meta_title'] ?? '') !== $newPayload['meta_title'] ||
                ($prev['meta_desc'] ?? '') !== $newPayload['meta_desc'] ||
                ($prev['meta_keywords'] ?? '') !== $newPayload['meta_keywords']
            ) {
                $changedPages[$pageKey] = [
                    'old' => [
                        'meta_title'    => $prev['meta_title'] ?? '',
                        'meta_desc'     => $prev['meta_desc'] ?? '',
                        'meta_keywords' => $prev['meta_keywords'] ?? ''
                    ],
                    'new' => $newPayload
                ];
            }
            save_page_seo($pageKey, $newPayload);
            $updatedCount++;
        }
    }

    if (!empty($changedPages)) {
        log_activity(
            'UPDATE',
            'seo',
            implode(',', array_keys($changedPages)),
            'Updated SEO metadata for ' . count($changedPages) . ' page(s)',
            array_map(function ($x) { return $x['old']; }, $changedPages),
            array_map(function ($x) { return $x['new']; }, $changedPages)
        );
    } else {
        log_activity('UPDATE', 'seo', 'all', 'Saved SEO settings (no field diffs)');
    }

    set_flash('success', "SEO metadata updated for {$updatedCount} pages and synchronized with the database!");
    header('Location: seo');
    exit;
}

// -------------------------------------------------------------
// View Access Check
// -------------------------------------------------------------
if ($action !== 'create_page' && $action !== 'edit_page') {
    require_permission('seo', 'view');
}

$pageTitle = 'SEO & Meta Tags Manager';
$currentMenu = 'seo';
require_once __DIR__ . '/includes/header.php';

// -------------------------------------------------------------
// Create / Edit Custom Page View
// -------------------------------------------------------------
if ($action === 'create_page' || $action === 'edit_page'):
    $editingPage = null;
    if ($action === 'edit_page') {
        $editingPage = $id > 0 ? get_custom_page_by_id($id) : null;
        if (!$editingPage) {
            set_flash('danger', 'Custom page not found.');
            header('Location: seo');
            exit;
        }
    }
    $oldFormData = $_SESSION['seo_page_form_old'] ?? null;
    unset($_SESSION['seo_page_form_old']);

    $formVal = function ($key, $default = '') use ($oldFormData, $editingPage) {
        if (is_array($oldFormData) && array_key_exists($key, $oldFormData)) {
            return $oldFormData[$key];
        }
        if (is_array($editingPage) && array_key_exists($key, $editingPage)) {
            return $editingPage[$key];
        }
        return $default;
    };

    $formTitle = (string)$formVal('title', '');
    $formSlug = (string)$formVal('slug', '');
    $formMetaTitle = (string)$formVal('meta_title', '');
    $formMetaDesc = (string)$formVal('meta_desc', '');
    $formMetaKeywords = (string)$formVal('meta_keywords', '');
    $formContent = (string)$formVal('content', '');
    $formStatus = (string)$formVal('status', 'published');
    $formShowHeader = !empty($formVal('show_in_header', 0));
    $canToggleHeaderMenu = has_permission('header_menu', 'create') || has_permission('header_menu', 'edit');
?>
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h2 class="h4 fw-bold mb-1 text-dark">
                <?= $editingPage ? 'Edit Dynamic Page' : 'Create New Website Page'; ?>
            </h2>
            <p class="text-muted mb-0 fs-14px">
                Configure page URL slug, SEO metadata, formatted HTML content, publishing status, and header menu visibility.
            </p>
        </div>
        <a href="seo" class="btn btn-outline-admin">
            <i class="fas fa-arrow-left me-1"></i> Back to SEO Manager
        </a>
    </div>

    <div class="admin-card">
        <div class="admin-card-header">
            <h3 class="admin-card-title mb-0">
                <i class="fas fa-<?= $editingPage ? 'edit' : 'file-medical'; ?> text-primary me-2"></i>
                <?= $editingPage ? 'Page Settings &amp; Content' : 'New Page Details'; ?>
            </h3>
            <?php if ($editingPage && ($editingPage['status'] ?? 'draft') === 'published'): ?>
                <a href="../<?= htmlspecialchars($editingPage['slug']); ?>" target="_blank" class="btn btn-sm btn-outline-admin">
                    <i class="fas fa-external-link-alt me-1"></i> View Live Page
                </a>
            <?php endif; ?>
        </div>
        <div class="admin-card-body">
            <form method="POST" action="seo" id="customPageForm">
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                <input type="hidden" name="action_type" value="save_custom_page">
                <?php if ($editingPage): ?>
                    <input type="hidden" name="custom_page_id" value="<?= (int)$editingPage['id']; ?>">
                <?php endif; ?>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="cpTitle" class="form-label fw-semibold">Page Title <span class="text-danger">*</span></label>
                        <input type="text"
                               name="title"
                               id="cpTitle"
                               class="form-control"
                               maxlength="255"
                               required
                               placeholder="e.g. Strategic Partnerships"
                               value="<?= htmlspecialchars($formTitle); ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="cpSlug" class="form-label fw-semibold">Page URL / Slug <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted fs-13px">/</span>
                            <input type="text"
                                   name="slug"
                                   id="cpSlug"
                                   class="form-control"
                                   maxlength="140"
                                   required
                                   pattern="[A-Za-z0-9\-_]{2,140}"
                                   placeholder="e.g. strategic-partnerships"
                                   value="<?= htmlspecialchars($formSlug); ?>">
                        </div>
                        <small class="text-muted fs-12px">Lowercase letters, numbers, and hyphens only. Must be unique.</small>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="cpMetaTitle" class="form-label fw-semibold mb-0">Meta Title</label>
                            <small class="text-muted" id="cpMetaTitleCount"><?= mb_strlen($formMetaTitle); ?> chars</small>
                        </div>
                        <input type="text"
                               name="meta_title"
                               id="cpMetaTitle"
                               class="form-control"
                               maxlength="255"
                               placeholder="SEO title displayed in search results &amp; browser tab"
                               value="<?= htmlspecialchars($formMetaTitle); ?>">
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="cpMetaDesc" class="form-label fw-semibold mb-0">Meta Description</label>
                            <small class="text-muted" id="cpMetaDescCount"><?= mb_strlen($formMetaDesc); ?> chars</small>
                        </div>
                        <textarea name="meta_desc"
                                  id="cpMetaDesc"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Concise summary for search engines (140–160 characters)"><?= htmlspecialchars($formMetaDesc); ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label for="cpMetaKeywords" class="form-label fw-semibold">Meta Keywords</label>
                        <textarea name="meta_keywords"
                                  id="cpMetaKeywords"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Comma-separated SEO keywords"><?= htmlspecialchars($formMetaKeywords); ?></textarea>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="cpContent" class="form-label fw-semibold">Page Content</label>
                    <textarea name="content"
                              id="cpContent"
                              class="form-control rich-editor"
                              data-height="360"
                              placeholder="Write formatted page content here..."><?= htmlspecialchars($formContent); ?></textarea>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 border bg-light h-100">
                            <label for="cpStatus" class="form-label fw-bold text-dark mb-1">Page Status</label>
                            <select name="status" id="cpStatus" class="form-select">
                                <option value="published" <?= $formStatus === 'published' ? 'selected' : ''; ?>>Published (Visible on Public Website)</option>
                                <option value="draft" <?= $formStatus !== 'published' ? 'selected' : ''; ?>>Draft (Hidden / Admin Only)</option>
                            </select>
                            <small class="text-muted d-block mt-1 fs-12px">Draft pages return HTTP 404 publicly until published.</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 border bg-light h-100 d-flex align-items-center justify-content-between gap-3">
                            <div>
                                <label for="cpShowInHeader" class="form-label fw-bold text-dark mb-1 cursor-pointer">Show in Header Menu</label>
                                <div class="text-muted fs-12px">When ON, automatically adds or enables a navigation link in the frontend header (when Published).</div>
                            </div>
                            <div class="form-check form-switch fs-4 mb-0">
                                <input class="form-check-input"
                                       type="checkbox"
                                       role="switch"
                                       name="show_in_header"
                                       value="1"
                                       id="cpShowInHeader"
                                       <?= $formShowHeader ? 'checked' : ''; ?>
                                       <?= !$canToggleHeaderMenu ? 'disabled' : ''; ?>
                                       style="cursor: pointer;">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="seo" class="btn btn-outline-admin">Cancel</a>
                    <button type="submit" class="btn btn-primary-admin px-4">
                        <i class="fas fa-save me-1"></i> <?= $editingPage ? 'Update Page' : 'Save Page'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var titleInput = document.getElementById('cpTitle');
        var slugInput = document.getElementById('cpSlug');
        var isEditMode = <?= $editingPage ? 'true' : 'false'; ?>;
        var slugManuallyEdited = isEditMode || (slugInput && slugInput.value.trim() !== '');

        if (slugInput) {
            slugInput.addEventListener('input', function () {
                slugManuallyEdited = this.value.trim() !== '';
            });
        }
        if (titleInput && slugInput) {
            titleInput.addEventListener('input', function () {
                if (slugManuallyEdited) return;
                slugInput.value = this.value
                    .toLowerCase()
                    .replace(/[^a-z0-9\-_]+/g, '-')
                    .replace(/-+/g, '-')
                    .replace(/^[-_]+|[-_]+$/g, '')
                    .substring(0, 140);
            });
        }

        var mtEl = document.getElementById('cpMetaTitle');
        var mdEl = document.getElementById('cpMetaDesc');
        if (mtEl) {
            mtEl.addEventListener('input', function () {
                document.getElementById('cpMetaTitleCount').textContent = this.value.length + ' chars';
            });
        }
        if (mdEl) {
            mdEl.addEventListener('input', function () {
                document.getElementById('cpMetaDescCount').textContent = this.value.length + ' chars';
            });
        }
    });
    </script>

<?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
endif;

// -------------------------------------------------------------
// Default List View: SEO & Dynamic Pages Overview
// -------------------------------------------------------------
$allSeo = get_all_page_seo(true);
$canEditSeo = has_permission('seo', 'edit');
$canViewCustomPages = has_permission('custom_pages', 'view');
$canCreateCustomPages = has_permission('custom_pages', 'create');
$canEditCustomPages = has_permission('custom_pages', 'edit');
$canDeleteCustomPages = has_permission('custom_pages', 'delete');
$canViewMenu = has_permission('header_menu', 'view');

$customPages = $canViewCustomPages ? get_custom_pages(false) : [];

$publicPathMap = [
    'home'           => '../',
    'about'          => '../about',
    'services'       => '../services',
    'projects'       => '../project',
    'team'           => '../team',
    'blog'           => '../blog',
    'blog-details'   => '../blog-details',
    'careers'        => '../careers',
    'career-details' => '../career-details',
    'contact'        => '../contact',
    'privacy-policy' => '../privacy-policy'
];

$placeholderHints = [
    'blog-details'   => 'Supports dynamic placeholders: <code>{title}</code>, <code>{excerpt}</code>, <code>{category}</code>, <code>{tags}</code>, <code>{author}</code>',
    'career-details' => 'Supports dynamic placeholders: <code>{title}</code>, <code>{overview}</code>, <code>{department}</code>, <code>{location}</code>, <code>{tag}</code>'
];

$seoPayloadForJs = [];
foreach ($defaults as $key => $def) {
    $row = $allSeo[$key] ?? $def;
    $seoPayloadForJs[$key] = [
        'key'             => $key,
        'page_name'       => $row['page_name'] ?? $def['page_name'],
        'meta_title'      => $row['meta_title'] ?? '',
        'meta_desc'       => $row['meta_desc'] ?? '',
        'meta_keywords'   => $row['meta_keywords'] ?? '',
        'preview_url'     => $publicPathMap[$key] ?? '../',
        'placeholderHtml' => $placeholderHints[$key] ?? '',
        'is_custom'       => false,
        'can_edit'        => $canEditSeo
    ];
}
foreach ($customPages as $cp) {
    $cpKey = 'custom_page:' . (int)$cp['id'];
    $seoPayloadForJs[$cpKey] = [
        'key'             => $cpKey,
        'page_name'       => $cp['title'] ?? '',
        'meta_title'      => $cp['meta_title'] ?? '',
        'meta_desc'       => $cp['meta_desc'] ?? '',
        'meta_keywords'   => $cp['meta_keywords'] ?? '',
        'preview_url'     => '../' . ($cp['slug'] ?? ''),
        'placeholderHtml' => '',
        'is_custom'       => true,
        'can_edit'        => $canEditCustomPages
    ];
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="h4 fw-bold mb-1 text-dark">Page-Wise SEO &amp; Meta Management</h2>
        <p class="text-muted mb-0 fs-14px">Manage dynamic Meta Title, Meta Description, and Meta Keywords across all public pages.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (has_permission('settings', 'view')): ?>
        <a href="settings" class="btn btn-outline-admin">
            <i class="fas fa-sliders-h me-1"></i> General Settings
        </a>
        <?php endif; ?>
        <?php if ($canViewMenu): ?>
        <a href="menu-settings" class="btn btn-outline-admin">
            <i class="fas fa-bars me-1"></i> Menu Setting
        </a>
        <?php endif; ?>
        <?php if ($canCreateCustomPages): ?>
        <a href="seo?action=create_page" class="btn btn-primary-admin" id="addNewPageBtn">
            <i class="fas fa-plus me-1"></i> Add New Page
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- SEO Pages Table -->
<div class="admin-card">
    <div class="admin-card-header">
        <h3 class="admin-card-title mb-0"><i class="fas fa-search text-info me-2"></i> Public Pages SEO Overview</h3>
    </div>
    <div class="table-responsive">
        <table class="table admin-table align-middle mb-0" id="seoPagesTable">
            <thead>
                <tr>
                    <th style="width: 50px;">#</th>
                    <th style="min-width: 190px;">Page Name</th>
                    <th style="min-width: 220px;">Meta Title</th>
                    <th style="min-width: 240px;">Meta Description</th>
                    <th style="min-width: 150px;">Meta Keywords</th>
                    <?php if ($canViewCustomPages): ?>
                    <th style="min-width: 140px;">Page Status</th>
                    <?php endif; ?>
                    <th class="text-end" style="min-width: 130px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $rowNum = 1;
                foreach ($defaults as $key => $def):
                    $row = $allSeo[$key] ?? $def;
                    $titleText = trim((string)($row['meta_title'] ?? ''));
                    $descText = trim((string)($row['meta_desc'] ?? ''));
                    $kwText = trim((string)($row['meta_keywords'] ?? ''));
                    $kwCount = $kwText !== '' ? count(array_filter(array_map('trim', explode(',', $kwText)))) : 0;
                ?>
                    <tr id="seo-<?= htmlspecialchars($key); ?>">
                        <td class="text-muted fw-semibold fs-13px"><?= $rowNum++; ?></td>
                        <td>
                            <div class="fw-bold text-dark fs-14px">
                                <?= htmlspecialchars(preg_replace('/\s*\(.*\)$/', '', $row['page_name'] ?? $def['page_name'])); ?>
                            </div>
                            <?php if (!empty($placeholderHints[$key])): ?>
                                <div class="mt-1">
                                    <span class="badge bg-info bg-opacity-10 text-info px-2 py-1 fs-11px" title="Supports dynamic placeholders">
                                        <i class="fas fa-magic me-1"></i>Dynamic
                                    </span>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="text-dark fw-medium fs-13px text-truncate" style="max-width: 230px;" title="<?= htmlspecialchars($titleText); ?>">
                                <?= htmlspecialchars($titleText !== '' ? $titleText : '—'); ?>
                            </div>
                            <small class="text-muted fs-11px"><?= mb_strlen($titleText); ?> chars</small>
                        </td>
                        <td>
                            <div class="text-muted fs-13px text-truncate" style="max-width: 250px;" title="<?= htmlspecialchars($descText); ?>">
                                <?= htmlspecialchars($descText !== '' ? $descText : '—'); ?>
                            </div>
                            <small class="text-muted fs-11px"><?= mb_strlen($descText); ?> chars</small>
                        </td>
                        <td>
                            <div class="text-muted fs-12px text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($kwText); ?>">
                                <?= htmlspecialchars($kwText !== '' ? $kwText : '—'); ?>
                            </div>
                            <small class="text-muted fs-11px"><?= $kwCount; ?> keyword<?= $kwCount === 1 ? '' : 's'; ?></small>
                        </td>
                        <?php if ($canViewCustomPages): ?>
                        <td>
                            <span class="badge bg-light text-dark border px-2 py-1 fs-11px fw-semibold">Core Page</span>
                        </td>
                        <?php endif; ?>
                        <td class="text-end">
                            <div class="action-btns d-inline-flex align-items-center gap-1">
                                <button type="button"
                                        class="btn btn-sm btn-outline-info seo-view-btn"
                                        data-key="<?= htmlspecialchars($key); ?>"
                                        title="View Full SEO Details"
                                        aria-label="View Full SEO Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <?php if ($canEditSeo): ?>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-admin seo-edit-btn"
                                            data-key="<?= htmlspecialchars($key); ?>"
                                            title="Edit SEO Details"
                                            aria-label="Edit SEO Details">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php foreach ($customPages as $cp):
                    $cpId = (int)$cp['id'];
                    $cpKey = 'custom_page:' . $cpId;
                    $cpTitle = trim((string)($cp['title'] ?? ''));
                    $cpSlug = trim((string)($cp['slug'] ?? ''));
                    $cpMetaTitle = trim((string)($cp['meta_title'] ?? ''));
                    $cpMetaDesc = trim((string)($cp['meta_desc'] ?? ''));
                    $cpKw = trim((string)($cp['meta_keywords'] ?? ''));
                    $cpKwCount = $cpKw !== '' ? count(array_filter(array_map('trim', explode(',', $cpKw)))) : 0;
                    $isPub = ($cp['status'] ?? 'draft') === 'published';
                ?>
                    <tr id="custom-page-<?= $cpId; ?>" class="custom-page-row">
                        <td class="text-muted fw-semibold fs-13px"><?= $rowNum++; ?></td>
                        <td>
                            <div class="fw-bold text-dark fs-14px"><?= htmlspecialchars($cpTitle); ?></div>
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                <span class="badge bg-primary bg-opacity-10 text-primary px-2 py-1 fs-11px">Dynamic Page</span>
                                <?php if ($isPub): ?>
                                    <a href="../<?= htmlspecialchars($cpSlug); ?>" target="_blank" class="text-muted fs-11px text-decoration-none">
                                        /<?= htmlspecialchars($cpSlug); ?> <i class="fas fa-external-link-alt ms-1"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted fs-11px">/<?= htmlspecialchars($cpSlug); ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="text-dark fw-medium fs-13px text-truncate" style="max-width: 230px;" title="<?= htmlspecialchars($cpMetaTitle); ?>">
                                <?= htmlspecialchars($cpMetaTitle !== '' ? $cpMetaTitle : '—'); ?>
                            </div>
                            <small class="text-muted fs-11px"><?= mb_strlen($cpMetaTitle); ?> chars</small>
                        </td>
                        <td>
                            <div class="text-muted fs-13px text-truncate" style="max-width: 250px;" title="<?= htmlspecialchars($cpMetaDesc); ?>">
                                <?= htmlspecialchars($cpMetaDesc !== '' ? $cpMetaDesc : '—'); ?>
                            </div>
                            <small class="text-muted fs-11px"><?= mb_strlen($cpMetaDesc); ?> chars</small>
                        </td>
                        <td>
                            <div class="text-muted fs-12px text-truncate" style="max-width: 150px;" title="<?= htmlspecialchars($cpKw); ?>">
                                <?= htmlspecialchars($cpKw !== '' ? $cpKw : '—'); ?>
                            </div>
                            <small class="text-muted fs-11px"><?= $cpKwCount; ?> keyword<?= $cpKwCount === 1 ? '' : 's'; ?></small>
                        </td>
                        <td>
                            <div class="d-inline-flex align-items-center gap-2">
                                <?= render_admin_status_toggle('seo', $cpId, $isPub, $canEditCustomPages, false, 'toggle_page', 'Published', 'Draft'); ?>
                                <span class="badge custom-page-status-badge <?= $isPub ? 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' : 'bg-warning bg-opacity-10 text-dark border border-warning border-opacity-50'; ?> fs-11px">
                                    <?= $isPub ? 'Published' : 'Draft'; ?>
                                </span>
                            </div>
                        </td>
                        <td class="text-end">
                            <div class="action-btns d-inline-flex align-items-center gap-1">
                                <button type="button"
                                        class="btn btn-sm btn-outline-info seo-view-btn"
                                        data-key="<?= htmlspecialchars($cpKey); ?>"
                                        title="View Full SEO Details"
                                        aria-label="View Full SEO Details">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <?php if ($canEditCustomPages): ?>
                                    <a href="seo?action=edit_page&amp;id=<?= $cpId; ?>"
                                       class="btn btn-sm btn-outline-admin"
                                       title="Edit Page &amp; Content"
                                       aria-label="Edit Page">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                <?php endif; ?>
                                <?php if ($canDeleteCustomPages): ?>
                                    <a href="seo?action=delete_custom_page&amp;id=<?= $cpId; ?>&amp;csrf=<?= csrf_token(); ?>"
                                       class="btn btn-sm btn-outline-danger"
                                       title="Delete Custom Page"
                                       aria-label="Delete Custom Page">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- View SEO Modal -->
<div class="modal fade" id="viewSeoModal" tabindex="-1" aria-labelledby="viewSeoModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-light py-3 px-4 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary bg-opacity-10 text-primary px-2 py-1 fw-semibold fs-12px" id="viewSeoKeyBadge"></span>
                    <h5 class="modal-title fw-bold text-dark mb-0 fs-16px" id="viewSeoModalTitle">Page SEO Details</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div id="viewSeoPlaceholderBox" class="alert alert-info py-2 px-3 fs-13px mb-3 d-none">
                    <i class="fas fa-magic me-1"></i> <span id="viewSeoPlaceholderText"></span>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-bold mb-0 text-dark fs-13px">Meta Title</label>
                        <small class="text-muted" id="viewSeoTitleCount">0 chars</small>
                    </div>
                    <div class="p-3 rounded border bg-white text-dark fs-14px" id="viewSeoMetaTitle">—</div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-bold mb-0 text-dark fs-13px">Meta Description</label>
                        <small class="text-muted" id="viewSeoDescCount">0 chars</small>
                    </div>
                    <div class="p-3 rounded border bg-white text-dark fs-14px lh-base" id="viewSeoMetaDesc">—</div>
                </div>

                <div>
                    <label class="form-label fw-bold mb-2 text-dark fs-13px">Meta Keywords</label>
                    <div class="p-3 rounded border bg-white d-flex flex-wrap gap-2" id="viewSeoKeywordsWrap"></div>
                </div>
            </div>
            <div class="modal-footer bg-light px-4 py-3 border-top d-flex justify-content-between">
                <a href="../" target="_blank" class="btn btn-sm btn-outline-secondary" id="viewSeoPublicLink">
                    <i class="fas fa-external-link-alt me-1"></i> Open Public Page
                </a>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary-admin d-none" id="switchToEditSeoBtn">
                        <i class="fas fa-edit me-1"></i> Edit SEO
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit SEO Modal -->
<?php if ($canEditSeo || $canEditCustomPages): ?>
<div class="modal fade" id="editSeoModal" tabindex="-1" aria-labelledby="editSeoModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <form method="POST" action="seo" id="editSeoModalForm">
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                <input type="hidden" name="action_type" value="save_page">
                <input type="hidden" name="page_key" id="editSeoPageKey" value="">

                <div class="modal-header bg-light py-3 px-4 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary bg-opacity-10 text-primary px-2 py-1 fw-semibold fs-12px" id="editSeoKeyBadge"></span>
                        <h5 class="modal-title fw-bold text-dark mb-0 fs-16px" id="editSeoModalTitle">Edit SEO Metadata</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <div id="editSeoPlaceholderBox" class="alert alert-info py-2 px-3 fs-13px mb-3 d-none">
                        <i class="fas fa-magic me-1"></i> <span id="editSeoPlaceholderText"></span>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="editSeoMetaTitle" class="form-label fw-semibold mb-0">Meta Title <span class="text-danger">*</span></label>
                            <small class="text-muted" id="editSeoTitleCount">0 chars</small>
                        </div>
                        <input type="text"
                               name="meta_title"
                               id="editSeoMetaTitle"
                               class="form-control"
                               maxlength="255"
                               required>
                        <div class="form-text">Recommended length: 50–65 characters for optimal search display.</div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="editSeoMetaDesc" class="form-label fw-semibold mb-0">Meta Description <span class="text-danger">*</span></label>
                            <small class="text-muted" id="editSeoDescCount">0 chars</small>
                        </div>
                        <textarea name="meta_desc"
                                  id="editSeoMetaDesc"
                                  class="form-control"
                                  rows="4"
                                  required></textarea>
                        <div class="form-text">Recommended length: 140–160 characters summarizing page content.</div>
                    </div>

                    <div class="mb-0">
                        <label for="editSeoMetaKeywords" class="form-label fw-semibold mb-1">Meta Keywords</label>
                        <textarea name="meta_keywords"
                                  id="editSeoMetaKeywords"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Comma-separated SEO keywords"></textarea>
                    </div>
                </div>

                <div class="modal-footer bg-light px-4 py-3 border-top d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary" id="modalResetSeoBtn">
                        <i class="fas fa-undo me-1"></i> Reset Default
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary-admin">
                            <i class="fas fa-save me-1"></i> Save Changes
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hidden Single-Page Reset Form -->
<form id="resetSingleSeoForm" method="POST" action="seo" class="d-none">
    <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
    <input type="hidden" name="action_type" value="reset_page">
    <input type="hidden" name="page_key" id="resetSeoPageKey" value="">
</form>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var seoPages = <?= json_encode($seoPayloadForJs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
    var activeViewKey = '';
    var activeEditKey = '';

    var viewModalEl = document.getElementById('viewSeoModal');
    var editModalEl = document.getElementById('editSeoModal');

    function getModalInstance(el) {
        if (!el || typeof bootstrap === 'undefined') return null;
        return bootstrap.Modal.getOrCreateInstance(el);
    }

    function openViewModal(key) {
        var item = seoPages[key];
        if (!item || !viewModalEl) return;
        activeViewKey = key;

        document.getElementById('viewSeoKeyBadge').textContent = item.is_custom ? 'Dynamic Page' : item.key;
        document.getElementById('viewSeoModalTitle').textContent = item.page_name;

        var phBox = document.getElementById('viewSeoPlaceholderBox');
        var phTxt = document.getElementById('viewSeoPlaceholderText');
        if (item.placeholderHtml) {
            phTxt.innerHTML = item.placeholderHtml;
            phBox.classList.remove('d-none');
        } else {
            phBox.classList.add('d-none');
            phTxt.innerHTML = '';
        }

        document.getElementById('viewSeoMetaTitle').textContent = item.meta_title || '—';
        document.getElementById('viewSeoTitleCount').textContent = (item.meta_title || '').length + ' chars';

        document.getElementById('viewSeoMetaDesc').textContent = item.meta_desc || '—';
        document.getElementById('viewSeoDescCount').textContent = (item.meta_desc || '').length + ' chars';

        var kwWrap = document.getElementById('viewSeoKeywordsWrap');
        kwWrap.innerHTML = '';
        var rawKw = (item.meta_keywords || '').split(',').map(function (s) { return s.trim(); }).filter(Boolean);
        if (rawKw.length === 0) {
            var emptyEl = document.createElement('span');
            emptyEl.className = 'text-muted fs-13px';
            emptyEl.textContent = 'No keywords configured.';
            kwWrap.appendChild(emptyEl);
        } else {
            rawKw.forEach(function (kw) {
                var badge = document.createElement('span');
                badge.className = 'badge bg-light text-dark border px-3 py-2 fw-medium fs-12px';
                badge.textContent = kw;
                kwWrap.appendChild(badge);
            });
        }

        document.getElementById('viewSeoPublicLink').href = item.preview_url || '../';

        var switchBtn = document.getElementById('switchToEditSeoBtn');
        if (switchBtn) {
            switchBtn.classList.toggle('d-none', !item.can_edit);
        }

        var modal = getModalInstance(viewModalEl);
        if (modal) modal.show();
    }

    function openEditModal(key) {
        var item = seoPages[key];
        if (!item || !editModalEl || !item.can_edit) return;
        activeEditKey = key;

        document.getElementById('editSeoPageKey').value = item.key;
        document.getElementById('editSeoKeyBadge').textContent = item.is_custom ? 'Dynamic Page' : item.key;
        document.getElementById('editSeoModalTitle').textContent = 'Edit SEO — ' + item.page_name;

        var phBox = document.getElementById('editSeoPlaceholderBox');
        var phTxt = document.getElementById('editSeoPlaceholderText');
        if (item.placeholderHtml) {
            phTxt.innerHTML = item.placeholderHtml;
            phBox.classList.remove('d-none');
        } else {
            phBox.classList.add('d-none');
            phTxt.innerHTML = '';
        }

        var resetBtn = document.getElementById('modalResetSeoBtn');
        if (resetBtn) {
            resetBtn.classList.toggle('d-none', !!item.is_custom);
        }

        var titleInput = document.getElementById('editSeoMetaTitle');
        var descInput = document.getElementById('editSeoMetaDesc');
        var kwInput = document.getElementById('editSeoMetaKeywords');

        titleInput.value = item.meta_title || '';
        descInput.value = item.meta_desc || '';
        kwInput.value = item.meta_keywords || '';

        document.getElementById('editSeoTitleCount').textContent = titleInput.value.length + ' chars';
        document.getElementById('editSeoDescCount').textContent = descInput.value.length + ' chars';

        var modal = getModalInstance(editModalEl);
        if (modal) modal.show();
    }

    document.querySelectorAll('.seo-view-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openViewModal(this.getAttribute('data-key'));
        });
    });

    document.querySelectorAll('.seo-edit-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openEditModal(this.getAttribute('data-key'));
        });
    });

    var switchBtn = document.getElementById('switchToEditSeoBtn');
    if (switchBtn && viewModalEl && editModalEl) {
        switchBtn.addEventListener('click', function () {
            var keyToEdit = activeViewKey;
            var vm = getModalInstance(viewModalEl);
            if (vm) vm.hide();
            setTimeout(function () {
                openEditModal(keyToEdit);
            }, 200);
        });
    }

    var titleEl = document.getElementById('editSeoMetaTitle');
    var descEl = document.getElementById('editSeoMetaDesc');
    if (titleEl) {
        titleEl.addEventListener('input', function () {
            document.getElementById('editSeoTitleCount').textContent = this.value.length + ' chars';
        });
    }
    if (descEl) {
        descEl.addEventListener('input', function () {
            document.getElementById('editSeoDescCount').textContent = this.value.length + ' chars';
        });
    }

    var resetBtn = document.getElementById('modalResetSeoBtn');
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            var item = seoPages[activeEditKey];
            if (!item || item.is_custom) return;
            if (confirm('Reset SEO metadata for "' + item.page_name + '" back to factory default?')) {
                document.getElementById('resetSeoPageKey').value = item.key;
                document.getElementById('resetSingleSeoForm').submit();
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
