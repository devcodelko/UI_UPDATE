<?php
$currentPage = 'blog';

require_once __DIR__ . '/includes/db.php';
$blogs = get_data('blogs');
$pageHeader = get_page_header('blog');

$pageTitle = 'Blogs & Insights | Varion Advisors - Tech, AI & Business Trends';
$pageDesc = 'Stay informed with cutting-edge insights, expert analyses, and industry trends covering Artificial Intelligence, cybersecurity, fintech, and digital transformation.';
$pageKeywords = 'Varion Advisors Blog, Technology Insights, AI Trends, Cybercrime Analysis, Cloud Computing Articles, Data Analytics Whitepapers, Digital Transformation News';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

// Calculate Category Counts dynamically
$categoryCounts = [
    'all' => count($blogs),
    'technology' => 0,
    'trending' => 0,
    'artificial-intelligence' => 0,
    'development' => 0,
    'ai-tools' => 0,
    'comparison' => 0
];

foreach ($blogs as $b) {
    $cat = strtolower(trim($b['category'] ?? ''));
    if (isset($categoryCounts[$cat])) {
        $categoryCounts[$cat]++;
    } else {
        $categoryCounts[$cat] = 1;
    }
}

// Featured Slider Posts (First 3 or flagged)
$sliderPosts = array_slice($blogs, 0, 3);

// Popular Posts (Next 3)
$popularPosts = array_slice($blogs, 3, 3);
if (count($popularPosts) < 3) {
    $popularPosts = array_slice($blogs, 0, 3);
}

// Recent posts for sidebar (3 items)
$recentPosts = array_slice($blogs, 0, 3);
?>

    <section class="page-banner">
        <div class="container">
            <div class="content col-lg-7 mx-auto">
                <div class="section-head style-16 text-center">
                    <h6 class="sub-title mx-auto"> <?= htmlspecialchars($pageHeader['subtitle'] ?? 'Varion Blogs & Insights'); ?> </h6>
                    <h2> <?= htmlspecialchars($pageHeader['title'] ?? 'Explore Technology, AI & Business Insights'); ?> </h2>
                    <?php if (!empty($pageHeader['desc'])): ?>
                        <p class="mt-3 text-muted max-w-700 mx-auto"><?= htmlspecialchars($pageHeader['desc']); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <img src="assets/img/ch_circs.png" alt="" class="bg">
    </section>

    <!--Contents-->
    <main class="blog-page style-5 color-4">

        <!-- ====== start blog-slider ====== -->
        <div class="blog-slider pt-50 pb-50 style-1">
            <div class="container">
                <div class="blog-details-slider">
                    <div class="swiper-container">
                        <div class="swiper-wrapper">
                            <?php foreach ($sliderPosts as $sp): ?>
                                <div class="swiper-slide">
                                    <div class="content-card">
                                        <div class="img overlay varion-img-effect">
                                            <img src="<?= htmlspecialchars($sp['image'] ?? 'assets/img/blog/varion/cybercrime.jpg'); ?>"
                                                alt="<?= htmlspecialchars($sp['title'] ?? ''); ?>">
                                        </div>
                                        <div class="info">
                                            <div class="row">
                                                <div class="col-lg-7">
                                                    <div class="cont">
                                                        <small class="date small mb-20">
                                                            <a href="blog-details?slug=<?= urlencode($sp['slug']); ?>"
                                                                class="text-uppercase border-end brd-gray pe-3 me-3 text-white fw-bold">
                                                                <?= htmlspecialchars(strtoupper($sp['category'] ?? 'Trending')); ?> </a>
                                                            <i class="far fa-clock me-1 text-white-50"></i> <span
                                                                class="text-white-50">Featured Article</span>
                                                        </small>
                                                        <h2 class="title">
                                                            <a href="blog-details?slug=<?= urlencode($sp['slug']); ?>" class="text-white">
                                                                <?= htmlspecialchars($sp['title'] ?? ''); ?>
                                                            </a>
                                                        </h2>
                                                        <p class="fs-13px mt-10 text-light text-white-50">
                                                            <?= htmlspecialchars(mb_strimwidth($sp['excerpt'] ?? '', 0, 160, '...')); ?>
                                                        </p>
                                                        <div class="mt-20">
                                                            <a href="blog-details?slug=<?= urlencode($sp['slug']); ?>"
                                                                class="btn btn-sm bg-orange4 text-white rounded-pill px-4 py-2">Read
                                                                Full Article <i class="fas fa-arrow-right ms-2"></i></a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- ====== pagination ====== -->
                    <div class="swiper-pagination"></div>
                    <!-- ====== arrows ====== -->
                    <div class="swiper-button-next"></div>
                    <div class="swiper-button-prev"></div>
                </div>
            </div>
        </div>
        <!-- ====== end blog-slider ====== -->

        <!-- ====== start Popular Posts ====== -->
        <section class="popular-posts pt-50 pb-100 border-bottom brd-gray">
            <div class="container">
                <h5 class="post-sc-title text-center text-uppercase mb-70">Popular Posts</h5>
                <div class="row gx-5">
                    <?php foreach ($popularPosts as $pIdx => $pp): ?>
                        <div class="col-lg-4 <?= $pIdx < 2 ? 'border-end brd-gray' : ''; ?>">
                            <div class="card border-0 bg-transparent rounded-0 mb-30 mb-lg-0 d-block">
                                <div class="img radius-7 overflow-hidden img-cover" style="height: 220px;">
                                    <img src="<?= htmlspecialchars($pp['image'] ?? 'assets/img/blog/varion/google-spam-update.png'); ?>" class="card-img-top"
                                        alt="<?= htmlspecialchars($pp['title'] ?? ''); ?>"
                                        style="height: 100%; object-fit: cover;">
                                </div>
                                <div class="card-body px-0">
                                    <small class="d-block date mt-10 fs-10px fw-bold">
                                        <a href="javascript:void(0)" onclick="applyBlogFilter('<?= htmlspecialchars($pp['category'] ?? 'trending'); ?>')"
                                            class="text-uppercase border-end brd-gray pe-3 me-3 color-orange4"><?= htmlspecialchars(strtoupper($pp['category'] ?? 'Trending')); ?></a>
                                        <i class="bi bi-clock me-1"></i>
                                        <span class="op-8">Varion Insights</span>
                                    </small>
                                    <h5 class="fw-bold mt-10 title"
                                        style="min-height: 52px; font-size: 17px; line-height: 1.4;">
                                        <a href="blog-details?slug=<?= urlencode($pp['slug']); ?>">
                                            <?= htmlspecialchars($pp['title'] ?? ''); ?>
                                        </a>
                                    </h5>
                                    <p class="small mt-2 op-8 fs-12px color-666" style="min-height: 48px;">
                                        <?= htmlspecialchars(mb_strimwidth($pp['excerpt'] ?? '', 0, 115, '...')); ?>
                                    </p>
                                    <div class="d-flex small mt-20 align-items-center justify-content-between op-9">
                                        <div class="l_side d-flex align-items-center">
                                            <span
                                                class="icon-20 rounded-circle d-inline-flex justify-content-center align-items-center text-uppercase bg-main p-1 me-2 text-white"
                                                style="width: 24px; height: 24px; font-size: 11px;">
                                                V
                                            </span>
                                            <span class="mt-1 fs-12px">
                                                <?= htmlspecialchars($pp['author'] ?? 'By Varion Advisors'); ?>
                                            </span>
                                        </div>
                                        <div class="r-side mt-1">
                                            <a href="blog-details?slug=<?= urlencode($pp['slug']); ?>" class="color-orange4 fw-bold fs-12px">Read More <i
                                                    class="fas fa-chevron-right ms-1"></i></a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <!-- ====== end Popular Posts ====== -->

        <!-- ====== start all-news ====== -->
        <section class="all-news section-padding blog bg-transparent style-3">
            <div class="container">
                <div class="row gx-4 gx-lg-5">
                    <!-- Left Sidebar (4 Cols) -->
                    <div class="col-lg-4">
                        <div class="side-blog style-5 pe-lg-5 mt-5 mt-lg-0">
                            <!-- Search Widget -->
                            <div class="search-form mb-50">
                                <h6 class="title mb-20 text-uppercase fw-normal">
                                    search
                                </h6>
                                <div class="form-group position-relative">
                                    <input type="text" id="blog-search-input" class="form-control rounded-pill" placeholder="Search by title or topic..." onkeyup="searchBlogs(this.value)">
                                    <button type="button" class="search-btn border-0 bg-transparent"> <i class="fas fa-search"></i> </button>
                                </div>
                            </div>

                            <!-- Recent Posts Widget -->
                            <div class="side-recent-post mb-50">
                                <h6 class="title mb-20 text-uppercase fw-normal">
                                    recent post
                                </h6>
                                <?php foreach ($recentPosts as $rp): ?>
                                    <a href="blog-details?slug=<?= urlencode($rp['slug']); ?>"
                                        class="post-card pb-3 mb-3 border-bottom brd-gray d-flex align-items-center text-decoration-none">
                                        <div class="img me-3 flex-shrink-0"
                                            style="width: 75px; height: 60px; border-radius: 6px; overflow: hidden;">
                                            <img src="<?= htmlspecialchars($rp['image'] ?? 'assets/img/blog/varion/data-silos.jpg'); ?>"
                                                alt="<?= htmlspecialchars($rp['title'] ?? ''); ?>"
                                                style="width: 100%; height: 100%; object-fit: cover;">
                                        </div>
                                        <div class="inf">
                                            <h6 class="fs-13px fw-bold mb-1 text-dark" style="line-height: 1.3;">
                                                <?= htmlspecialchars(mb_strimwidth($rp['title'] ?? '', 0, 42, '...')); ?>
                                            </h6>
                                            <p class="fs-11px color-666 mb-0">
                                                <?= htmlspecialchars(mb_strimwidth($rp['excerpt'] ?? '', 0, 45, '...')); ?>
                                            </p>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>

                            <!-- Categories Widget -->
                            <div class="side-categories mb-50">
                                <h6 class="title mb-20 text-uppercase fw-normal">
                                    categories
                                </h6>
                                <a href="javascript:void(0)" class="cat-item" data-filter="technology" onclick="applyBlogFilter('technology')">
                                    <span> TECHNOLOGY </span>
                                    <span> <?= $categoryCounts['technology'] ?? 0; ?> </span>
                                </a>
                                <a href="javascript:void(0)" class="cat-item" data-filter="trending" onclick="applyBlogFilter('trending')">
                                    <span> TRENDING </span>
                                    <span> <?= $categoryCounts['trending'] ?? 0; ?> </span>
                                </a>
                                <a href="javascript:void(0)" class="cat-item" data-filter="artificial-intelligence" onclick="applyBlogFilter('artificial-intelligence')">
                                    <span> ARTIFICIAL INTELLIGENCE </span>
                                    <span> <?= $categoryCounts['artificial-intelligence'] ?? 0; ?> </span>
                                </a>
                                <a href="javascript:void(0)" class="cat-item" data-filter="development" onclick="applyBlogFilter('development')">
                                    <span> DEVELOPMENT </span>
                                    <span> <?= $categoryCounts['development'] ?? 0; ?> </span>
                                </a>
                                <a href="javascript:void(0)" class="cat-item" data-filter="ai-tools" onclick="applyBlogFilter('ai-tools')">
                                    <span> AI TOOLS </span>
                                    <span> <?= $categoryCounts['ai-tools'] ?? 0; ?> </span>
                                </a>
                                <a href="javascript:void(0)" class="cat-item border-0" data-filter="comparison" onclick="applyBlogFilter('comparison')">
                                    <span> COMPARISON </span>
                                    <span> <?= $categoryCounts['comparison'] ?? 0; ?> </span>
                                </a>
                            </div>

                            <!-- Newsletter Widget -->
                            <div class="side-newsletter mb-50">
                                <h6 class="title mb-10 text-uppercase fw-normal">
                                    newsletter
                                </h6>
                                <div class="text">
                                    Register now to get latest updates on promotions &amp; insights.
                                </div>
                                <form action="contact" class="form-subscribe" id="newsletter-form" method="post" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">
                                    <input type="hidden" name="name" value="Newsletter Subscriber">
                                    <input type="hidden" name="subject" value="Newsletter Subscription">
                                    <input type="hidden" name="message" value="Please subscribe me to your latest insights and newsletter updates.">
                                    <div class="email-input d-flex align-items-center py-3 px-3 bg-white mt-3 radius-5" id="newsletter-input-box" style="border: 1px solid #e2e8f0; transition: border-color 0.2s;">
                                        <span class="icon me-2 flex-shrink-0 text-muted">
                                            <i class="far fa-envelope"></i>
                                        </span>
                                        <input type="email" name="email" id="newsletter-email" placeholder="Email Address" class="border-0 bg-transparent fs-13px w-100" maxlength="100" pattern="[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}" required style="outline: none;">
                                    </div>
                                    <div id="newsletter-error" style="display:none; color: #dc2626; font-size: 12px; margin-top: 5px; font-weight: 500;">
                                        <i class="fas fa-info-circle me-1"></i> Please enter a valid email address.
                                    </div>
                                    <button type="submit" class="btn bg-orange4 sm-butn text-white w-100 mt-3 radius-5 py-3">
                                        <span>Subscribe</span>
                                    </button>
                                </form>
                            </div>

                            <!-- Social Widget -->
                            <div class="side-share mb-50">
                                <h6 class="title mb-20 text-uppercase fw-normal">
                                    social
                                </h6>
                                <a href="#" class="social-icon"><i class="fab fa-twitter"></i></a>
                                <a href="#" class="social-icon"><i class="fab fa-facebook-f"></i></a>
                                <a href="#" class="social-icon"><i class="fab fa-pinterest"></i></a>
                                <a href="#" class="social-icon"><i class="fab fa-goodreads-g"></i></a>
                                <a href="#" class="social-icon"><i class="fab fa-linkedin-in"></i></a>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column (8 Cols) -->
                    <div class="col-lg-8">

                        <!-- ====== start category filter bar ====== -->
                        <div class="category-filter-nav d-flex flex-wrap align-items-center gap-2 mb-30 p-2 radius-7 bg-white border brd-gray shadow-sm">
                            <button type="button" class="btn-filter active" data-filter="all">ALL CATEGORIES (<?= count($blogs); ?>)</button>
                            <button type="button" class="btn-filter" data-filter="technology">TECHNOLOGY (<?= $categoryCounts['technology'] ?? 0; ?>)</button>
                            <button type="button" class="btn-filter" data-filter="trending">TRENDING (<?= $categoryCounts['trending'] ?? 0; ?>)</button>
                            <button type="button" class="btn-filter" data-filter="artificial-intelligence">ARTIFICIAL INTELLIGENCE (<?= $categoryCounts['artificial-intelligence'] ?? 0; ?>)</button>
                            <button type="button" class="btn-filter" data-filter="development">DEVELOPMENT (<?= $categoryCounts['development'] ?? 0; ?>)</button>
                            <button type="button" class="btn-filter" data-filter="ai-tools">AI TOOLS (<?= $categoryCounts['ai-tools'] ?? 0; ?>)</button>
                            <button type="button" class="btn-filter" data-filter="comparison">COMPARISON (<?= $categoryCounts['comparison'] ?? 0; ?>)</button>
                        </div>

                        <!-- filter status indicator -->
                        <div id="filter-status-bar" class="d-flex justify-content-between align-items-center mb-30 px-3 py-2 bg-light radius-7 fs-13px color-666">
                            <div><i class="fas fa-filter me-1 color-orange4"></i> Showing: <strong id="filter-current-label" class="color-orange4">All Categories</strong> (<span id="filter-count"><?= count($blogs); ?></span> articles)</div>
                            <button type="button" id="clear-filter-btn" class="btn btn-sm btn-link text-decoration-none p-0 fs-12px color-orange4" style="display: none;" onclick="resetBlogFilter()"><i class="fas fa-redo-alt me-1"></i> Show All</button>
                        </div>
                        <!-- ====== end category filter bar ====== -->

                        <!-- Articles List -->
                        <div id="blog-cards-container">
                            <?php foreach ($blogs as $b): 
                                $catClass = strtolower(trim($b['category'] ?? 'technology'));
                                $titleLower = strtolower(trim($b['title'] ?? ''));
                            ?>
                                <div class="blog-post-card card border-0 bg-transparent rounded-0 border-bottom brd-gray pb-30 mb-30" data-category="<?= htmlspecialchars($catClass); ?>" data-title="<?= htmlspecialchars($titleLower); ?>">
                                    <div class="row g-4 align-items-center">
                                        <div class="col-lg-5">
                                            <div class="img img-cover radius-7 overflow-hidden varion-img-effect" style="height: 210px;">
                                                <img src="<?= htmlspecialchars($b['image'] ?? 'assets/img/blog/varion/data-silos.jpg'); ?>" class="radius-7 w-100 h-100" style="object-fit: cover;" alt="<?= htmlspecialchars($b['title'] ?? ''); ?>">
                                            </div>
                                        </div>
                                        <div class="col-lg-7">
                                            <div class="card-body p-0">
                                                <small class="d-block date text mb-10">
                                                    <a href="javascript:void(0)" onclick="applyBlogFilter('<?= htmlspecialchars($catClass); ?>')" class="text-uppercase border-end brd-gray pe-3 me-3 color-orange4 fw-bold"> <?= htmlspecialchars($b['category_label'] ?? strtoupper($catClass)); ?> </a>
                                                    <i class="bi bi-clock me-1 text-muted"></i>
                                                    <span class="op-8 text-muted fs-12px"><?= htmlspecialchars($b['date'] ?? 'October 28, 2024'); ?></span>
                                                </small>
                                                <h5 class="fw-bold title" style="font-size: 19px; line-height: 1.4;">
                                                    <a href="blog-details?slug=<?= urlencode($b['slug']); ?>"><?= htmlspecialchars($b['title'] ?? ''); ?></a>
                                                </h5>
                                                <p class="small mt-2 op-8 fs-13px color-666 lh-5">
                                                    <?= htmlspecialchars(mb_strimwidth($b['excerpt'] ?? '', 0, 160, '...')); ?>
                                                </p>
                                                <div class="d-flex small mt-20 align-items-center justify-content-between op-9">
                                                    <div class="l_side d-flex align-items-center">
                                                        <span class="icon-20 rounded-circle d-inline-flex justify-content-center align-items-center text-uppercase bg-main p-1 me-2 text-white" style="width: 24px; height: 24px; font-size: 11px;">
                                                            V
                                                        </span>
                                                        <span class="mt-1 fs-12px">
                                                            <?= htmlspecialchars($b['author'] ?? 'By Varion Advisors'); ?>
                                                        </span>
                                                    </div>
                                                    <div class="r-side mt-1">
                                                        <a href="blog-details?slug=<?= urlencode($b['slug']); ?>" class="color-orange4 fw-bold fs-12px">Read More <i class="fas fa-chevron-right ms-1"></i></a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- No results message -->
                        <div id="no-filter-results" class="text-center py-5" style="display: none;">
                            <i class="fas fa-search fa-3x text-muted mb-3 d-block"></i>
                            <h5 class="fw-bold">No articles found</h5>
                            <p class="text-muted">No matching articles for your selected filter or search query.</p>
                            <button type="button" class="btn btn-sm btn-outline-admin mt-2" onclick="resetBlogFilter()">Show All Articles</button>
                        </div>

                        <!-- Pagination -->
                        <div class="pagination style-5 color-4 justify-content-center mt-50">
                            <a href="#" class="active">
                                <span>1</span>
                            </a>
                            <a href="#">
                                <span>2</span>
                            </a>
                            <a href="#">
                                <span>3</span>
                            </a>
                            <a href="#">
                                <span class="text">next <i class="fas fa-chevron-right"></i> </span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- ====== end all-news ====== -->

    </main>
    <!--End-Contents-->

<?php
$extraScripts = <<<'SCRIPT'
<!-- ====== Blog Category Filter Script ====== -->
<script>
    let currentBlogFilter = 'all';
    let currentSearchQuery = '';

    const categoryLabels = {
        'all': 'All Categories',
        'technology': 'Technology',
        'trending': 'Trending',
        'artificial-intelligence': 'Artificial Intelligence',
        'development': 'Development',
        'ai-tools': 'AI Tools',
        'comparison': 'Comparison'
    };

    function applyBlogFilter(category) {
        currentBlogFilter = category || 'all';
        
        // Update active states on sidebar category links
        document.querySelectorAll('.side-categories .cat-item').forEach(el => {
            if (el.getAttribute('data-filter') === currentBlogFilter) {
                el.classList.add('active');
            } else {
                el.classList.remove('active');
            }
        });

        // Update active states on top category buttons
        document.querySelectorAll('.category-filter-nav .btn-filter').forEach(btn => {
            if (btn.getAttribute('data-filter') === currentBlogFilter) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        });

        // Update status bar label
        const labelEl = document.getElementById('filter-current-label');
        if (labelEl) {
            labelEl.textContent = categoryLabels[currentBlogFilter] || currentBlogFilter.toUpperCase();
        }

        const resetBtn = document.getElementById('clear-filter-btn');
        if (resetBtn) {
            resetBtn.style.display = (currentBlogFilter === 'all' && !currentSearchQuery) ? 'none' : 'inline-block';
        }

        renderFilteredCards();
    }

    function searchBlogs(query) {
        currentSearchQuery = (query || '').toLowerCase().trim();
        const resetBtn = document.getElementById('clear-filter-btn');
        if (resetBtn) {
            resetBtn.style.display = (currentBlogFilter === 'all' && !currentSearchQuery) ? 'none' : 'inline-block';
        }
        renderFilteredCards();
    }

    function renderFilteredCards() {
        const cards = document.querySelectorAll('.blog-post-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const cardCat = card.getAttribute('data-category');
            const cardTitle = card.getAttribute('data-title') || '';
            
            const matchesCategory = (currentBlogFilter === 'all') || (cardCat === currentBlogFilter);
            const matchesSearch = !currentSearchQuery || cardTitle.includes(currentSearchQuery);

            if (matchesCategory && matchesSearch) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        const countEl = document.getElementById('filter-count');
        if (countEl) countEl.textContent = visibleCount;

        const noResultsEl = document.getElementById('no-filter-results');
        if (noResultsEl) {
            noResultsEl.style.display = (visibleCount === 0) ? 'block' : 'none';
        }
    }

    function resetBlogFilter() {
        const searchInput = document.getElementById('blog-search-input');
        if (searchInput) searchInput.value = '';
        currentSearchQuery = '';
        applyBlogFilter('all');
    }

    // Attach event listeners when DOM is loaded
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.category-filter-nav .btn-filter').forEach(btn => {
            btn.addEventListener('click', function() {
                const cat = this.getAttribute('data-filter');
                applyBlogFilter(cat);
            });
        });

        // Check if category or search was passed in URL query string
        const urlParams = new URLSearchParams(window.location.search);
        const catFromUrl = urlParams.get('category') || urlParams.get('cat');
        if (catFromUrl) {
            applyBlogFilter(catFromUrl.toLowerCase().trim());
        }
        const queryFromUrl = urlParams.get('q') || urlParams.get('search');
        if (queryFromUrl) {
            const searchInput = document.getElementById('blog-search-input');
            if (searchInput) searchInput.value = queryFromUrl;
            searchBlogs(queryFromUrl);
        }
        // Newsletter Validation
        const newsForm = document.getElementById('newsletter-form');
        const newsEmail = document.getElementById('newsletter-email');
        const newsBox = document.getElementById('newsletter-input-box');
        const newsError = document.getElementById('newsletter-error');
        const emailRegex = /^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}$/;

        if (newsForm && newsEmail) {
            newsForm.addEventListener('submit', function (e) {
                const val = newsEmail.value.trim();
                if (!emailRegex.test(val)) {
                    e.preventDefault();
                    newsBox.style.borderColor = '#dc2626';
                    newsBox.style.boxShadow = '0 0 0 3px rgba(220, 38, 38, 0.15)';
                    newsError.style.display = 'block';
                    newsEmail.focus();
                } else {
                    newsBox.style.borderColor = '#16a34a';
                    newsBox.style.boxShadow = 'none';
                    newsError.style.display = 'none';
                }
            });

            newsEmail.addEventListener('input', function () {
                const val = newsEmail.value.trim();
                if (emailRegex.test(val)) {
                    newsBox.style.borderColor = '#16a34a';
                    newsBox.style.boxShadow = 'none';
                    newsError.style.display = 'none';
                }
            });
        }
    });
</script>
SCRIPT;

require_once __DIR__ . '/includes/footer.php';
?>
