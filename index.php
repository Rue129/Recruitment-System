<?php
// index.php  (root)
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Job.php';
require_once __DIR__ . '/models/Company.php';

$pageTitle   = 'RecruitPro - Tìm kiếm việc làm & Tuyển dụng';
$categories  = dbQuery("SELECT cat.*, COUNT(j.id) as job_count FROM categories cat LEFT JOIN jobs j ON cat.id=j.category_id AND j.status='active' GROUP BY cat.id ORDER BY job_count DESC");
$featuredJobs = Job::getFeatured(6);
$latestJobs  = Job::getLatest(8);
$featuredCos = Company::getFeatured(8);

// Tổng thống kê
$totalJobs  = dbCount('jobs', "status='active'");
$totalCos   = dbCount('companies', "status='approved'");
$totalUsers = dbCount('users', "role='applicant'");

require __DIR__ . '/includes/header.php';
?>

<!-- ===== HERO SECTION ===== -->
<section class="hero-section">
    <div class="hero-bg-shapes">
        <div class="hero-shape s1"></div>
        <div class="hero-shape s2"></div>
        <div class="hero-shape s3"></div>
    </div>
    <div class="container">
        <div class="row align-items-center min-vh-hero">
            <div class="col-lg-7 animate-slideRight">
                <div class="hero-badge mb-3">
                    <i class="bi bi-star-fill text-warning me-2"></i>
                    Nền tảng tuyển dụng #1 Việt Nam
                </div>
                <h1 class="hero-title">
                    Khám phá <span class="text-gradient">cơ hội việc làm</span><br>
                    phù hợp với bạn
                </h1>
                <p class="hero-subtitle">
                    Hơn <?= number_format($totalJobs) ?>+ việc làm từ <?= number_format($totalCos) ?>+ doanh nghiệp hàng đầu.
                    Tìm việc làm mơ ước của bạn ngay hôm nay!
                </p>

                <!-- Search Box -->
                <div class="hero-search-box">
                    <form method="GET" action="<?= BASE_URL ?>/views/home/jobs.php" class="hero-search-form">
                        <div class="search-input-group">
                            <div class="search-field search-field-keyword">
                                <i class="bi bi-search search-icon"></i>
                                <input type="text" name="keyword" placeholder="Tên công việc, kỹ năng..." class="search-input">
                            </div>
                            <div class="search-field search-field-location">
                                <i class="bi bi-geo-alt search-icon"></i>
                                <input type="text" name="city" placeholder="Địa điểm..." class="search-input">
                            </div>
                            <button type="submit" class="btn-search-hero">
                                <i class="bi bi-search me-2"></i>Tìm kiếm
                            </button>
                        </div>
                    </form>
                    <div class="hero-search-tags mt-3">
                        <span class="text-light opacity-75 small me-2">Tìm kiếm phổ biến:</span>
                        <?php
                        $popularKeywords = ['PHP Developer', 'Marketing', 'Kế toán', 'Remote', 'React'];
                        foreach ($popularKeywords as $kw):
                        ?>
                        <a href="<?= BASE_URL ?>/views/home/jobs.php?keyword=<?= urlencode($kw) ?>"
                           class="search-tag-badge"><?= htmlspecialchars($kw) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 d-none d-lg-block animate-slideLeft">
                <div class="hero-illustration">
                    <div class="hero-card-float card-1 animate-float">
                        <i class="bi bi-briefcase-fill text-primary me-2"></i>
                        <div>
                            <div class="small fw-bold">Việc làm mới</div>
                            <div class="text-muted" style="font-size:0.7rem">+24 hôm nay</div>
                        </div>
                    </div>
                    <div class="hero-card-float card-2 animate-float-delay">
                        <i class="bi bi-person-check-fill text-success me-2"></i>
                        <div>
                            <div class="small fw-bold">Ứng viên</div>
                            <div class="text-muted" style="font-size:0.7rem"><?= number_format($totalUsers) ?> người</div>
                        </div>
                    </div>
                    <div class="hero-stats-circle">
                        <div class="text-center">
                            <div class="fs-2 fw-bold text-primary"><?= number_format($totalJobs) ?>+</div>
                            <div class="small text-muted">Việc làm</div>
                        </div>
                    </div>
                    <div class="hero-img-placeholder">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats bar -->
    <div class="hero-stats-bar">
        <div class="container">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="stat-item">
                        <i class="bi bi-briefcase-fill text-primary me-3 fs-4"></i>
                        <div>
                            <div class="stat-number"><?= number_format($totalJobs) ?>+</div>
                            <div class="stat-label">Việc làm đang tuyển</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-item">
                        <i class="bi bi-building-fill text-warning me-3 fs-4"></i>
                        <div>
                            <div class="stat-number"><?= number_format($totalCos) ?>+</div>
                            <div class="stat-label">Doanh nghiệp</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-item">
                        <i class="bi bi-people-fill text-success me-3 fs-4"></i>
                        <div>
                            <div class="stat-number"><?= number_format($totalUsers) ?>+</div>
                            <div class="stat-label">Ứng viên đã đăng ký</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== CATEGORIES ===== -->
<section class="section-padding bg-light">
    <div class="container">
        <div class="section-header text-center mb-5">
            <span class="section-badge">Ngành nghề</span>
            <h2 class="section-title">Khám phá theo <span class="text-primary">lĩnh vực</span></h2>
            <p class="section-subtitle">Tìm kiếm cơ hội việc làm theo ngành nghề phù hợp với bạn</p>
        </div>
        <div class="row g-3">
            <?php foreach ($categories as $cat): ?>
            <div class="col-lg-2 col-md-3 col-sm-4 col-6">
                <a href="<?= BASE_URL ?>/views/home/jobs.php?category_id=<?= $cat['id'] ?>"
                   class="category-card">
                    <div class="category-icon">
                        <i class="bi <?= htmlspecialchars($cat['icon']) ?>"></i>
                    </div>
                    <div class="category-name"><?= htmlspecialchars($cat['name']) ?></div>
                    <div class="category-count"><?= $cat['job_count'] ?> việc làm</div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== FEATURED JOBS ===== -->
<section class="section-padding">
    <div class="container">
        <div class="section-header d-flex align-items-end justify-content-between mb-5">
            <div>
                <span class="section-badge">Nổi bật</span>
                <h2 class="section-title mb-1">Việc làm <span class="text-primary">nổi bật</span></h2>
                <p class="section-subtitle mb-0">Những vị trí hấp dẫn từ các doanh nghiệp hàng đầu</p>
            </div>
            <a href="<?= BASE_URL ?>/views/home/jobs.php" class="btn btn-outline-primary btn-sm">
                Xem tất cả <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($featuredJobs as $job): ?>
            <div class="col-lg-4 col-md-6">
                <div class="job-card featured-job-card">
                    <?php if ($job['is_featured']): ?>
                    <div class="job-badge-featured"><i class="bi bi-star-fill me-1"></i>Nổi bật</div>
                    <?php endif; ?>
                    <div class="job-card-header">
                        <div class="company-logo-wrap">
                            <?php if (!empty($job['company_logo'])): ?>
                                <img src="<?= UPLOAD_URL . htmlspecialchars($job['company_logo']) ?>" alt="Logo" class="company-logo">
                            <?php else: ?>
                                <div class="company-logo-placeholder"><i class="bi bi-building"></i></div>
                            <?php endif; ?>
                        </div>
                        <div class="job-card-meta">
                            <div class="company-name"><?= htmlspecialchars($job['company_name']) ?></div>
                            <div class="job-location"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($job['city'] ?? 'Toàn quốc') ?></div>
                        </div>
                    </div>
                    <div class="job-card-body">
                        <h3 class="job-title">
                            <a href="<?= BASE_URL ?>/views/home/job_detail.php?id=<?= $job['id'] ?>">
                                <?= htmlspecialchars($job['title']) ?>
                            </a>
                        </h3>
                        <div class="job-tags mt-2">
                            <span class="job-tag tag-type"><?= ucfirst(str_replace('-',' ',$job['job_type'])) ?></span>
                            <?php if (!empty($job['category_name'])): ?>
                            <span class="job-tag tag-cat"><?= htmlspecialchars($job['category_name']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="job-card-footer">
                        <div class="job-salary">
                            <i class="bi bi-cash-coin me-1 text-success"></i>
                            <?php
                            if (!empty($job['salary_text'])) {
                                echo htmlspecialchars($job['salary_text']);
                            } elseif ($job['salary_min'] && $job['salary_max']) {
                                echo number_format($job['salary_min']/1000000, 0) . ' - ' . number_format($job['salary_max']/1000000, 0) . ' triệu';
                            } else {
                                echo 'Thỏa thuận';
                            }
                            ?>
                        </div>
                        <a href="<?= BASE_URL ?>/views/home/job_detail.php?id=<?= $job['id'] ?>"
                           class="btn btn-primary btn-sm">
                            Xem ngay
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== LATEST JOBS ===== -->
<section class="section-padding bg-light">
    <div class="container">
        <div class="section-header d-flex align-items-end justify-content-between mb-4">
            <div>
                <span class="section-badge">Mới nhất</span>
                <h2 class="section-title mb-0">Việc làm <span class="text-primary">mới nhất</span></h2>
            </div>
            <a href="<?= BASE_URL ?>/views/home/jobs.php" class="btn btn-outline-primary btn-sm">
                Tất cả việc làm <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-3">
            <?php foreach ($latestJobs as $job): ?>
            <div class="col-lg-6">
                <div class="job-list-item">
                    <div class="jl-logo">
                        <?php if (!empty($job['company_logo'])): ?>
                            <img src="<?= UPLOAD_URL . htmlspecialchars($job['company_logo']) ?>" alt="Logo">
                        <?php else: ?>
                            <div class="jl-logo-ph"><i class="bi bi-building"></i></div>
                        <?php endif; ?>
                    </div>
                    <div class="jl-info flex-grow-1">
                        <a href="<?= BASE_URL ?>/views/home/job_detail.php?id=<?= $job['id'] ?>"
                           class="jl-title"><?= htmlspecialchars($job['title']) ?></a>
                        <div class="jl-meta">
                            <span><i class="bi bi-building me-1"></i><?= htmlspecialchars($job['company_name']) ?></span>
                            <span><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($job['city'] ?? '') ?></span>
                        </div>
                    </div>
                    <div class="jl-right text-end">
                        <div class="jl-salary text-success small fw-semibold">
                            <?php
                            if ($job['salary_min'] && $job['salary_max']) {
                                echo number_format($job['salary_min']/1000000,0).'-'.number_format($job['salary_max']/1000000,0).'tr';
                            } else {
                                echo 'Thỏa thuận';
                            }
                            ?>
                        </div>
                        <div class="jl-date text-muted" style="font-size:0.72rem">
                            <?= date('d/m/Y', strtotime($job['created_at'])) ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== FEATURED COMPANIES ===== -->
<section class="section-padding">
    <div class="container">
        <div class="section-header text-center mb-5">
            <span class="section-badge">Đối tác</span>
            <h2 class="section-title">Doanh nghiệp <span class="text-primary">nổi bật</span></h2>
            <p class="section-subtitle">Cơ hội việc làm từ các tập đoàn và công ty hàng đầu</p>
        </div>
        <div class="row g-4">
            <?php foreach ($featuredCos as $co): ?>
            <div class="col-lg-3 col-md-4 col-sm-6">
                <a href="<?= BASE_URL ?>/views/home/company_detail.php?id=<?= $co['id'] ?>"
                   class="company-card">
                    <div class="company-card-logo">
                        <?php if (!empty($co['logo'])): ?>
                            <img src="<?= UPLOAD_URL . htmlspecialchars($co['logo']) ?>" alt="<?= htmlspecialchars($co['name']) ?>">
                        <?php else: ?>
                            <div class="co-logo-ph"><i class="bi bi-building fs-2"></i></div>
                        <?php endif; ?>
                    </div>
                    <div class="company-card-body">
                        <h5 class="company-card-name"><?= htmlspecialchars($co['name']) ?></h5>
                        <?php if (!empty($co['city'])): ?>
                        <p class="company-card-city"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($co['city']) ?></p>
                        <?php endif; ?>
                        <span class="company-card-jobs-badge">
                            <?php
                            $jc = dbCount('jobs', "company_id={$co['id']} AND status='active'");
                            echo $jc . ' việc làm';
                            ?>
                        </span>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4">
            <a href="<?= BASE_URL ?>/views/home/companies.php" class="btn btn-outline-primary px-4">
                <i class="bi bi-building me-2"></i>Xem tất cả doanh nghiệp
            </a>
        </div>
    </div>
</section>

<!-- ===== CTA SECTION ===== -->
<section class="cta-section">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-6">
                <h2 class="text-white fw-bold mb-3">Bạn là nhà tuyển dụng?</h2>
                <p class="text-white opacity-85 mb-4">
                    Đăng tin tuyển dụng miễn phí và tiếp cận hàng nghìn ứng viên chất lượng cao.
                    Tìm được nhân tài phù hợp chỉ trong vài ngày.
                </p>
                <a href="<?= BASE_URL ?>/views/auth/register.php?role=company" class="btn btn-warning btn-lg fw-semibold me-3">
                    <i class="bi bi-building-add me-2"></i>Đăng tin miễn phí
                </a>
                <a href="<?= BASE_URL ?>/views/home/companies.php" class="btn btn-outline-light btn-lg">
                    Tìm hiểu thêm
                </a>
            </div>
            <div class="col-lg-6">
                <div class="cta-cards">
                    <div class="cta-card">
                        <i class="bi bi-lightning-fill text-warning fs-3 mb-2"></i>
                        <h5 class="fw-bold mb-1">Nhanh chóng</h5>
                        <p class="small mb-0">Đăng tin chỉ 5 phút</p>
                    </div>
                    <div class="cta-card">
                        <i class="bi bi-people-fill text-info fs-3 mb-2"></i>
                        <h5 class="fw-bold mb-1">Hiệu quả</h5>
                        <p class="small mb-0">Tiếp cận đúng ứng viên</p>
                    </div>
                    <div class="cta-card">
                        <i class="bi bi-graph-up-arrow text-success fs-3 mb-2"></i>
                        <h5 class="fw-bold mb-1">Thống kê</h5>
                        <p class="small mb-0">Theo dõi hiệu quả tuyển dụng</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
