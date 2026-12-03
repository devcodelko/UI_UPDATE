<?php
/**
 * Varion Consulting / Varion Advisors
 * Sidebar Component (Articles & Research Categories Widget)
 */
if (!isset($allBlogs)) {
    require_once __DIR__ . '/db.php';
    $allBlogs = filter_active_items(get_data('blogs'));
}
$recentList = array_slice($allBlogs, 0, 5);

// Collect categories and counts
$categoryCounts = [];
foreach ($allBlogs as $b) {
    $cat = $b['category'] ?? 'General';
    $categoryCounts[$cat] = ($categoryCounts[$cat] ?? 0) + 1;
}
?>
<aside class="sidebar-wrapper">
    <!-- Trending Articles Widget -->
    <div class="sidebar-sticky-widget">
        <h5 class="sidebar-title">Trending Articles</h5>
        <div class="sidebar-recent-posts">
            <?php foreach ($recentList as $rb): ?>
                <div class="sidebar-post-item">
                    <div class="sidebar-post-thumb">
                        <img src="<?= htmlspecialchars($rb['image'] ?? 'assets/img/blog/varion/cybercrime.jpg'); ?>" alt="<?= htmlspecialchars($rb['title'] ?? ''); ?>" style="width: 65px; height: 50px; object-fit: cover; border-radius: 4px;">
                    </div>
                    <div class="sidebar-post-info">
                        <small class="text-muted fs-11px text-uppercase"><?= htmlspecialchars($rb['category'] ?? 'Insights'); ?></small>
                        <h6><a href="blog-details?slug=<?= urlencode($rb['slug']); ?>"><?= htmlspecialchars($rb['title'] ?? ''); ?></a></h6>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Topic Categories Widget -->
    <div class="sidebar-sticky-widget">
        <h5 class="sidebar-title">Research Categories</h5>
        <div class="sidebar-categories">
            <?php foreach ($categoryCounts as $catName => $count): ?>
                <a href="blog?category=<?= urlencode($catName); ?>" class="sidebar-category-link">
                    <span><?= htmlspecialchars($catName); ?></span>
                    <span class="badge bg-light text-dark border"><?= $count; ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</aside>
