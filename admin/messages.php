<?php
require_once __DIR__ . '/includes/auth.php';

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Handle Delete
if ($action === 'delete' && $id) {
    verify_csrf();
    delete_item('messages', $id);
    set_flash('success', 'Contact message has been removed.');
    header('Location: messages');
    exit;
}

$pageTitle = 'Contact Inquiries';
$currentMenu = 'messages';

require_once __DIR__ . '/includes/header.php';

$messages = get_data('messages');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h2 class="h4 fw-bold mb-1 text-dark">Contact Inquiries</h2>
        <p class="text-muted mb-0 fs-14px">Messages submitted by website visitors through the contact form.</p>
    </div>
    <span class="badge bg-primary px-3 py-2 fs-13px rounded-pill shadow-xs">
        <i class="fas fa-envelope-open me-1"></i> Total Inquiries: <?= count($messages); ?>
    </span>
</div>

<div class="admin-card">
    <div class="table-responsive">
        <table class="table admin-table align-middle">
            <thead>
                <tr>
                    <th style="width: 130px;">Date &amp; Time</th>
                    <th style="min-width: 220px;">Sender</th>
                    <th style="min-width: 200px;">Contact Info</th>
                    <th style="width: 170px;">Subject</th>
                    <th style="min-width: 250px;">Message Excerpt</th>
                    <th style="width: 100px;" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($messages)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="fas fa-inbox fa-3x mb-3 text-secondary d-block opacity-50"></i>
                            <div class="fw-semibold fs-15px">No contact inquiries received yet.</div>
                            <small class="text-muted">Inquiries sent via the Contact page form will appear here.</small>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($messages as $msg): 
                        $rawDate = $msg['date'] ?? '';
                        $formattedDate = !empty($rawDate) ? date('d M Y', strtotime($rawDate)) : date('d M Y');
                        $formattedTime = !empty($rawDate) ? date('h:i A', strtotime($rawDate)) : '';
                        $initials = '';
                        $nameParts = explode(' ', trim($msg['name'] ?? 'User'));
                        foreach ($nameParts as $np) {
                            if (!empty($np)) $initials .= strtoupper($np[0]);
                            if (strlen($initials) >= 2) break;
                        }
                        if (empty($initials)) $initials = 'U';
                    ?>
                        <tr>
                            <!-- Date & Time -->
                            <td class="text-nowrap">
                                <div class="fw-semibold text-dark fs-13px"><?= htmlspecialchars($formattedDate); ?></div>
                                <?php if (!empty($formattedTime)): ?>
                                    <small class="text-muted fs-11px"><i class="far fa-clock me-1"></i><?= htmlspecialchars($formattedTime); ?></small>
                                <?php endif; ?>
                            </td>

                            <!-- Sender -->
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle me-3 flex-shrink-0 fw-bold d-flex align-items-center justify-content-center shadow-xs" 
                                         style="width: 38px; height: 38px; font-size: 13px; background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); color: #b45309; border: 1px solid #fcd34d;">
                                        <?= htmlspecialchars($initials); ?>
                                    </div>
                                    <div class="text-truncate">
                                        <div class="fw-bold text-dark fs-14px"><?= htmlspecialchars($msg['name'] ?? 'Anonymous'); ?></div>
                                    </div>
                                </div>
                            </td>

                            <!-- Contact Info -->
                            <td>
                                <div class="mb-1 text-truncate" style="max-width: 200px;">
                                    <a href="mailto:<?= htmlspecialchars($msg['email'] ?? ''); ?>" class="text-dark text-decoration-none fs-13px fw-500 hover-primary" title="<?= htmlspecialchars($msg['email'] ?? ''); ?>">
                                        <i class="fas fa-envelope text-muted me-1 fs-12px"></i><?= htmlspecialchars($msg['email'] ?? '—'); ?>
                                    </a>
                                </div>
                                <?php if (!empty($msg['phone'])): ?>
                                    <div>
                                        <a href="tel:<?= preg_replace('/[^0-9+]/', '', $msg['phone']); ?>" class="text-muted fs-12px text-decoration-none">
                                            <i class="fas fa-phone-alt text-success me-1 fs-11px"></i><?= htmlspecialchars($msg['phone']); ?>
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <small class="text-muted">—</small>
                                <?php endif; ?>
                            </td>

                            <!-- Subject Badge -->
                            <td>
                                <span class="badge bg-light text-dark border px-3 py-2 rounded-pill fw-semibold fs-12px text-wrap lh-base">
                                    <?= htmlspecialchars($msg['subject'] ?? 'General Inquiry'); ?>
                                </span>
                            </td>

                            <!-- Message Excerpt -->
                            <td>
                                <div class="text-muted fs-13px text-truncate" style="max-width: 280px;" title="<?= htmlspecialchars($msg['message'] ?? ''); ?>">
                                    <?= htmlspecialchars(mb_strimwidth($msg['message'] ?? '', 0, 50, '...')); ?>
                                    <button type="button" class="btn btn-link btn-sm p-0 ms-1 text-primary text-decoration-none fw-semibold fs-12px" 
                                            data-bs-toggle="modal" data-bs-target="#msgModal<?= $msg['id']; ?>">
                                        Read &rarr;
                                    </button>
                                </div>
                            </td>

                            <!-- Actions -->
                            <td class="text-end">
                                <div class="action-btns d-inline-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-info" 
                                            title="View Message" 
                                            data-bs-toggle="modal" data-bs-target="#msgModal<?= $msg['id']; ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="messages?action=delete&id=<?= $msg['id']; ?>&csrf=<?= csrf_token(); ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       title="Delete Message" 
                                       onclick="return confirm('Are you sure you want to delete this message?');">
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

<!-- Modals for Full Message Details -->
<?php if (!empty($messages)): ?>
    <?php foreach ($messages as $msg): 
        $rawDate = $msg['date'] ?? '';
        $formattedDate = !empty($rawDate) ? date('d M Y, h:i A', strtotime($rawDate)) : 'Recent';
    ?>
        <div class="modal fade" id="msgModal<?= $msg['id']; ?>" tabindex="-1" aria-labelledby="msgModalLabel<?= $msg['id']; ?>" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                <div class="modal-content border-0 shadow-lg text-start" style="border-radius: 16px; overflow: hidden; background-color: #ffffff;">
                    <div class="modal-header bg-light py-3 px-4 border-bottom">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center fw-bold shadow-xs flex-shrink-0" style="width: 42px; height: 42px; font-size: 16px;">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div>
                                <h5 class="modal-title fw-bold text-dark mb-0 fs-16px" id="msgModalLabel<?= $msg['id']; ?>">
                                    <?= htmlspecialchars($msg['subject'] ?? 'Website Inquiry'); ?>
                                </h5>
                                <div class="text-muted fs-12px mt-1">From: <strong class="text-dark"><?= htmlspecialchars($msg['name'] ?? 'Visitor'); ?></strong> &bull; <?= htmlspecialchars($formattedDate); ?></div>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-4 text-start">
                        <div class="row g-3 mb-4">
                            <div class="col-sm-6">
                                <div class="p-3 bg-light rounded-3 border h-100">
                                    <small class="text-muted d-block mb-1 text-uppercase fw-semibold fs-11px">Sender Email</small>
                                    <a href="mailto:<?= htmlspecialchars($msg['email'] ?? ''); ?>" class="fw-semibold text-primary text-decoration-none fs-13px d-block text-truncate hover-primary" title="<?= htmlspecialchars($msg['email'] ?? ''); ?>">
                                        <i class="fas fa-envelope me-1 text-muted"></i><?= htmlspecialchars($msg['email'] ?? '—'); ?>
                                    </a>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-3 bg-light rounded-3 border h-100">
                                    <small class="text-muted d-block mb-1 text-uppercase fw-semibold fs-11px">Sender Phone</small>
                                    <div class="fw-semibold text-dark fs-13px">
                                        <?= !empty($msg['phone']) ? htmlspecialchars($msg['phone']) : '<span class="text-muted">Not Provided</span>'; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="form-label fw-bold text-dark fs-14px mb-2 d-flex align-items-center gap-2">
                                <i class="fas fa-comment-dots text-primary"></i> Message Content:
                            </label>
                            <div class="modal-cover-note-box text-start" style="max-height: 280px; overflow-y: auto;">
                                <?= htmlspecialchars($msg['message'] ?? ''); ?>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-light py-3 px-4 border-top d-flex justify-content-between align-items-center">
                        <a href="mailto:<?= htmlspecialchars($msg['email'] ?? ''); ?>?subject=Re:%20<?= urlencode($msg['subject'] ?? 'Website Inquiry'); ?>" class="btn btn-sm btn-primary px-3 shadow-xs">
                            <i class="fas fa-reply me-1"></i> Reply via Email
                        </a>
                        <button type="button" class="btn btn-sm btn-secondary px-4 py-2" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
