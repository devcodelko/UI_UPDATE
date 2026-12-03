<?php
require_once __DIR__ . '/includes/auth.php';

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($action === 'delete') {
    require_permission('applications', 'delete');
} else {
    require_permission('applications', 'view');
}

// Handle Delete
if ($action === 'delete' && $id) {
    require_permission('applications', 'delete');
    verify_csrf();
    $oldApp = get_item('applications', $id);
    delete_item('applications', $id);
    log_activity('DELETE', 'applications', $id, "Deleted job application from '" . ($oldApp['name'] ?? "#{$id}") . "'", $oldApp, null);
    set_flash('success', 'Application record has been removed.');
    header('Location: applications');
    exit;
}

$pageTitle = 'Job Applications';
$currentMenu = 'applications';

require_once __DIR__ . '/includes/header.php';

$applications = get_data('applications');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="h4 fw-bold mb-1 text-dark">Job Applications</h2>
        <p class="text-muted mb-0 fs-14px">Candidate submissions received via the career application forms with resumes.</p>
    </div>
    <span class="badge bg-primary px-3 py-2 fs-13px rounded-pill shadow-xs">
        <i class="fas fa-users me-1"></i> Total Applications: <?= count($applications); ?>
    </span>
</div>

<div class="admin-card">
    <div class="table-responsive">
        <table class="table admin-table align-middle" id="applicationsAdminTable" data-sortable-table="1">
            <thead>
                <tr>
                    <th style="width: 145px;" class="sortable-th" data-sort-col="0" data-sort-type="number" data-sort-dir="desc">
                        Date &amp; Time <i class="fas fa-sort-down ms-1 sort-icon text-primary"></i>
                    </th>
                    <th style="min-width: 260px;" class="sortable-th" data-sort-col="1" data-sort-type="text">
                        Candidate <i class="fas fa-sort ms-1 sort-icon text-muted opacity-50"></i>
                    </th>
                    <th style="width: 180px;" class="sortable-th" data-sort-col="2" data-sort-type="text">
                        Applied Role <i class="fas fa-sort ms-1 sort-icon text-muted opacity-50"></i>
                    </th>
                    <th style="min-width: 220px;" class="sortable-th" data-sort-col="3" data-sort-type="text">
                        Contact Info <i class="fas fa-sort ms-1 sort-icon text-muted opacity-50"></i>
                    </th>
                    <th style="width: 160px;" class="sortable-th" data-sort-col="4" data-sort-type="number">
                        Resume / CV <i class="fas fa-sort ms-1 sort-icon text-muted opacity-50"></i>
                    </th>
                    <th style="width: 100px;" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($applications)): ?>
                    <tr class="empty-row">
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="fas fa-user-graduate fa-3x mb-3 text-secondary d-block opacity-50"></i>
                            <div class="fw-semibold fs-15px">No candidate applications received yet.</div>
                            <small class="text-muted">Applications submitted through the Careers page will appear here.</small>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($applications as $app): 
                        $rawDate = $app['date'] ?? '';
                        $formattedDate = !empty($rawDate) ? date('d M Y', strtotime($rawDate)) : date('d M Y');
                        $formattedTime = !empty($rawDate) ? date('h:i A', strtotime($rawDate)) : '';
                        $dateTs = !empty($rawDate) ? (strtotime($rawDate) ?: (int)($app['id'] ?? 0)) : (int)($app['id'] ?? 0);
                        $initials = '';
                        $nameParts = explode(' ', trim($app['name'] ?? 'Candidate'));
                        foreach ($nameParts as $np) {
                            if (!empty($np)) $initials .= strtoupper($np[0]);
                            if (strlen($initials) >= 2) break;
                        }
                        if (empty($initials)) $initials = 'C';
                    ?>
                        <tr>
                            <!-- Date & Time -->
                            <td class="text-nowrap" data-sort="<?= (int)$dateTs; ?>">
                                <div class="fw-semibold text-dark fs-13px"><?= htmlspecialchars($formattedDate); ?></div>
                                <?php if (!empty($formattedTime)): ?>
                                    <small class="text-muted fs-11px"><i class="far fa-clock me-1"></i><?= htmlspecialchars($formattedTime); ?></small>
                                <?php endif; ?>
                            </td>

                            <!-- Candidate Name & Truncated Note -->
                            <td data-sort="<?= htmlspecialchars(mb_strtolower(trim((string)($app['name'] ?? 'Anonymous')))); ?>">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle me-3 flex-shrink-0 fw-bold d-flex align-items-center justify-content-center shadow-xs" 
                                         style="width: 40px; height: 40px; font-size: 14px; background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%); color: #0369a1; border: 1px solid #7dd3fc;">
                                        <?= htmlspecialchars($initials); ?>
                                    </div>
                                    <div style="min-width: 0;">
                                        <div class="fw-bold text-dark fs-14px text-truncate"><?= htmlspecialchars($app['name'] ?? 'Anonymous'); ?></div>
                                        <?php if (!empty($app['cover_note'])): ?>
                                            <div class="text-muted fs-12px text-truncate mt-1" style="max-width: 280px;" title="<?= htmlspecialchars($app['cover_note']); ?>">
                                                <?= htmlspecialchars(mb_strimwidth($app['cover_note'], 0, 55, '...')); ?>
                                                <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-primary text-decoration-none fw-semibold fs-11px" 
                                                        data-bs-toggle="modal" data-bs-target="#appModal<?= $app['id']; ?>">
                                                    Read Note &rarr;
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <small class="text-muted fs-11px">No cover note attached</small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>

                            <!-- Applied Role Badge -->
                            <td data-sort="<?= htmlspecialchars(mb_strtolower(trim((string)($app['role'] ?? 'General Application')))); ?>">
                                <span class="badge bg-light text-dark border px-3 py-2 rounded-pill fw-semibold fs-12px text-wrap lh-base">
                                    <i class="fas fa-briefcase me-1 text-primary"></i> <?= htmlspecialchars($app['role'] ?? 'General Application'); ?>
                                </span>
                            </td>

                            <!-- Contact Info -->
                            <td data-sort="<?= htmlspecialchars(mb_strtolower(trim((string)($app['email'] ?? ($app['phone'] ?? ''))))); ?>">
                                <div class="mb-1 text-truncate" style="max-width: 220px;">
                                    <a href="mailto:<?= htmlspecialchars($app['email'] ?? ''); ?>" class="text-dark text-decoration-none fs-13px fw-500 hover-primary" title="<?= htmlspecialchars($app['email'] ?? ''); ?>">
                                        <i class="fas fa-envelope text-muted me-1 fs-12px"></i><?= htmlspecialchars($app['email'] ?? '—'); ?>
                                    </a>
                                </div>
                                <?php if (!empty($app['phone'])): ?>
                                    <div>
                                        <a href="tel:<?= preg_replace('/[^0-9+]/', '', $app['phone']); ?>" class="text-muted fs-12px text-decoration-none">
                                            <i class="fas fa-phone-alt text-success me-1 fs-11px"></i><?= htmlspecialchars($app['phone']); ?>
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <small class="text-muted">—</small>
                                <?php endif; ?>
                            </td>

                            <!-- Resume / CV Download -->
                            <td data-sort="<?= !empty($app['resume_path']) ? 1 : 0; ?>">
                                <?php if (!empty($app['resume_path'])): ?>
                                    <a href="../<?= htmlspecialchars($app['resume_path']); ?>" target="_blank" 
                                       class="btn btn-sm btn-outline-primary btn-has-text shadow-xs" 
                                       title="Download Candidate CV">
                                        <i class="fas fa-file-pdf text-danger me-1 fs-14px"></i> Download CV
                                    </a>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted border px-2 py-1 fs-11px">
                                        <i class="fas fa-times me-1"></i> No CV File
                                    </span>
                                <?php endif; ?>
                            </td>

                            <!-- Action Buttons -->
                            <td class="text-end">
                                <div class="action-btns d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-info" 
                                            title="View Full Application Details" 
                                            data-bs-toggle="modal" data-bs-target="#appModal<?= $app['id']; ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if (has_permission('applications', 'delete')): ?>
                                    <a href="applications?action=delete&id=<?= $app['id']; ?>&csrf=<?= csrf_token(); ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       title="Delete Record" 
                                       onclick="return confirm('Are you sure you want to delete this job application? This action cannot be undone.');">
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

<!-- Modals for Full Candidate Details -->
<?php if (!empty($applications)): ?>
    <?php foreach ($applications as $app): 
        $rawDate = $app['date'] ?? '';
        $formattedDate = !empty($rawDate) ? date('d M Y, h:i A', strtotime($rawDate)) : 'Recent';
    ?>
        <div class="modal fade" id="appModal<?= $app['id']; ?>" tabindex="-1" aria-labelledby="appModalLabel<?= $app['id']; ?>" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                <div class="modal-content border-0 shadow-lg text-start" style="border-radius: 16px; overflow: hidden; background-color: #ffffff;">
                    <div class="modal-header bg-light py-3 px-4 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold shadow-xs flex-shrink-0" style="width: 42px; height: 42px; font-size: 16px;">
                                <i class="fas fa-user-tie"></i>
                            </div>
                            <div>
                                <h5 class="modal-title fw-bold text-dark mb-0 fs-16px" id="appModalLabel<?= $app['id']; ?>">
                                    <?= htmlspecialchars($app['name'] ?? 'Candidate'); ?>
                                </h5>
                                <div class="text-muted fs-12px mt-1">Applied for: <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 rounded-pill fw-semibold"><?= htmlspecialchars($app['role'] ?? 'General Application'); ?></span></div>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-4 text-start">
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <div class="p-3 bg-light rounded-3 border h-100">
                                    <small class="text-muted d-block mb-1 text-uppercase fw-semibold fs-11px">Applied Position</small>
                                    <div class="fw-bold text-dark fs-14px"><?= htmlspecialchars($app['role'] ?? 'General Application'); ?></div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-light rounded-3 border h-100">
                                    <small class="text-muted d-block mb-1 text-uppercase fw-semibold fs-11px">Email Address</small>
                                    <a href="mailto:<?= htmlspecialchars($app['email'] ?? ''); ?>" class="fw-semibold text-primary text-decoration-none fs-13px d-block text-truncate hover-primary" title="<?= htmlspecialchars($app['email'] ?? ''); ?>">
                                        <i class="fas fa-envelope me-1 text-muted"></i><?= htmlspecialchars($app['email'] ?? '—'); ?>
                                    </a>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-3 bg-light rounded-3 border h-100">
                                    <small class="text-muted d-block mb-1 text-uppercase fw-semibold fs-11px">Mobile Number</small>
                                    <div class="fw-semibold text-dark fs-13px">
                                        <?php if (!empty($app['phone'])): ?>
                                            <a href="tel:<?= preg_replace('/[^0-9+]/', '', $app['phone']); ?>" class="text-dark text-decoration-none">
                                                <i class="fas fa-phone-alt me-1 text-success"></i><?= htmlspecialchars($app['phone']); ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4 text-start">
                            <label class="form-label fw-bold text-dark fs-14px mb-2 d-flex align-items-center gap-2">
                                <i class="fas fa-quote-left text-primary"></i> Cover Note / Candidate Statement:
                            </label>
                            <?php if (!empty($app['cover_note'])): ?>
                                <div class="modal-cover-note-box text-start" style="max-height: 250px; overflow-y: auto;">
                                    <?= htmlspecialchars($app['cover_note']); ?>
                                </div>
                            <?php else: ?>
                                <div class="p-3 bg-light rounded-3 border text-muted fs-13px fst-italic">
                                    No cover note provided by the candidate.
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex flex-wrap align-items-center justify-content-between p-3 rounded-3 border bg-white shadow-xs gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="text-danger fs-1"><i class="fas fa-file-pdf"></i></div>
                                <div>
                                    <div class="fw-bold text-dark fs-14px">Candidate Resume / CV</div>
                                    <small class="text-muted fs-12px">Received on <?= htmlspecialchars($formattedDate); ?></small>
                                </div>
                            </div>
                            <?php if (!empty($app['resume_path'])): ?>
                                <a href="../<?= htmlspecialchars($app['resume_path']); ?>" target="_blank" class="btn btn-primary px-4 py-2 fw-semibold fs-13px shadow-xs d-inline-flex align-items-center gap-2">
                                    <i class="fas fa-download"></i> Download Resume
                                </a>
                            <?php else: ?>
                                <span class="badge bg-secondary px-3 py-2">No File Attached</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="modal-footer bg-light py-3 px-4 border-top d-flex justify-content-between align-items-center">
                        <a href="applications?action=delete&id=<?= $app['id']; ?>&csrf=<?= csrf_token(); ?>" 
                           class="btn btn-sm btn-outline-danger" 
                           onclick="return confirm('Are you sure you want to permanently delete this application record?');">
                            <i class="fas fa-trash-alt me-1"></i> Delete Application
                        </a>
                        <button type="button" class="btn btn-sm btn-secondary px-4 py-2" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
