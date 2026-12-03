<?php
require_once __DIR__ . '/includes/auth.php';

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($action === 'resolve' || $action === 'reopen') {
    require_permission('error_logs', 'edit');
} elseif ($action === 'delete') {
    require_permission('error_logs', 'delete');
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_permission('error_logs', 'delete');
} else {
    require_permission('error_logs', 'view');
}

if ($action === 'resolve' && $id > 0) {
    verify_csrf();
    resolve_error_log($id, true);
    log_activity('UPDATE', 'error_logs', $id, "Marked error log #{$id} as resolved", ['is_resolved' => 0], ['is_resolved' => 1]);
    set_flash('success', "Error log #{$id} marked as resolved.");
    header('Location: error-logs');
    exit;
}

if ($action === 'reopen' && $id > 0) {
    verify_csrf();
    resolve_error_log($id, false);
    log_activity('UPDATE', 'error_logs', $id, "Reopened error log #{$id}", ['is_resolved' => 1], ['is_resolved' => 0]);
    set_flash('info', "Error log #{$id} marked as unresolved.");
    header('Location: error-logs');
    exit;
}

if ($action === 'delete' && $id > 0) {
    verify_csrf();
    $oldLog = get_item('error_logs', $id);
    delete_error_log($id);
    log_activity('DELETE', 'error_logs', $id, "Deleted error log #{$id}", $oldLog, null);
    set_flash('success', "Error log #{$id} deleted.");
    header('Location: error-logs');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $postAction = $_POST['post_action'] ?? '';
    if ($postAction === 'clear_resolved') {
        clear_error_logs('resolved');
        log_activity('DELETE', 'error_logs', 'resolved', 'Cleared resolved error logs');
        set_flash('success', 'All resolved error logs cleared.');
    } elseif ($postAction === 'clear_all') {
        clear_error_logs('all');
        log_activity('DELETE', 'error_logs', 'all', 'Cleared all error logs');
        set_flash('success', 'All error logs cleared.');
    }
    header('Location: error-logs');
    exit;
}

$pageTitle = 'System Error Logs';
$currentMenu = 'error-logs';
require_once __DIR__ . '/includes/header.php';

ensure_system_tables();
$allLogs = get_data('error_logs');
if (!is_array($allLogs)) {
    $allLogs = [];
}

$filterLevel = strtoupper(trim($_GET['level'] ?? 'ALL'));
$filterStatus = trim($_GET['status'] ?? 'all');
$searchQuery = trim($_GET['q'] ?? '');

$totalLogs = count($allLogs);
$unresolvedCount = 0;
$criticalCount = 0;
$warningNoticeCount = 0;

foreach ($allLogs as $log) {
    if (empty($log['is_resolved'])) {
        $unresolvedCount++;
    }
    $lv = strtoupper($log['level'] ?? 'ERROR');
    if (in_array($lv, ['FATAL', 'EXCEPTION', 'ERROR'], true)) {
        $criticalCount++;
    } else {
        $warningNoticeCount++;
    }
}

$filteredLogs = array_values(array_filter($allLogs, function ($log) use ($filterLevel, $filterStatus, $searchQuery) {
    $lv = strtoupper($log['level'] ?? 'ERROR');
    if ($filterLevel !== 'ALL' && $lv !== $filterLevel) {
        return false;
    }
    $isResolved = !empty($log['is_resolved']);
    if ($filterStatus === 'unresolved' && $isResolved) {
        return false;
    }
    if ($filterStatus === 'resolved' && !$isResolved) {
        return false;
    }
    if ($searchQuery !== '') {
        $haystack = strtolower(
            ($log['error_type'] ?? '') . ' ' .
            ($log['message'] ?? '') . ' ' .
            ($log['file'] ?? '') . ' ' .
            ($log['url'] ?? '')
        );
        if (strpos($haystack, strtolower($searchQuery)) === false) {
            return false;
        }
    }
    return true;
}));

$levelBadgeClass = function ($level) {
    switch (strtoupper((string)$level)) {
        case 'FATAL':
            return 'bg-danger text-white';
        case 'EXCEPTION':
        case 'ERROR':
            return 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25';
        case 'WARNING':
            return 'bg-warning bg-opacity-10 text-dark border border-warning border-opacity-50';
        case 'NOTICE':
            return 'bg-info bg-opacity-10 text-info border border-info border-opacity-25';
        default:
            return 'bg-secondary bg-opacity-10 text-secondary border';
    }
};
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="h4 fw-bold mb-1 text-dark">Application Error Logs</h2>
        <p class="text-muted mb-0 fs-14px">Real-time PHP, database, exception, and runtime logs recorded in the <code>error_logs</code> table.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <form method="POST" action="error-logs" class="d-inline" onsubmit="return confirm('Clear all resolved error logs?');">
            <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
            <input type="hidden" name="post_action" value="clear_resolved">
            <button type="submit" class="btn btn-sm btn-outline-admin">
                <i class="fas fa-broom me-1"></i> Clear Resolved
            </button>
        </form>
        <?php if ($totalLogs > 0): ?>
            <form method="POST" action="error-logs" class="d-inline" onsubmit="return confirm('Are you sure you want to clear ALL error logs?');">
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                <input type="hidden" name="post_action" value="clear_all">
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="fas fa-trash-alt me-1"></i> Clear All
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="stat-box">
            <div>
                <div class="stat-value"><?= $totalLogs; ?></div>
                <div class="stat-label">Total Logged Events</div>
            </div>
            <div class="stat-icon info"><i class="fas fa-bug"></i></div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-box">
            <div>
                <div class="stat-value <?= $unresolvedCount > 0 ? 'text-danger' : 'text-success'; ?>"><?= $unresolvedCount; ?></div>
                <div class="stat-label">Unresolved Issues</div>
            </div>
            <div class="stat-icon <?= $unresolvedCount > 0 ? 'accent' : 'success'; ?>"><i class="fas fa-exclamation-triangle"></i></div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-box">
            <div>
                <div class="stat-value text-danger"><?= $criticalCount; ?></div>
                <div class="stat-label">Errors &amp; Exceptions</div>
            </div>
            <div class="stat-icon primary"><i class="fas fa-times-circle"></i></div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-box">
            <div>
                <div class="stat-value text-warning"><?= $warningNoticeCount; ?></div>
                <div class="stat-label">Warnings &amp; Info</div>
            </div>
            <div class="stat-icon purple"><i class="fas fa-info-circle"></i></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="admin-card mb-4">
    <div class="admin-card-body py-3">
        <form method="GET" action="error-logs" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label fs-12px mb-1">Search Message / File / URL</label>
                <input type="text" name="q" class="form-control form-control-sm" value="<?= htmlspecialchars($searchQuery); ?>" placeholder="Search error details...">
            </div>
            <div class="col-md-2">
                <label class="form-label fs-12px mb-1">Severity Level</label>
                <select name="level" class="form-select form-select-sm">
                    <option value="ALL" <?= $filterLevel === 'ALL' ? 'selected' : ''; ?>>All Levels</option>
                    <option value="FATAL" <?= $filterLevel === 'FATAL' ? 'selected' : ''; ?>>FATAL</option>
                    <option value="EXCEPTION" <?= $filterLevel === 'EXCEPTION' ? 'selected' : ''; ?>>EXCEPTION</option>
                    <option value="ERROR" <?= $filterLevel === 'ERROR' ? 'selected' : ''; ?>>ERROR</option>
                    <option value="WARNING" <?= $filterLevel === 'WARNING' ? 'selected' : ''; ?>>WARNING</option>
                    <option value="NOTICE" <?= $filterLevel === 'NOTICE' ? 'selected' : ''; ?>>NOTICE</option>
                    <option value="INFO" <?= $filterLevel === 'INFO' ? 'selected' : ''; ?>>INFO</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fs-12px mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="all" <?= $filterStatus === 'all' ? 'selected' : ''; ?>>All Status</option>
                    <option value="unresolved" <?= $filterStatus === 'unresolved' ? 'selected' : ''; ?>>Unresolved</option>
                    <option value="resolved" <?= $filterStatus === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary-admin flex-fill">
                    <i class="fas fa-filter me-1"></i> Filter
                </button>
                <a href="error-logs" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Error Logs Table -->
<div class="admin-card">
    <div class="table-responsive">
        <table class="table admin-table align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 145px;">Time</th>
                    <th style="width: 130px;">Level &amp; Type</th>
                    <th style="min-width: 280px;">Message &amp; Source</th>
                    <th style="min-width: 180px;">Request</th>
                    <th style="width: 110px;">Status</th>
                    <th style="width: 140px;" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($filteredLogs)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="fas fa-shield-alt fa-3x mb-3 text-success d-block opacity-50"></i>
                            <div class="fw-semibold fs-15px">No error logs found.</div>
                            <small class="text-muted">System is healthy — no matching errors recorded.</small>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($filteredLogs as $log):
                        $logId = (int)($log['id'] ?? 0);
                        $lv = strtoupper($log['level'] ?? 'ERROR');
                        $isResolved = !empty($log['is_resolved']);
                        $createdAt = !empty($log['created_at']) ? strtotime($log['created_at']) : time();
                        $shortFile = !empty($log['file']) ? basename($log['file']) . ':' . (int)($log['line'] ?? 0) : '—';
                    ?>
                        <tr>
                            <td class="text-nowrap">
                                <div class="fw-semibold text-dark fs-13px">#<?= $logId; ?> &middot; <?= date('d M Y', $createdAt); ?></div>
                                <small class="text-muted fs-11px"><i class="far fa-clock me-1"></i><?= date('h:i:s A', $createdAt); ?></small>
                            </td>
                            <td>
                                <span class="badge px-2 py-1 rounded-pill fw-semibold fs-11px <?= $levelBadgeClass($lv); ?>">
                                    <?= htmlspecialchars($lv); ?>
                                </span>
                                <div class="text-muted fs-11px mt-1 text-truncate" style="max-width: 140px;" title="<?= htmlspecialchars($log['error_type'] ?? ''); ?>">
                                    <?= htmlspecialchars($log['error_type'] ?? 'Application Error'); ?>
                                </div>
                            </td>
                            <td>
                                <div class="fw-medium text-dark fs-13px mb-1" style="max-width: 420px; word-break: break-word;">
                                    <?= htmlspecialchars(mb_strimwidth($log['message'] ?? '', 0, 120, '...')); ?>
                                </div>
                                <small class="text-muted fs-12px font-monospace" title="<?= htmlspecialchars(($log['file'] ?? '') . ':' . ($log['line'] ?? 0)); ?>">
                                    <i class="fas fa-file-code me-1"></i><?= htmlspecialchars($shortFile); ?>
                                </small>
                            </td>
                            <td>
                                <div class="fs-12px text-dark text-truncate" style="max-width: 220px;" title="<?= htmlspecialchars($log['url'] ?? ''); ?>">
                                    <span class="badge bg-light text-dark border me-1"><?= htmlspecialchars($log['method'] ?? 'GET'); ?></span>
                                    <?= htmlspecialchars($log['url'] ?: '—'); ?>
                                </div>
                                <?php if (!empty($log['ip_address'])): ?>
                                    <small class="text-muted fs-11px"><i class="fas fa-network-wired me-1"></i><?= htmlspecialchars($log['ip_address']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($isResolved): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 rounded-pill fs-11px">
                                        <i class="fas fa-check-circle me-1"></i>Resolved
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-50 px-2 py-1 rounded-pill fs-11px">
                                        <i class="fas fa-clock me-1"></i>Open
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-info" title="View Details" data-bs-toggle="modal" data-bs-target="#logModal<?= $logId; ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if ($isResolved): ?>
                                        <a href="error-logs?action=reopen&id=<?= $logId; ?>&csrf=<?= csrf_token(); ?>" class="btn btn-sm btn-outline-warning" title="Reopen">
                                            <i class="fas fa-undo"></i>
                                        </a>
                                    <?php else: ?>
                                        <a href="error-logs?action=resolve&id=<?= $logId; ?>&csrf=<?= csrf_token(); ?>" class="btn btn-sm btn-outline-success" title="Mark Resolved">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    <?php endif; ?>
                                    <a href="error-logs?action=delete&id=<?= $logId; ?>&csrf=<?= csrf_token(); ?>" class="btn btn-sm btn-outline-danger" title="Delete Log" onclick="return confirm('Delete this error log entry?');">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Detail Modals (rendered outside table for valid HTML) -->
<?php foreach ($filteredLogs as $log):
    $logId = (int)($log['id'] ?? 0);
    $lv = strtoupper($log['level'] ?? 'ERROR');
?>
    <div class="modal fade" id="logModal<?= $logId; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold">
                        <span class="badge me-2 <?= $levelBadgeClass($lv); ?>"><?= htmlspecialchars($lv); ?></span>
                        Error Log #<?= $logId; ?> &mdash; <?= htmlspecialchars($log['error_type'] ?? 'Application Error'); ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold fs-12px text-uppercase text-muted">Error Message</label>
                        <div class="p-3 bg-light border rounded font-monospace fs-13px text-danger" style="white-space: pre-wrap; word-break: break-word;"><?= htmlspecialchars($log['message'] ?? ''); ?></div>
                    </div>
                    <div class="row g-3 mb-3 fs-13px">
                        <div class="col-md-8">
                            <strong>File:</strong> <code class="text-dark"><?= htmlspecialchars($log['file'] ?: '—'); ?></code>
                        </div>
                        <div class="col-md-4">
                            <strong>Line:</strong> <code><?= (int)($log['line'] ?? 0); ?></code>
                        </div>
                        <div class="col-md-8">
                            <strong>Request URL:</strong> <code><?= htmlspecialchars(($log['method'] ?? 'GET') . ' ' . ($log['url'] ?: '—')); ?></code>
                        </div>
                        <div class="col-md-4">
                            <strong>IP Address:</strong> <code><?= htmlspecialchars($log['ip_address'] ?: '—'); ?></code>
                        </div>
                        <div class="col-12">
                            <strong>Timestamp:</strong> <?= htmlspecialchars($log['created_at'] ?? ''); ?>
                        </div>
                        <?php if (!empty($log['user_agent'])): ?>
                            <div class="col-12">
                                <strong>User Agent:</strong>
                                <div class="text-muted fs-12px mt-1"><?= htmlspecialchars($log['user_agent']); ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($log['context'])): ?>
                        <div>
                            <label class="form-label fw-bold fs-12px text-uppercase text-muted">Context / Stack Trace</label>
                            <pre class="p-3 bg-dark text-light rounded fs-12px mb-0" style="max-height: 260px; overflow: auto; white-space: pre-wrap; word-break: break-word;"><?= htmlspecialchars(is_string($log['context']) ? $log['context'] : json_encode($log['context'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); ?></pre>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer bg-light">
                    <?php if (empty($log['is_resolved'])): ?>
                        <a href="error-logs?action=resolve&id=<?= $logId; ?>&csrf=<?= csrf_token(); ?>" class="btn btn-success btn-sm">
                            <i class="fas fa-check me-1"></i> Mark Resolved
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
