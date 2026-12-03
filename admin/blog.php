<?php
require_once __DIR__ . '/includes/auth.php';

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

if ($action === 'create') {
    require_permission('blog', 'create');
} elseif ($action === 'edit' || $action === 'toggle') {
    require_permission('blog', 'edit');
} elseif ($action === 'delete') {
    require_permission('blog', 'delete');
} else {
    require_permission('blog', 'view');
}

$editItem = null;

if ($id) {
    $editItem = get_item('blogs', $id);
}

// Predefined Categories matching Frontend Filters
$standardCategories = [
    'technology' => 'Technology',
    'trending' => 'Trending',
    'artificial-intelligence' => 'Artificial Intelligence',
    'development' => 'Development',
    'ai-tools' => 'AI Tools',
    'comparison' => 'Comparison'
];

// Handle Form Submission (Create / Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['action_type']) && $_POST['action_type'] === 'save_header') {
        require_permission('blog', 'edit');
        $oldHeader = get_page_header('blog');
        $subtitle = trim($_POST['header_subtitle'] ?? 'Varion Blogs & Insights');
        $title = trim($_POST['header_title'] ?? 'Explore Technology, AI & Business Insights');
        $newHeader = ['subtitle' => $subtitle, 'title' => $title];

        save_page_header('blog', $newHeader);
        log_activity('UPDATE', 'blog', 'header', 'Updated Blog page header banner', $oldHeader, $newHeader);

        set_flash('success', 'Blog page banner header successfully updated!');
        header('Location: blog');
        exit;
    }

    $blogId = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    if ($blogId) {
        require_permission('blog', 'edit');
        $oldBlog = get_item('blogs', $blogId);
    } else {
        require_permission('blog', 'create');
        $oldBlog = null;
    }
    $title = trim($_POST['title'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    if (empty($slug)) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    }
    
    $rawCategory = trim($_POST['category'] ?? 'technology');
    $categorySlug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $rawCategory)));
    $categoryLabel = $standardCategories[$categorySlug] ?? ucwords(str_replace('-', ' ', $categorySlug));

    $author = trim($_POST['author'] ?? 'By Varion Advisors');
    $date = trim($_POST['date'] ?? date('F d, Y'));
    $excerpt = trim($_POST['excerpt'] ?? '');
    $content = trim($_POST['content'] ?? '');

    // Tags
    $tags = [];
    if (!empty($_POST['tags'])) {
        $tags = array_values(array_filter(array_map('trim', explode(',', $_POST['tags']))));
    }
    if (empty($tags)) {
        $tags = [$categoryLabel, 'Analysis', 'Insights'];
    }

    // Image upload
    $image = $editItem['image'] ?? 'assets/img/blog/varion/cybercrime.jpg';
    $uploadedImage = upload_image('image');
    if ($uploadedImage) {
        $image = $uploadedImage;
    }

    $blogData = [
        'id' => $blogId,
        'title' => $title,
        'slug' => $slug,
        'category' => $categorySlug,
        'category_label' => $categoryLabel,
        'author' => $author,
        'date' => $date,
        'image' => $image,
        'excerpt' => $excerpt,
        'content' => $content,
        'tags' => $tags,
        'is_active' => $oldBlog ? (int)($oldBlog['is_active'] ?? 1) : 1
    ];

    $savedBlog = save_item('blogs', $blogData);
    $savedId = $savedBlog['id'] ?? $blogId;
    if ($blogId) {
        log_activity('UPDATE', 'blog', $savedId, "Updated blog article '{$title}'", $oldBlog, $savedBlog);
    } else {
        log_activity('CREATE', 'blog', $savedId, "Published blog article '{$title}'", null, $savedBlog);
    }
    set_flash('success', 'Blog article successfully published/updated!');
    header('Location: blog');
    exit;
}

// Handle Toggle Active/Inactive
if ($action === 'toggle' && $id) {
    handle_admin_toggle_request('blogs', 'blog', $id, 'blog', 'title', 'Article');
}

// Handle Delete
if ($action === 'delete' && $id) {
    require_permission('blog', 'delete');
    verify_csrf();
    $oldBlog = get_item('blogs', $id);
    delete_item('blogs', $id);
    log_activity('DELETE', 'blog', $id, "Deleted blog article '" . ($oldBlog['title'] ?? "#{$id}") . "'", $oldBlog, null);
    set_flash('success', 'Blog article deleted successfully.');
    header('Location: blog');
    exit;
}

$pageTitle = 'Blogs & Insights Management';
$currentMenu = 'blog';
require_once __DIR__ . '/includes/header.php';

$blogs = get_data('blogs');
$blogHeader = get_page_header('blog');

// Admin Search filter
$search = trim($_GET['q'] ?? '');
$filterCategory = trim($_GET['cat'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');

if (!empty($search) || !empty($filterCategory) || $filterStatus !== '') {
    $blogs = array_filter($blogs, function($b) use ($search, $filterCategory, $filterStatus) {
        $matchQ = empty($search) || stripos($b['title'] ?? '', $search) !== false;
        $matchC = empty($filterCategory) || strcasecmp($b['category'] ?? '', $filterCategory) === 0;
        $isAct = (!isset($b['is_active']) || (int)$b['is_active'] === 1);
        $matchS = ($filterStatus === '') || ($filterStatus === 'active' && $isAct) || ($filterStatus === 'inactive' && !$isAct);
        return $matchQ && $matchC && $matchS;
    });
}

$blogs = array_values($blogs);
$allowedPerPage = [10, 25, 50];
$perPage = (int)($_GET['per_page'] ?? 10);
if (!in_array($perPage, $allowedPerPage, true)) {
    $perPage = 10;
}
$totalBlogsCount = count($blogs);
$totalPages = max(1, (int)ceil($totalBlogsCount / $perPage));
$currentPage = max(1, min($totalPages, (int)($_GET['page'] ?? 1)));
$offset = ($currentPage - 1) * $perPage;
$paginatedBlogs = array_slice($blogs, $offset, $perPage);
$showingFrom = $totalBlogsCount > 0 ? ($offset + 1) : 0;
$showingTo = $totalBlogsCount > 0 ? min($offset + count($paginatedBlogs), $totalBlogsCount) : 0;

$buildBlogPageUrl = function ($targetPage, $targetPerPage = null) use ($search, $filterCategory, $filterStatus, $perPage) {
    $params = [];
    if ($search !== '') $params['q'] = $search;
    if ($filterCategory !== '') $params['cat'] = $filterCategory;
    if ($filterStatus !== '') $params['status'] = $filterStatus;
    $pp = (int)($targetPerPage ?? $perPage);
    if ($pp !== 10) $params['per_page'] = $pp;
    if ((int)$targetPage > 1) $params['page'] = (int)$targetPage;
    return 'blog' . (!empty($params) ? ('?' . http_build_query($params)) : '');
};
?>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <!-- Form Card -->
    <div class="row">
        <div class="col-lg-10 mx-auto">
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3 class="admin-card-title">
                        <i class="fas fa-<?= $action === 'edit' ? 'edit' : 'newspaper'; ?> text-primary me-2"></i>
                        <?= $action === 'edit' ? 'Edit Blog Article' : 'Write New Article'; ?>
                    </h3>
                    <a href="blog" class="btn btn-sm btn-outline-admin"><i class="fas fa-arrow-left me-1"></i> Back to Articles</a>
                </div>
                <div class="admin-card-body">
                    <form method="POST" action="blog" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                        <?php if ($editItem): ?>
                            <input type="hidden" name="id" value="<?= htmlspecialchars($editItem['id']); ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Article Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control form-control-lg" value="<?= htmlspecialchars($editItem['title'] ?? ''); ?>" required placeholder="e.g. Data Silos – The Biggest Barrier for Businesses">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">URL Slug (leave blank to auto-generate)</label>
                                <input type="text" name="slug" class="form-control" value="<?= htmlspecialchars($editItem['slug'] ?? ''); ?>" placeholder="e.g. data-silos-biggest-barrier">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Category (Matches Frontend Filter Buttons) <span class="text-danger">*</span></label>
                                <select name="category" class="form-select" required>
                                    <?php 
                                    $currCat = strtolower($editItem['category'] ?? 'technology');
                                    foreach ($standardCategories as $catSlug => $catLabel):
                                    ?>
                                        <option value="<?= $catSlug; ?>" <?= ($currCat === $catSlug) ? 'selected' : ''; ?>>
                                            <?= $catLabel; ?> (<?= $catSlug; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Author Name</label>
                                <input type="text" name="author" class="form-control" value="<?= htmlspecialchars($editItem['author'] ?? 'By Varion Advisors'); ?>" placeholder="e.g. By Varion Advisors">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Publish Date</label>
                                <input type="text" name="date" class="form-control" value="<?= htmlspecialchars($editItem['date'] ?? 'October 28, 2024'); ?>" placeholder="e.g. October 28, 2024">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Featured Image</label>
                            <?php $hasBlogImg = ($action === 'edit' && !empty($editItem['image'])); ?>
                            <div class="d-flex align-items-center gap-3 mb-2 p-2 border rounded bg-light">
                                <img src="<?= $hasBlogImg ? ('../' . htmlspecialchars($editItem['image'])) : admin_dummy_image_uri('image'); ?>" alt="Featured Image Preview" style="width: 70px; height: 70px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border-color); background: #fff;">
                                <div>
                                    <div class="fw-semibold fs-13px text-dark" data-img-status><?= $hasBlogImg ? 'Current Image:' : 'No Image Uploaded'; ?></div>
                                    <small class="text-muted fw-medium" data-img-name><?= $hasBlogImg ? htmlspecialchars(basename($editItem['image'])) : 'Upload an image below'; ?></small>
                                </div>
                            </div>
                            <input type="file" name="image" class="form-control" accept="image/*">
                            <div class="form-text">Choose from your local computer, or keep current image.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Short Summary / Excerpt (Displayed on Cards)</label>
                            <textarea name="excerpt" class="form-control" rows="3" placeholder="Brief 2-3 sentence overview for the card list..."><?= htmlspecialchars($editItem['excerpt'] ?? ''); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Full Article Content <span class="text-danger">*</span></label>
                            <textarea name="content" id="blogContentEditor" class="form-control rich-editor" rows="12" placeholder="Full article body content, paragraphs, insights..."><?= htmlspecialchars($editItem['content'] ?? ''); ?></textarea>
                            <div class="form-text">Supports headings, formatting, lists, tables, links, and blockquotes.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Tags (comma-separated)</label>
                            <input type="text" name="tags" class="form-control" value="<?= htmlspecialchars(implode(', ', $editItem['tags'] ?? [])); ?>" placeholder="e.g. Technology, Big Data, Cloud, AI">
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="blog" class="btn btn-outline-admin">Cancel</a>
                            <button type="submit" class="btn btn-admin-primary">
                                <i class="fas fa-save me-1"></i> <?= $action === 'edit' ? 'Update Article' : 'Publish Article'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <?php if (has_permission('blog', 'edit')): ?>
    <!-- Page Banner / Header Card -->
    <div class="admin-card mb-4">
        <div class="admin-card-header">
            <h3 class="admin-card-title"><i class="fas fa-heading text-primary me-2"></i> Blog Page Banner / Header Section</h3>
        </div>
        <div class="admin-card-body">
            <form method="POST" action="blog">
                <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                <input type="hidden" name="action_type" value="save_header">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Sub-title / Badge</label>
                        <input type="text" name="header_subtitle" class="form-control" value="<?= htmlspecialchars($blogHeader['subtitle'] ?? 'Varion Blogs & Insights'); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Main Banner Heading</label>
                        <input type="text" name="header_title" class="form-control" value="<?= htmlspecialchars($blogHeader['title'] ?? 'Explore Technology, AI & Business Insights'); ?>" required>
                    </div>
                </div>
                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary-admin px-4"><i class="fas fa-save me-1"></i> Save Header Section</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Listing View -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Blogs &amp; Insights Management</h2>
            <p class="text-muted mb-0">Manage all articles across categories.</p>
        </div>
        <?php if (has_permission('blog', 'create')): ?>
        <a href="blog?action=create" class="btn btn-admin-primary">
            <i class="fas fa-pen-nib me-1"></i> Write New Article
        </a>
        <?php endif; ?>
    </div>

    <!-- Search & Filter Bar -->
    <div class="admin-card mb-4 p-3">
        <form method="GET" action="blog" class="row g-2 align-items-center">
            <?php if ($perPage !== 10): ?>
                <input type="hidden" name="per_page" value="<?= (int)$perPage; ?>">
            <?php endif; ?>
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Search by article title..." value="<?= htmlspecialchars($search); ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="cat" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($standardCategories as $catKey => $catName): ?>
                        <option value="<?= $catKey; ?>" <?= ($filterCategory === $catKey) ? 'selected' : ''; ?>><?= $catName; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" <?= ($filterStatus === 'active') ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?= ($filterStatus === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-admin-primary w-100"><i class="fas fa-filter me-1"></i> Filter</button>
                <?php if (!empty($search) || !empty($filterCategory) || $filterStatus !== ''): ?>
                    <a href="blog" class="btn btn-outline-secondary" title="Reset Filters"><i class="fas fa-times"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="admin-card">
        <div class="admin-table-responsive">
            <table class="table admin-table align-middle" id="blogsAdminTable" data-sortable-table="1">
                <thead>
                    <tr>
                        <th style="width: 65px;" class="sortable-th" data-sort-col="0" data-sort-type="number" data-sort-dir="desc">
                            # <i class="fas fa-sort-down ms-1 sort-icon text-primary"></i>
                        </th>
                        <th style="width: 70px;">Image</th>
                        <th class="sortable-th" data-sort-col="2" data-sort-type="text">
                            Article Title <i class="fas fa-sort ms-1 sort-icon text-muted opacity-50"></i>
                        </th>
                        <th class="sortable-th" data-sort-col="3" data-sort-type="text">
                            Category <i class="fas fa-sort ms-1 sort-icon text-muted opacity-50"></i>
                        </th>
                        <th class="sortable-th" data-sort-col="4" data-sort-type="text">
                            Author <i class="fas fa-sort ms-1 sort-icon text-muted opacity-50"></i>
                        </th>
                        <th class="sortable-th" data-sort-col="5" data-sort-type="number">
                            Date <i class="fas fa-sort ms-1 sort-icon text-muted opacity-50"></i>
                        </th>
                        <th class="sortable-th" data-sort-col="6" data-sort-type="number">
                            Status <i class="fas fa-sort ms-1 sort-icon text-muted opacity-50"></i>
                        </th>
                        <th style="width: 130px;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($paginatedBlogs)): ?>
                        <tr class="empty-row">
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fas fa-newspaper fa-2x mb-2 d-block text-secondary"></i>
                                No matching blog articles found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($paginatedBlogs as $b):
                            $isActive = (!isset($b['is_active']) || (int)$b['is_active'] === 1);
                            $catDisplay = $b['category_label'] ?? strtoupper($b['category'] ?? 'General');
                            $authorDisplay = $b['author'] ?? 'By Varion Advisors';
                            $dateDisplay = $b['date'] ?? 'October 28, 2024';
                            $dateTs = strtotime($dateDisplay) ?: 0;
                        ?>
                            <tr>
                                <td data-sort="<?= (int)$b['id']; ?>"><?= $b['id']; ?></td>
                                <td>
                                    <img src="../<?= htmlspecialchars($b['image'] ?? 'assets/img/blog/varion/cybercrime.jpg'); ?>" alt="" style="width: 55px; height: 40px; object-fit: cover; border-radius: 4px; border: 1px solid var(--border-color);">
                                </td>
                                <td data-sort="<?= htmlspecialchars(mb_strtolower($b['title'] ?? '')); ?>">
                                    <div class="fw-bold text-dark" style="max-width: 320px; white-space: normal;"><?= htmlspecialchars($b['title'] ?? ''); ?></div>
                                </td>
                                <td data-sort="<?= htmlspecialchars(mb_strtolower($catDisplay)); ?>">
                                    <span class="badge bg-light text-primary border"><?= htmlspecialchars($catDisplay); ?></span>
                                </td>
                                <td data-sort="<?= htmlspecialchars(mb_strtolower($authorDisplay)); ?>">
                                    <small class="text-muted"><?= htmlspecialchars($authorDisplay); ?></small>
                                </td>
                                <td data-sort="<?= (int)$dateTs; ?>">
                                    <small><?= htmlspecialchars($dateDisplay); ?></small>
                                </td>
                                <td data-sort="<?= $isActive ? 1 : 0; ?>">
                                    <?= render_admin_status_toggle('blog', $b['id'], $isActive, has_permission('blog', 'edit')); ?>
                                </td>
                                <td class="text-end">
                                    <div class="action-btns">
                                        <?= render_admin_view_btn([
                                            'title'    => $b['title'] ?? '',
                                            'subtitle' => $catDisplay . ' • ' . $authorDisplay . ' • ' . $dateDisplay,
                                            'badge'    => $isActive ? 'Active' : 'Inactive',
                                            'badgeCls' => $isActive ? 'bg-success' : 'bg-secondary',
                                            'image'    => '../' . (!empty($b['image']) ? $b['image'] : 'assets/img/blog/varion/cybercrime.jpg'),
                                            'fields'   => [
                                                ['label' => 'Slug', 'value' => $b['slug'] ?? ''],
                                                ['label' => 'Category', 'value' => $catDisplay]
                                            ],
                                            'sections' => [
                                                ['title' => 'Excerpt', 'text' => $b['excerpt'] ?? ''],
                                                ['title' => 'Content Preview', 'text' => mb_strimwidth(trim(strip_tags((string)($b['content'] ?? ''))), 0, 500, '...')],
                                                ['title' => 'Tags', 'tags' => $b['tags'] ?? []]
                                            ],
                                            'editUrl'   => has_permission('blog', 'edit') ? 'blog?action=edit&id=' . urlencode((string)$b['id']) : '',
                                            'publicUrl' => '../blog-details?slug=' . urlencode((string)($b['slug'] ?? ''))
                                        ]); ?>
                                        <a href="../blog-details?slug=<?= urlencode($b['slug']); ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Open Article on Site">
                                            <i class="fas fa-external-link-alt"></i>
                                        </a>
                                        <?php if (has_permission('blog', 'edit')): ?>
                                        <a href="blog?action=edit&id=<?= $b['id']; ?>" class="btn btn-sm btn-outline-admin" title="Edit">
                                            <i class="fas fa-edit"></i>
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

        <?php if ($totalBlogsCount > 0): ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 px-4 py-3 border-top bg-light" id="blogPaginationFooter">
            <div class="d-flex flex-wrap align-items-center gap-3 fs-13px text-muted">
                <span>
                    Showing <strong class="text-dark"><?= $showingFrom; ?>&ndash;<?= $showingTo; ?></strong> of <strong class="text-dark"><?= $totalBlogsCount; ?></strong> article<?= $totalBlogsCount === 1 ? '' : 's'; ?>
                </span>
                <div class="d-inline-flex align-items-center gap-2">
                    <span>Per page:</span>
                    <select class="form-select form-select-sm" style="width: auto;" onchange="window.location.href = this.value;">
                        <?php foreach ($allowedPerPage as $ppOpt): ?>
                            <option value="<?= htmlspecialchars($buildBlogPageUrl(1, $ppOpt)); ?>" <?= $perPage === $ppOpt ? 'selected' : ''; ?>>
                                <?= $ppOpt; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <?php if ($totalPages > 1): ?>
            <nav aria-label="Blog pagination">
                <ul class="pagination pagination-sm mb-0 gap-1" id="blogPagination">
                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link rounded" href="<?= $currentPage > 1 ? htmlspecialchars($buildBlogPageUrl($currentPage - 1)) : '#'; ?>" aria-label="Previous">
                            <i class="fas fa-chevron-left fs-11px"></i>
                        </a>
                    </li>
                    <?php
                    $windowStart = max(1, $currentPage - 2);
                    $windowEnd = min($totalPages, $currentPage + 2);
                    if ($windowStart > 1): ?>
                        <li class="page-item">
                            <a class="page-link rounded" href="<?= htmlspecialchars($buildBlogPageUrl(1)); ?>">1</a>
                        </li>
                        <?php if ($windowStart > 2): ?>
                            <li class="page-item disabled"><span class="page-link border-0 bg-transparent">&hellip;</span></li>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php for ($pNum = $windowStart; $pNum <= $windowEnd; $pNum++): ?>
                        <li class="page-item <?= $pNum === $currentPage ? 'active' : ''; ?>">
                            <a class="page-link rounded" href="<?= htmlspecialchars($buildBlogPageUrl($pNum)); ?>"><?= $pNum; ?></a>
                        </li>
                    <?php endfor; ?>
                    <?php if ($windowEnd < $totalPages): ?>
                        <?php if ($windowEnd < $totalPages - 1): ?>
                            <li class="page-item disabled"><span class="page-link border-0 bg-transparent">&hellip;</span></li>
                        <?php endif; ?>
                        <li class="page-item">
                            <a class="page-link rounded" href="<?= htmlspecialchars($buildBlogPageUrl($totalPages)); ?>"><?= $totalPages; ?></a>
                        </li>
                    <?php endif; ?>
                    <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link rounded" href="<?= $currentPage < $totalPages ? htmlspecialchars($buildBlogPageUrl($currentPage + 1)) : '#'; ?>" aria-label="Next">
                            <i class="fas fa-chevron-right fs-11px"></i>
                        </a>
                    </li>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
