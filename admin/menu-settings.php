<?php
require_once __DIR__ . '/includes/auth.php';

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Enforce strict RBAC on GET sub-actions upfront
if ($action === 'toggle_menu_item' || $action === 'move_menu_item') {
    require_permission('header_menu', 'edit');
} elseif ($action === 'delete_menu_item') {
    require_permission('header_menu', 'delete');
}

// -------------------------------------------------------------
// Handle GET Toggle / Move / Delete Actions (with RBAC + CSRF)
// -------------------------------------------------------------
if ($action === 'toggle_menu_item' && $id > 0) {
    require_permission('header_menu', 'edit');
    verify_csrf();
    $menuItem = get_item('header_menu_items', $id);
    if (!$menuItem) {
        if (is_admin_ajax_request()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Menu item not found.']);
            exit;
        }
        set_flash('danger', 'Menu item not found.');
        header('Location: menu-settings');
        exit;
    }

    $oldActive = !empty($menuItem['is_active']) ? 1 : 0;
    $newActive = $oldActive === 1 ? 0 : 1;
    $menuItem['is_active'] = $newActive;
    save_header_menu_item($menuItem);

    // Sync show_in_header on linked custom page if present (without deleting or unpublishing page)
    if (!empty($menuItem['custom_page_id'])) {
        $linked = get_custom_page_by_id((int)$menuItem['custom_page_id']);
        if ($linked) {
            $linked['show_in_header'] = $newActive;
            save_custom_page($linked);
        }
    }

    $msg = $newActive
        ? 'Menu item "' . ($menuItem['label'] ?? '') . '" enabled in header navigation.'
        : 'Menu item "' . ($menuItem['label'] ?? '') . '" hidden from header navigation.';

    log_activity(
        'STATUS_CHANGE',
        'header_menu',
        $id,
        ($newActive ? 'Enabled' : 'Disabled') . " header menu item '" . ($menuItem['label'] ?? "#{$id}") . "'",
        ['is_active' => $oldActive],
        ['is_active' => $newActive]
    );

    if (is_admin_ajax_request()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'        => true,
            'is_active' => $newActive,
            'label'     => $newActive ? 'Visible' : 'Hidden',
            'message'   => $msg
        ]);
        exit;
    }

    set_flash('success', $msg);
    header('Location: menu-settings');
    exit;
}

if ($action === 'move_menu_item' && $id > 0) {
    require_permission('header_menu', 'edit');
    verify_csrf();
    $dir = ($_GET['dir'] ?? 'up') === 'down' ? 'down' : 'up';
    $menuItem = get_item('header_menu_items', $id);
    if ($menuItem && move_header_menu_item($id, $dir)) {
        log_activity('UPDATE', 'header_menu', $id, "Moved menu item '" . ($menuItem['label'] ?? "#{$id}") . "' {$dir}");
        set_flash('success', 'Header menu order updated.');
    }
    header('Location: menu-settings');
    exit;
}

if ($action === 'delete_menu_item' && $id > 0) {
    require_permission('header_menu', 'delete');
    verify_csrf();
    $oldMenu = get_item('header_menu_items', $id);
    if ($oldMenu) {
        if (!empty($oldMenu['custom_page_id'])) {
            $linked = get_custom_page_by_id((int)$oldMenu['custom_page_id']);
            if ($linked) {
                $linked['show_in_header'] = 0;
                save_custom_page($linked);
            }
        }
        delete_header_menu_item($id);
        log_activity('DELETE', 'header_menu', $id, "Deleted header menu item '" . ($oldMenu['label'] ?? "#{$id}") . "'", $oldMenu, null);
        set_flash('success', 'Header menu item "' . ($oldMenu['label'] ?? '') . '" deleted.');
    } else {
        set_flash('danger', 'Header menu item not found.');
    }
    header('Location: menu-settings');
    exit;
}

// -------------------------------------------------------------
// Handle POST Submissions (Create / Update Header Menu Item)
// -------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $actionType = $_POST['action_type'] ?? 'save_menu_item';
    if ($actionType === 'save_menu_item') {
        $menuId = !empty($_POST['menu_id']) ? (int)$_POST['menu_id'] : 0;
        if ($menuId > 0) {
            require_permission('header_menu', 'edit');
            $oldMenu = get_item('header_menu_items', $menuId);
            if (!$oldMenu) {
                set_flash('danger', 'Header menu item not found.');
                header('Location: menu-settings');
                exit;
            }
        } else {
            require_permission('header_menu', 'create');
            $oldMenu = null;
        }

        $label = trim((string)($_POST['label'] ?? ''));
        $linkType = in_array($_POST['link_type'] ?? '', ['system', 'page', 'custom'], true) ? $_POST['link_type'] : 'custom';
        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        $openNewTab = !empty($_POST['open_new_tab']) ? 1 : 0;
        $sortOrder = isset($_POST['sort_order']) ? (int)$_POST['sort_order'] : 0;

        if ($label === '') {
            set_flash('danger', 'Menu item label is required.');
            header('Location: menu-settings');
            exit;
        }

        $pageKey = null;
        $customPageId = null;
        $destUrl = '';
        $systemDestinations = get_system_menu_destinations();

        if ($linkType === 'system') {
            $sysKey = trim((string)($_POST['system_page_key'] ?? ''));
            if (!isset($systemDestinations[$sysKey])) {
                set_flash('danger', 'Invalid built-in destination page selected.');
                header('Location: menu-settings');
                exit;
            }
            $pageKey = $sysKey;
            $destUrl = $systemDestinations[$sysKey]['url'];
        } elseif ($linkType === 'page') {
            $cpTargetId = (int)($_POST['custom_page_id'] ?? 0);
            $cpRow = $cpTargetId > 0 ? get_custom_page_by_id($cpTargetId) : null;
            if (!$cpRow || ($cpRow['status'] ?? 'draft') !== 'published') {
                set_flash('danger', 'Please select a valid published dynamic page.');
                header('Location: menu-settings');
                exit;
            }
            $customPageId = (int)$cpRow['id'];
            $pageKey = $cpRow['slug'];
            $destUrl = $cpRow['slug'];
        } else {
            $rawUrl = trim((string)($_POST['custom_url'] ?? ''));
            if (!is_safe_menu_url($rawUrl)) {
                set_flash('danger', 'Please enter a valid and safe custom URL.');
                header('Location: menu-settings');
                exit;
            }
            $destUrl = $rawUrl;
        }

        if ($sortOrder <= 0) {
            if ($oldMenu && !empty($oldMenu['sort_order'])) {
                $sortOrder = (int)$oldMenu['sort_order'];
            } else {
                $maxSort = 0;
                foreach (get_header_menu_items(false) as $mi) {
                    if ((int)($mi['sort_order'] ?? 0) > $maxSort) {
                        $maxSort = (int)$mi['sort_order'];
                    }
                }
                $sortOrder = $maxSort + 1;
            }
        }

        $menuPayload = [
            'id'             => $menuId > 0 ? $menuId : null,
            'label'          => $label,
            'link_type'      => $linkType,
            'page_key'       => $pageKey,
            'custom_page_id' => $customPageId,
            'url'            => $destUrl,
            'sort_order'     => $sortOrder,
            'is_active'      => $isActive,
            'open_new_tab'   => $openNewTab,
            'is_system'      => $oldMenu ? (int)($oldMenu['is_system'] ?? 0) : 0
        ];

        $savedMenu = save_header_menu_item($menuPayload);
        $savedMenuId = (int)($savedMenu['id'] ?? $menuId);

        if ($customPageId) {
            $linked = get_custom_page_by_id($customPageId);
            if ($linked) {
                $linked['show_in_header'] = $isActive;
                save_custom_page($linked);
            }
        }

        log_activity(
            $menuId > 0 ? 'UPDATE' : 'CREATE',
            'header_menu',
            $savedMenuId,
            ($menuId > 0 ? 'Updated' : 'Added') . " header menu item '{$label}'",
            $oldMenu,
            $savedMenu
        );

        set_flash('success', 'Header menu item "' . $label . '" saved successfully!');
        header('Location: menu-settings');
        exit;
    }

    require_permission('header_menu', 'edit');
    header('Location: menu-settings');
    exit;
}

// -------------------------------------------------------------
// View Access Check
// -------------------------------------------------------------
require_permission('header_menu', 'view');

$canCreateMenu = has_permission('header_menu', 'create');
$canEditMenu = has_permission('header_menu', 'edit');
$canDeleteMenu = has_permission('header_menu', 'delete');

$headerMenuItems = get_header_menu_items(false);
$publishedCustomPages = ($canCreateMenu || $canEditMenu) ? get_custom_pages(true) : [];
$systemDestinations = get_system_menu_destinations();

$menuPayloadForJs = [];
foreach ($headerMenuItems as $mi) {
    $menuPayloadForJs[(int)$mi['id']] = [
        'id'             => (int)$mi['id'],
        'label'          => $mi['label'] ?? '',
        'link_type'      => $mi['link_type'] ?? 'custom',
        'page_key'       => $mi['page_key'] ?? '',
        'custom_page_id' => !empty($mi['custom_page_id']) ? (int)$mi['custom_page_id'] : 0,
        'url'            => $mi['url'] ?? '',
        'sort_order'     => (int)($mi['sort_order'] ?? 0),
        'is_active'      => !empty($mi['is_active']) ? 1 : 0,
        'open_new_tab'   => !empty($mi['open_new_tab']) ? 1 : 0,
        'is_system'      => !empty($mi['is_system']) ? 1 : 0
    ];
}

$pageTitle = 'Menu Setting';
$currentMenu = 'menu-settings';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="h4 fw-bold mb-1 text-dark">Menu Setting</h2>
        <p class="text-muted mb-0 fs-14px">Manage frontend header links, menu labels, display order, and ON/OFF visibility.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (has_permission('seo', 'view')): ?>
        <a href="seo" class="btn btn-outline-admin">
            <i class="fas fa-search me-1"></i> SEO &amp; Meta Tags
        </a>
        <?php endif; ?>
        <?php if (has_permission('settings', 'view')): ?>
        <a href="settings" class="btn btn-outline-admin">
            <i class="fas fa-sliders-h me-1"></i> General Settings
        </a>
        <?php endif; ?>
        <?php if ($canCreateMenu): ?>
        <button type="button" class="btn btn-primary-admin" id="addMenuItemBtn">
            <i class="fas fa-plus me-1"></i> Add Menu Item
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- Dynamic Header Menu Management Card -->
<div class="admin-card" id="headerMenuSection">
    <div class="admin-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h3 class="admin-card-title mb-0"><i class="fas fa-bars text-primary me-2"></i> Dynamic Header Menu Management</h3>
            <small class="text-muted">Configure public website navigation links without modifying template files.</small>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table admin-table align-middle mb-0" id="headerMenuTable">
            <thead>
                <tr>
                    <th style="width: 110px;">Order</th>
                    <th style="min-width: 180px;">Menu Label</th>
                    <th style="min-width: 220px;">Destination</th>
                    <th style="width: 120px;">Visible</th>
                    <th class="text-end" style="width: 130px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($headerMenuItems)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            No header menu items configured. Click "Add Menu Item" to add one.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php
                    $menuTotal = count($headerMenuItems);
                    foreach ($headerMenuItems as $mIdx => $mi):
                        $miId = (int)$mi['id'];
                        $isMenuOn = !empty($mi['is_active']) && (int)$mi['is_active'] === 1;
                        $lt = $mi['link_type'] ?? 'custom';
                        $typeBadge = $lt === 'system' ? 'Built-in Page' : ($lt === 'page' ? 'Dynamic Page' : 'Custom URL');
                        $isDraftLinked = ($lt === 'page' && ($mi['page_status'] ?? 'published') !== 'published');
                    ?>
                        <tr id="menu-row-<?= $miId; ?>">
                            <td>
                                <div class="d-inline-flex align-items-center gap-1">
                                    <span class="badge bg-light text-dark border fw-semibold px-2 py-1 me-1">#<?= $mIdx + 1; ?></span>
                                    <?php if ($canEditMenu): ?>
                                        <a href="menu-settings?action=move_menu_item&amp;dir=up&amp;id=<?= $miId; ?>&amp;csrf=<?= csrf_token(); ?>"
                                           class="btn btn-sm btn-outline-secondary px-2 py-1 <?= $mIdx === 0 ? 'disabled opacity-25' : ''; ?>"
                                           title="Move Up"
                                           aria-label="Move Up">
                                            <i class="fas fa-arrow-up fs-11px"></i>
                                        </a>
                                        <a href="menu-settings?action=move_menu_item&amp;dir=down&amp;id=<?= $miId; ?>&amp;csrf=<?= csrf_token(); ?>"
                                           class="btn btn-sm btn-outline-secondary px-2 py-1 <?= $mIdx === $menuTotal - 1 ? 'disabled opacity-25' : ''; ?>"
                                           title="Move Down"
                                           aria-label="Move Down">
                                            <i class="fas fa-arrow-down fs-11px"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="fw-bold text-dark fs-14px"><?= htmlspecialchars($mi['label'] ?? ''); ?></div>
                                <span class="badge bg-light text-secondary border fs-11px mt-1"><?= $typeBadge; ?></span>
                                <?php if (!empty($mi['open_new_tab'])): ?>
                                    <span class="badge bg-info bg-opacity-10 text-info fs-11px mt-1">New Tab</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="text-dark fs-13px text-truncate" style="max-width: 240px;" title="<?= htmlspecialchars($mi['url'] ?? ''); ?>">
                                    <code><?= htmlspecialchars($mi['url'] ?? ''); ?></code>
                                </div>
                                <?php if ($isDraftLinked): ?>
                                    <small class="text-warning fw-semibold fs-11px">
                                        <i class="fas fa-exclamation-triangle me-1"></i>Page is Draft (hidden until published)
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= render_admin_status_toggle('menu-settings', $miId, $isMenuOn, $canEditMenu, false, 'toggle_menu_item', 'Visible', 'Hidden'); ?>
                            </td>
                            <td class="text-end">
                                <div class="action-btns d-inline-flex align-items-center gap-1">
                                    <?php if ($canEditMenu): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-admin edit-menu-btn"
                                                data-id="<?= $miId; ?>"
                                                title="Edit Menu Item"
                                                aria-label="Edit Menu Item">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($canDeleteMenu): ?>
                                        <a href="menu-settings?action=delete_menu_item&amp;id=<?= $miId; ?>&amp;csrf=<?= csrf_token(); ?>"
                                           class="btn btn-sm btn-outline-danger"
                                           title="Delete Menu Item"
                                           aria-label="Delete Menu Item">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add / Edit Header Menu Item Modal -->
<?php if ($canCreateMenu || $canEditMenu): ?>
<div class="modal fade" id="menuItemModal" tabindex="-1" aria-labelledby="menuItemModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <form method="POST" action="menu-settings" id="menuItemForm">
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                <input type="hidden" name="action_type" value="save_menu_item">
                <input type="hidden" name="menu_id" id="menuItemIdInput" value="">

                <div class="modal-header bg-light py-3 px-4 border-bottom">
                    <h5 class="modal-title fw-bold text-dark mb-0 fs-16px" id="menuItemModalTitle">Add Header Menu Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="menuLabelInput" class="form-label fw-semibold">Menu Label <span class="text-danger">*</span></label>
                        <input type="text" name="label" id="menuLabelInput" class="form-control" maxlength="120" required placeholder="e.g. Partnerships">
                    </div>

                    <div class="mb-3">
                        <label for="menuLinkTypeSelect" class="form-label fw-semibold">Destination Type <span class="text-danger">*</span></label>
                        <select name="link_type" id="menuLinkTypeSelect" class="form-select">
                            <option value="system">Built-in Website Page</option>
                            <option value="page">Published Dynamic Page</option>
                            <option value="custom">Custom URL</option>
                        </select>
                    </div>

                    <div class="mb-3" id="menuSystemPickerWrap">
                        <label for="menuSystemKeySelect" class="form-label fw-semibold">Select Built-in Page</label>
                        <select name="system_page_key" id="menuSystemKeySelect" class="form-select">
                            <?php foreach ($systemDestinations as $sk => $sd): ?>
                                <option value="<?= htmlspecialchars($sk); ?>">
                                    <?= htmlspecialchars($sd['title']); ?> (<?= htmlspecialchars($sd['url']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3 d-none" id="menuDynamicPageWrap">
                        <label for="menuCustomPageSelect" class="form-label fw-semibold">Select Published Dynamic Page</label>
                        <select name="custom_page_id" id="menuCustomPageSelect" class="form-select">
                            <option value="">-- Choose Published Page --</option>
                            <?php foreach ($publishedCustomPages as $pcp): ?>
                                <option value="<?= (int)$pcp['id']; ?>">
                                    <?= htmlspecialchars($pcp['title']); ?> (/<?= htmlspecialchars($pcp['slug']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($publishedCustomPages)): ?>
                            <small class="text-muted d-block mt-1">No published custom pages yet. Create &amp; publish a page in SEO &amp; Meta Tags first.</small>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3 d-none" id="menuCustomUrlWrap">
                        <label for="menuCustomUrlInput" class="form-label fw-semibold">Custom URL</label>
                        <input type="text" name="custom_url" id="menuCustomUrlInput" class="form-control" maxlength="500" placeholder="e.g. https://example.com or about#vision">
                    </div>

                    <div class="row g-3 align-items-center">
                        <div class="col-6">
                            <label for="menuSortOrderInput" class="form-label fw-semibold">Order</label>
                            <input type="number" name="sort_order" id="menuSortOrderInput" class="form-control" min="1" value="1">
                        </div>
                        <div class="col-6 pt-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="open_new_tab" value="1" id="menuNewTabCheck">
                                <label class="form-check-label fs-13px" for="menuNewTabCheck">Open in new tab</label>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 p-3 rounded border bg-light d-flex align-items-center justify-content-between">
                        <div>
                            <label for="menuIsActiveCheck" class="form-label fw-bold text-dark mb-0 cursor-pointer">Show in Header Menu</label>
                            <div class="text-muted fs-12px">Turn ON to display on frontend navigation.</div>
                        </div>
                        <div class="form-check form-switch fs-5 mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="menuIsActiveCheck" checked>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light px-4 py-3 border-top">
                    <button type="button" class="btn btn-outline-admin" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary-admin">
                        <i class="fas fa-save me-1"></i> Save Menu Item
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var menuItems = <?= json_encode($menuPayloadForJs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
    var menuModalEl = document.getElementById('menuItemModal');

    function getModalInstance(el) {
        if (!el || typeof bootstrap === 'undefined') return null;
        return bootstrap.Modal.getOrCreateInstance(el);
    }

    var linkTypeSelect = document.getElementById('menuLinkTypeSelect');
    var sysWrap = document.getElementById('menuSystemPickerWrap');
    var pageWrap = document.getElementById('menuDynamicPageWrap');
    var customWrap = document.getElementById('menuCustomUrlWrap');

    function syncMenuDestinationVisibility() {
        if (!linkTypeSelect) return;
        var lt = linkTypeSelect.value;
        if (sysWrap) sysWrap.classList.toggle('d-none', lt !== 'system');
        if (pageWrap) pageWrap.classList.toggle('d-none', lt !== 'page');
        if (customWrap) customWrap.classList.toggle('d-none', lt !== 'custom');
    }

    if (linkTypeSelect) {
        linkTypeSelect.addEventListener('change', syncMenuDestinationVisibility);
    }

    function openMenuModal(itemData) {
        if (!menuModalEl) return;
        var isEdit = !!itemData;
        document.getElementById('menuItemModalTitle').textContent = isEdit ? 'Edit Header Menu Item' : 'Add Header Menu Item';
        document.getElementById('menuItemIdInput').value = isEdit ? itemData.id : '';
        document.getElementById('menuLabelInput').value = isEdit ? (itemData.label || '') : '';
        linkTypeSelect.value = isEdit ? (itemData.link_type || 'custom') : 'page';
        if (isEdit && itemData.link_type === 'system' && itemData.page_key) {
            document.getElementById('menuSystemKeySelect').value = itemData.page_key;
        }
        if (isEdit && itemData.link_type === 'page') {
            document.getElementById('menuCustomPageSelect').value = String(itemData.custom_page_id || '');
        } else {
            document.getElementById('menuCustomPageSelect').value = '';
        }
        document.getElementById('menuCustomUrlInput').value = (isEdit && itemData.link_type === 'custom') ? (itemData.url || '') : '';
        var nextOrder = Object.keys(menuItems).length + 1;
        document.getElementById('menuSortOrderInput').value = isEdit ? (itemData.sort_order || 1) : nextOrder;
        document.getElementById('menuNewTabCheck').checked = isEdit ? !!itemData.open_new_tab : false;
        document.getElementById('menuIsActiveCheck').checked = isEdit ? !!itemData.is_active : true;
        syncMenuDestinationVisibility();

        var modal = getModalInstance(menuModalEl);
        if (modal) modal.show();
    }

    var addMenuBtn = document.getElementById('addMenuItemBtn');
    if (addMenuBtn) {
        addMenuBtn.addEventListener('click', function () {
            openMenuModal(null);
        });
    }

    document.querySelectorAll('.edit-menu-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = this.getAttribute('data-id');
            openMenuModal(menuItems[id] || null);
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
