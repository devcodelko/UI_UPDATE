<?php
require_once __DIR__ . '/includes/auth.php';

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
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
        $subtitle = trim($_POST['header_subtitle'] ?? 'Varion Blogs & Insights');
        $title = trim($_POST['header_title'] ?? 'Explore Technology, AI & Business Insights');

        save_page_header('blog', [
            'subtitle' => $subtitle,
            'title' => $title
        ]);

        set_flash('success', 'Blog page banner header successfully updated!');
        header('Location: blog');
        exit;
    }

    $blogId = !empty($_POST['id']) ? (int)$_POST['id'] : null;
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
        'tags' => $tags
    ];

    save_item('blogs', $blogData);
    set_flash('success', 'Blog article successfully published/updated!');
    header('Location: blog');
    exit;
}

// Handle Delete
if ($action === 'delete' && $id) {
    verify_csrf();
    delete_item('blogs', $id);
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

if (!empty($search) || !empty($filterCategory)) {
    $blogs = array_filter($blogs, function($b) use ($search, $filterCategory) {
        $matchQ = empty($search) || stripos($b['title'] ?? '', $search) !== false;
        $matchC = empty($filterCategory) || strcasecmp($b['category'] ?? '', $filterCategory) === 0;
        return $matchQ && $matchC;
    });
}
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

    <!-- Listing View -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Blogs &amp; Insights Management</h2>
            <p class="text-muted mb-0">Manage all 28 articles across categories (Technology, Trending, AI, Development, AI Tools, Comparison).</p>
        </div>
        <a href="blog?action=create" class="btn btn-admin-primary">
            <i class="fas fa-pen-nib me-1"></i> Write New Article
        </a>
    </div>

    <!-- Search & Filter Bar -->
    <div class="admin-card mb-4 p-3">
        <form method="GET" action="blog" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Search by article title..." value="<?= htmlspecialchars($search); ?>">
                </div>
            </div>
            <div class="col-md-4">
                <select name="cat" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($standardCategories as $catKey => $catName): ?>
                        <option value="<?= $catKey; ?>" <?= ($filterCategory === $catKey) ? 'selected' : ''; ?>><?= $catName; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-admin-primary w-100"><i class="fas fa-filter me-1"></i> Filter</button>
                <?php if (!empty($search) || !empty($filterCategory)): ?>
                    <a href="blog" class="btn btn-outline-secondary"><i class="fas fa-times"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="admin-card">
        <div class="admin-table-responsive">
            <table class="table admin-table align-middle">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th style="width: 70px;">Image</th>
                        <th>Article Title</th>
                        <th>Category</th>
                        <th>Author</th>
                        <th>Date</th>
                        <th style="width: 140px;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($blogs)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fas fa-newspaper fa-2x mb-2 d-block text-secondary"></i>
                                No matching blog articles found.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($blogs as $b): ?>
                            <tr>
                                <td><?= $b['id']; ?></td>
                                <td>
                                    <img src="../<?= htmlspecialchars($b['image'] ?? 'assets/img/blog/varion/cybercrime.jpg'); ?>" alt="" style="width: 55px; height: 40px; object-fit: cover; border-radius: 4px; border: 1px solid var(--border-color);">
                                </td>
                                <td>
                                    <div class="fw-bold text-dark" style="max-width: 320px; white-space: normal;"><?= htmlspecialchars($b['title'] ?? ''); ?></div>
                                    <small class="text-muted">Slug: <?= htmlspecialchars($b['slug'] ?? ''); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-primary border"><?= htmlspecialchars($b['category_label'] ?? strtoupper($b['category'] ?? 'General')); ?></span>
                                </td>
                                <td>
                                    <small class="text-muted"><?= htmlspecialchars($b['author'] ?? 'By Varion Advisors'); ?></small>
                                </td>
                                <td>
                                    <small><?= htmlspecialchars($b['date'] ?? 'October 28, 2024'); ?></small>
                                </td>
                                <td class="text-end">
                                    <div class="action-btns">
                                        <a href="../blog-details?slug=<?= urlencode($b['slug']); ?>" target="_blank" class="btn btn-sm btn-outline-info" title="View Article on Site">
                                            <i class="fas fa-external-link-alt"></i>
                                        </a>
                                        <a href="blog?action=edit&id=<?= $b['id']; ?>" class="btn btn-sm btn-outline-admin" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="blog?action=delete&id=<?= $b['id']; ?>&csrf=<?= csrf_token(); ?>" class="btn btn-sm btn-outline-danger" title="Delete">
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
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
