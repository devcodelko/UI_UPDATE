<?php
$pageTitle = 'Dashboard Overview';
$currentMenu = 'dashboard';

require_once __DIR__ . '/includes/header.php';

$services = get_data('services');
$projects = get_data('projects');
$team = get_data('team');
$blogs = get_data('blogs');
$careers = get_data('careers');
$applications = get_data('applications');
$messages = get_data('messages');
$settings = get_data('settings');
?>

<div class="row g-4 mb-4">
    <!-- Stat 1: Services -->
    <div class="col-xl-3 col-sm-6">
        <div class="stat-box">
            <div>
                <div class="stat-value"><?= count($services); ?></div>
                <div class="stat-label">Active Services</div>
            </div>
            <div class="stat-icon primary">
                <i class="fas fa-cogs"></i>
            </div>
        </div>
    </div>

    <!-- Stat 2: Projects -->
    <div class="col-xl-3 col-sm-6">
        <div class="stat-box">
            <div>
                <div class="stat-value"><?= count($projects); ?></div>
                <div class="stat-label">Showcase Projects</div>
            </div>
            <div class="stat-icon accent">
                <i class="fas fa-project-diagram"></i>
            </div>
        </div>
    </div>

    <!-- Stat 3: Blogs -->
    <div class="col-xl-3 col-sm-6">
        <div class="stat-box">
            <div>
                <div class="stat-value"><?= count($blogs); ?></div>
                <div class="stat-label">Published Articles</div>
            </div>
            <div class="stat-icon info">
                <i class="fas fa-newspaper"></i>
            </div>
        </div>
    </div>

    <!-- Stat 4: Careers -->
    <div class="col-xl-3 col-sm-6">
        <div class="stat-box">
            <div>
                <div class="stat-value"><?= count($careers); ?></div>
                <div class="stat-label">Job Openings</div>
            </div>
            <div class="stat-icon purple">
                <i class="fas fa-briefcase"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Stat 5: Inquiries -->
    <div class="col-xl-4 col-sm-6">
        <div class="stat-box">
            <div>
                <div class="stat-value text-primary"><?= count($messages); ?></div>
                <div class="stat-label">Contact Inquiries</div>
            </div>
            <div class="stat-icon success">
                <i class="fas fa-envelope-open-text"></i>
            </div>
        </div>
    </div>

    <!-- Stat 6: Applications -->
    <div class="col-xl-4 col-sm-6">
        <div class="stat-box">
            <div>
                <div class="stat-value text-warning"><?= count($applications); ?></div>
                <div class="stat-label">Job Applications</div>
            </div>
            <div class="stat-icon primary">
                <i class="fas fa-id-card"></i>
            </div>
        </div>
    </div>

    <!-- Stat 7: Team -->
    <div class="col-xl-4 col-sm-12">
        <div class="stat-box">
            <div>
                <div class="stat-value"><?= count($team); ?></div>
                <div class="stat-label">Team Members</div>
            </div>
            <div class="stat-icon info">
                <i class="fas fa-users"></i>
            </div>
        </div>
    </div>
</div>

<!-- Quick Action Shortcuts -->
<div class="admin-card mb-4">
    <div class="admin-card-header">
        <h3 class="admin-card-title"><i class="fas fa-bolt text-warning me-2"></i> Quick Actions</h3>
    </div>
    <div class="admin-card-body">
        <div class="d-flex flex-wrap gap-2">
            <a href="services?action=create" class="btn btn-outline-admin"><i class="fas fa-plus-circle text-primary me-1"></i> Add Service</a>
            <a href="projects?action=create" class="btn btn-outline-admin"><i class="fas fa-plus-circle text-warning me-1"></i> Add Project</a>
            <a href="blog?action=create" class="btn btn-outline-admin"><i class="fas fa-edit text-success me-1"></i> Write Blog Post</a>
            <a href="careers?action=create" class="btn btn-outline-admin"><i class="fas fa-user-plus text-info me-1"></i> Post Job Opening</a>
            <a href="settings" class="btn btn-outline-admin"><i class="fas fa-sliders-h text-secondary me-1"></i> Update Contact &amp; SEO</a>
            <a href="../" target="_blank" class="btn btn-primary-admin ms-auto"><i class="fas fa-external-link-alt me-1"></i> View Live Site</a>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Contact Inquiries -->
    <div class="col-lg-6">
        <div class="admin-card mb-0">
            <div class="admin-card-header">
                <h3 class="admin-card-title"><i class="fas fa-envelope me-2 text-primary"></i> Recent Inquiries</h3>
                <a href="messages" class="btn btn-sm btn-outline-admin">View All</a>
            </div>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Sender</th>
                            <th>Subject</th>
                            <th>Date</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($messages)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">
                                    <i class="fal fa-inbox fs-3 d-block mb-2"></i>
                                    No inquiry messages received yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach (array_slice(array_reverse($messages), 0, 5) as $msg): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($msg['name'] ?? 'Anonymous'); ?></strong>
                                        <div class="text-muted fs-12px"><?= htmlspecialchars($msg['email'] ?? ''); ?></div>
                                    </td>
                                    <td><?= htmlspecialchars($msg['subject'] ?? 'Website Inquiry'); ?></td>
                                    <td class="fs-12px text-muted"><?= htmlspecialchars($msg['date'] ?? 'Recent'); ?></td>
                                    <td class="text-end">
                                        <a href="messages?id=<?= urlencode($msg['id'] ?? 1); ?>" class="btn btn-sm btn-outline-admin" title="View Message" aria-label="View Message"><i class="fas fa-eye"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Job Applications -->
    <div class="col-lg-6">
        <div class="admin-card mb-0">
            <div class="admin-card-header">
                <h3 class="admin-card-title"><i class="fas fa-file-alt me-2 text-warning"></i> Recent Job Applications</h3>
                <a href="applications" class="btn btn-sm btn-outline-admin">View All</a>
            </div>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <th>Role</th>
                            <th>Date</th>
                            <th class="text-end">Resume</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($applications)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">
                                    <i class="fal fa-folder-open fs-3 d-block mb-2"></i>
                                    No job applications submitted yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach (array_slice(array_reverse($applications), 0, 5) as $app): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($app['name'] ?? $app['applicant_name'] ?? 'Candidate'); ?></strong>
                                        <div class="text-muted fs-12px"><?= htmlspecialchars($app['email'] ?? $app['applicant_email'] ?? ''); ?></div>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($app['role'] ?? $app['job_title'] ?? 'General'); ?></span></td>
                                    <td class="fs-12px text-muted"><?= htmlspecialchars($app['date'] ?? $app['submitted_at'] ?? 'Recent'); ?></td>
                                    <td class="text-end">
                                        <?php 
                                        $cvPath = $app['resume_path'] ?? $app['resume_file'] ?? '';
                                        if (!empty($cvPath)): 
                                        ?>
                                            <a href="../<?= htmlspecialchars($cvPath); ?>" target="_blank" class="btn btn-sm btn-outline-primary" title="Download CV"><i class="fas fa-download"></i></a>
                                        <?php else: ?>
                                            <span class="text-muted fs-12px">None</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
