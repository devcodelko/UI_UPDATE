<?php
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['post_action'] ?? '') === 'clear_all') {
    require_permission('activity_logs', 'delete');
    verify_csrf();
    clear_activity_logs();
    set_flash('success', 'All activity logs have been cleared.');
    header('Location: activity-logs');
    exit;
}

require_permission('activity_logs', 'view');

$pageTitle = 'Activity Logs';
$currentMenu = 'activity_logs';
require_once __DIR__ . '/includes/header.php';

ensure_system_tables();
$logs = get_data('activity_logs');
if (!is_array($logs)) {
    $logs = [];
}

$filterRole = trim($_GET['role'] ?? 'all');
$filterAction = strtoupper(trim($_GET['act'] ?? 'ALL'));
$filterModule = strtolower(trim($_GET['mod'] ?? 'all'));
$searchQ = trim($_GET['q'] ?? '');

$filtered = array_values(array_filter($logs, function ($row) use ($filterRole, $filterAction, $filterModule, $searchQ) {
    if ($filterRole !== 'all' && ($row['user_role'] ?? '') !== $filterRole) {
        return false;
    }
    if ($filterAction !== 'ALL' && strtoupper($row['action'] ?? '') !== $filterAction) {
        return false;
    }
    if ($filterModule !== 'all' && strtolower($row['module'] ?? '') !== $filterModule) {
        return false;
    }
    if ($searchQ !== '') {
        $haystack = strtolower(
            ($row['username'] ?? '') . ' ' .
            ($row['module'] ?? '') . ' ' .
            ($row['record_id'] ?? '') . ' ' .
            ($row['description'] ?? '') . ' ' .
            ($row['ip_address'] ?? '')
        );
        if (strpos($haystack, strtolower($searchQ)) === false) {
            return false;
        }
    }
    return true;
}));

$actionBadge = function ($act) {
    switch (strtoupper((string)$act)) {
        case 'CREATE':
            return 'bg-success bg-opacity-10 text-success border border-success border-opacity-25';
        case 'UPDATE':
        case 'STATUS_CHANGE':
        case 'PASSWORD_RESET':
            return 'bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25';
        case 'DELETE':
            return 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25';
        case 'LOGIN':
            return 'bg-info bg-opacity-10 text-info border border-info border-opacity-25';
        case 'LOGOUT':
            return 'bg-secondary bg-opacity-10 text-secondary border';
        case 'ACCESS_DENIED':
        case 'LOGIN_FAILED':
            return 'bg-danger text-white';
        default:
            return 'bg-light text-dark border';
    }
};

$uniqueModules = [];
foreach ($logs as $l) {
    if (!empty($l['module'])) {
        $uniqueModules[$l['module']] = true;
    }
}
ksort($uniqueModules);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="h4 fw-bold mb-1 text-dark">User Activity &amp; Audit Logs</h2>
        <p class="text-muted mb-0 fs-14px">Complete audit trail of authentication, role changes, and Create/Update/Delete operations.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-primary px-3 py-2 fs-13px rounded-pill">
            Total Events: <?= count($logs); ?>
        </span>
        <?php if (!empty($logs) && has_permission('activity_logs', 'delete')): ?>
            <form method="POST" action="activity-logs" onsubmit="return confirm('Clear all activity logs permanently?');">
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                <input type="hidden" name="post_action" value="clear_all">
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="fas fa-trash-alt me-1"></i> Clear Logs
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Filters -->
<div class="admin-card mb-4">
    <div class="admin-card-body py-3">
        <form method="GET" action="activity-logs" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label fs-12px mb-1">Search User / Description / Record ID / IP</label>
                <input type="text" name="q" class="form-control form-control-sm" value="<?= htmlspecialchars($searchQ); ?>" placeholder="Search audit logs...">
            </div>
            <div class="col-md-2">
                <label class="form-label fs-12px mb-1">Role</label>
                <select name="role" class="form-select form-select-sm">
                    <option value="all" <?= $filterRole === 'all' ? 'selected' : ''; ?>>All Roles</option>
                    <?php foreach (get_admin_roles() as $rk => $rl): ?>
                        <option value="<?= htmlspecialchars($rk); ?>" <?= $filterRole === $rk ? 'selected' : ''; ?>><?= htmlspecialchars($rl); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fs-12px mb-1">Action</label>
                <select name="act" class="form-select form-select-sm">
                    <option value="ALL" <?= $filterAction === 'ALL' ? 'selected' : ''; ?>>All Actions</option>
                    <?php foreach (['LOGIN', 'LOGOUT', 'LOGIN_FAILED', 'CREATE', 'UPDATE', 'DELETE', 'STATUS_CHANGE', 'PASSWORD_RESET', 'ACCESS_DENIED'] as $a): ?>
                        <option value="<?= $a; ?>" <?= $filterAction === $a ? 'selected' : ''; ?>><?= $a; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fs-12px mb-1">Module</label>
                <select name="mod" class="form-select form-select-sm">
                    <option value="all" <?= $filterModule === 'all' ? 'selected' : ''; ?>>All Modules</option>
                    <?php foreach (array_keys($uniqueModules) as $mk): ?>
                        <option value="<?= htmlspecialchars($mk); ?>" <?= $filterModule === $mk ? 'selected' : ''; ?>><?= htmlspecialchars($mk); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary-admin flex-fill"><i class="fas fa-filter me-1"></i> Filter</button>
                <a href="activity-logs" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Activity Logs Table -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="table admin-table align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 145px;">Date &amp; Time</th>
                    <th style="width: 170px;">User &amp; Role</th>
                    <th style="width: 130px;">Action</th>
                    <th style="width: 150px;">Module / Record</th>
                    <th style="min-width: 240px;">Description</th>
                    <th style="width: 130px;">IP Address</th>
                    <th style="width: 100px;" class="text-end">Changes</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($filtered)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="fas fa-history fa-3x mb-3 text-secondary d-block opacity-50"></i>
                            <div class="fw-semibold fs-15px">No activity logs recorded yet.</div>
                            <small class="text-muted">Logins, logouts, and CRUD actions will appear here automatically.</small>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($filtered as $row):
                        $lid = (int)($row['id'] ?? 0);
                        $ts = !empty($row['created_at']) ? strtotime($row['created_at']) : time();
                        $hasDiff = !empty($row['old_values']) || !empty($row['new_values']);
                    ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="fw-semibold text-dark fs-13px"><?= date('d M Y', $ts); ?></div>
                                <small class="text-muted fs-11px"><i class="far fa-clock me-1"></i><?= date('h:i:s A', $ts); ?></small>
                            </td>
                            <td>
                                <div class="fw-bold text-dark fs-13px">@<?= htmlspecialchars($row['username'] ?? 'system'); ?></div>
                                <span class="badge rounded-pill fs-11px <?= get_role_badge_class($row['user_role'] ?? ''); ?>">
                                    <?= htmlspecialchars(get_role_label($row['user_role'] ?? '')); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge px-2 py-1 rounded-pill fw-semibold fs-11px <?= $actionBadge($row['action'] ?? ''); ?>">
                                    <?= htmlspecialchars($row['action'] ?? ''); ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark fs-12px"><?= htmlspecialchars($row['module'] ?? ''); ?></div>
                                <?php if ($row['record_id'] !== null && $row['record_id'] !== ''): ?>
                                    <small class="text-muted fs-11px">Record: #<?= htmlspecialchars($row['record_id']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fs-13px text-dark" style="max-width: 320px; word-break: break-word;">
                                    <?= htmlspecialchars($row['description'] ?? ''); ?>
                                </div>
                            </td>
                            <td class="font-monospace fs-12px text-muted">
                                <?= htmlspecialchars($row['ip_address'] ?: '—'); ?>
                            </td>
                            <td class="text-end">
                                <?php if ($hasDiff): ?>
                                    <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#actModal<?= $lid; ?>" title="View Old / New Values">
                                        <i class="fas fa-exchange-alt"></i>
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted fs-12px">&mdash;</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Old / New Diff Modals -->
<?php foreach ($filtered as $row):
    $lid = (int)($row['id'] ?? 0);
    if (empty($row['old_values']) && empty($row['new_values'])) continue;
    $oldPretty = !empty($row['old_values']) ? json_encode(json_decode($row['old_values'], true) ?: $row['old_values'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
    $newPretty = !empty($row['new_values']) ? json_encode(json_decode($row['new_values'], true) ?: $row['new_values'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
?>
    <div class="modal fade" id="actModal<?= $lid; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">
                        Audit Log #<?= $lid; ?> &mdash; <?= htmlspecialchars(($row['action'] ?? '') . ' on ' . ($row['module'] ?? '')); ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3 fs-13px">
                        <div class="col-md-4"><strong>User:</strong> @<?= htmlspecialchars($row['username'] ?? ''); ?> (<?= htmlspecialchars(get_role_label($row['user_role'] ?? '')); ?>)</div>
                        <div class="col-md-4"><strong>Record ID:</strong> <?= htmlspecialchars($row['record_id'] ?: '—'); ?></div>
                        <div class="col-md-4"><strong>IP &amp; Time:</strong> <?= htmlspecialchars(($row['ip_address'] ?: '—') . ' · ' . ($row['created_at'] ?? '')); ?></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-danger fs-12px text-uppercase">Old Values</label>
                            <pre class="p-3 bg-light border rounded fs-12px mb-0" style="max-height: 360px; overflow: auto; white-space: pre-wrap; word-break: break-word;"><?= htmlspecialchars($oldPretty ?: 'No previous data (Create / Auth event)'); ?></pre>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-success fs-12px text-uppercase">New Values</label>
                            <pre class="p-3 bg-dark text-light rounded fs-12px mb-0" style="max-height: 360px; overflow: auto; white-space: pre-wrap; word-break: break-word;"><?= htmlspecialchars($newPretty ?: 'Record deleted / no new payload'); ?></pre>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
