<?php
$currentPage = 'blog-details';

require_once __DIR__ . '/includes/db.php';
$blogs = filter_active_items(get_data('blogs'));

$slug = $_GET['slug'] ?? ($_GET['id'] ?? '');
$currentBlog = null;

if (!empty($slug)) {
    $currentBlog = get_item('blogs', $slug);
    if ($currentBlog && isset($currentBlog['is_active']) && (int)$currentBlog['is_active'] === 0) {
        $currentBlog = null;
    }
}

// Fallback to first article if not found or specified
if (!$currentBlog && !empty($blogs)) {
    $currentBlog = $blogs[0];
}

$blogTagsStr = !empty($currentBlog['tags']) && is_array($currentBlog['tags']) ? implode(', ', $currentBlog['tags']) : '';
$seoMeta = get_page_seo('blog-details', [
    '{title}' => $currentBlog['title'] ?? 'Insight Article',
    '{excerpt}' => !empty($currentBlog['excerpt']) ? $currentBlog['excerpt'] : 'In-depth analysis and technical perspective from Varion Advisors Analytics.',
    '{category}' => $currentBlog['category_label'] ?? ($currentBlog['category'] ?? ''),
    '{tags}' => $blogTagsStr,
    '{author}' => $currentBlog['author'] ?? 'Varion Advisors'
]);
$pageTitle = $seoMeta['meta_title'];
$pageDesc = $seoMeta['meta_desc'];
$pageKeywords = $seoMeta['meta_keywords'];

// Calculate Prev & Next Posts
$currentIdx = 0;
foreach ($blogs as $idx => $b) {
    if ($b['id'] == ($currentBlog['id'] ?? 0) || $b['slug'] === ($currentBlog['slug'] ?? '')) {
        $currentIdx = $idx;
        break;
    }
}
$prevBlog = ($currentIdx > 0) ? $blogs[$currentIdx - 1] : null;
$nextBlog = ($currentIdx < count($blogs) - 1) ? $blogs[$currentIdx + 1] : null;

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- ====== start inner-header ====== -->
    <section class="page-banner">
        <div class="container">
            <div class="content col-lg-9 mx-auto">
                <div class="section-head style-16 text-center">
                    <h6 class="sub-title mx-auto"><?= htmlspecialchars($currentBlog['category'] ?? 'Insights'); ?></h6>
                    <h2><?= htmlspecialchars($currentBlog['title'] ?? 'Insights & Analysis'); ?></h2>
                    <div class="icon">
                        <img src="assets/img/ab_shap.svg" alt="">
                    </div>
                </div>
            </div>
        </div>
        <img src="assets/img/ch_circs.png" alt="" class="bg">
    </section>
    <!-- ====== end inner-header ====== -->

    <!--Contents-->
    <main class="blog-details-page">

        <!-- ====== start article section ====== -->
        <section class="blog-details-section">
            <div class="container">
                <div class="row g-5">

                    <!-- Left: Main Article Content (8 Cols) -->
                    <div class="col-lg-8">
                        <article class="article-main-card">

                            <!-- Meta Info Bar -->
                            <div class="article-meta-row">
                                <span><i class="fal fa-calendar-alt me-1 text-primary"></i> <?= htmlspecialchars($currentBlog['date'] ?? date('F d, Y')); ?></span>
                                <span><i class="fal fa-tag me-1 text-primary"></i> <?= htmlspecialchars($currentBlog['category'] ?? 'General'); ?></span>
                                <span><i class="fal fa-user-edit me-1 text-primary"></i> <?= htmlspecialchars($currentBlog['author'] ?? 'Varion Intelligence Division'); ?></span>
                            </div>

                            <!-- Title -->
                            <h1 class="article-h1-title">
                                <?= htmlspecialchars($currentBlog['title'] ?? ''); ?>
                            </h1>

                            <?php if (!empty($currentBlog['excerpt'])): ?>
                                <p class="text-muted fs-15px mb-4">
                                    <em><?= htmlspecialchars($currentBlog['excerpt']); ?></em>
                                </p>
                            <?php endif; ?>

                            <!-- Featured Hero Image -->
                            <?php if (!empty($currentBlog['image'])): ?>
                                <div class="article-hero-img-wrap">
                                    <img src="<?= htmlspecialchars($currentBlog['image']); ?>" alt="<?= htmlspecialchars($currentBlog['title'] ?? ''); ?>" style="width: 100%; border-radius: 8px;">
                                </div>
                            <?php endif; ?>

                            <!-- Body Text Content -->
                            <div class="article-body-text mt-4">
                                <?php if (strip_tags($currentBlog['content'] ?? '') !== ($currentBlog['content'] ?? '')): ?>
                                    <!-- Render rich HTML content -->
                                    <?= $currentBlog['content']; ?>
                                <?php else: ?>
                                    <!-- Render plain text formatted as paragraphs -->
                                    <?php 
                                    $paragraphs = explode("\n\n", $currentBlog['content'] ?? '');
                                    foreach ($paragraphs as $p):
                                        $trimmed = trim($p);
                                        if (!empty($trimmed)):
                                    ?>
                                        <p><?= nl2br(htmlspecialchars($trimmed)); ?></p>
                                    <?php 
                                        endif;
                                    endforeach; 
                                    ?>
                                <?php endif; ?>
                            </div>

                            <!-- Tags -->
                            <?php if (!empty($currentBlog['tags'])): ?>
                                <div class="article-tags mt-4 pt-3 border-top d-flex align-items-center gap-2 flex-wrap">
                                    <span class="fw-bold me-2"><i class="fas fa-tags color-orange4 me-1"></i> Tags:</span>
                                    <?php foreach ($currentBlog['tags'] as $tag): ?>
                                        <span class="badge bg-light text-dark border px-3 py-2"><?= htmlspecialchars($tag); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Prev / Next Post Links -->
                            <div class="row g-3 mt-4 pt-3 border-top">
                                <div class="col-sm-6">
                                    <?php if ($prevBlog): ?>
                                        <a href="blog-details?slug=<?= urlencode($prevBlog['slug']); ?>" class="d-block p-3 rounded-3 border bg-light text-decoration-none h-100">
                                            <small class="text-muted d-block mb-1">&larr; Previous Article</small>
                                            <span class="fw-bold text-dark fs-14px"><?= htmlspecialchars(mb_strimwidth($prevBlog['title'], 0, 50, '...')); ?></span>
                                        </a>
                                    <?php else: ?>
                                        <a href="blog" class="d-block p-3 rounded-3 border bg-light text-decoration-none h-100">
                                            <small class="text-muted d-block mb-1">&larr; All Articles</small>
                                            <span class="fw-bold text-dark fs-14px">Browse Full Blog Archive</span>
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <div class="col-sm-6 text-sm-end">
                                    <?php if ($nextBlog): ?>
                                        <a href="blog-details?slug=<?= urlencode($nextBlog['slug']); ?>" class="d-block p-3 rounded-3 border bg-light text-decoration-none h-100">
                                            <small class="text-muted d-block mb-1">Next Article &rarr;</small>
                                            <span class="fw-bold text-dark fs-14px"><?= htmlspecialchars(mb_strimwidth($nextBlog['title'], 0, 50, '...')); ?></span>
                                        </a>
                                    <?php else: ?>
                                        <a href="blog" class="d-block p-3 rounded-3 border bg-light text-decoration-none h-100">
                                            <small class="text-muted d-block mb-1">Back to Blog &rarr;</small>
                                            <span class="fw-bold text-dark fs-14px">Explore More Insights</span>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>

                        </article>
                    </div>

                    <!-- Right: Sidebar (4 Cols) -->
                    <div class="col-lg-4">
                        <?php require_once __DIR__ . '/includes/sidebar.php'; ?>
                    </div>

                </div>
            </div>
        </section>
        <!-- ====== end article section ====== -->

    </main>
    <!--End-Contents-->

<?php
require_once __DIR__ . '/includes/footer.php';
?>
