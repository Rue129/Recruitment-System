<?php
// views/home/company_detail.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
require_once dirname(dirname(__DIR__)) . '/models/Company.php';
require_once dirname(dirname(__DIR__)) . '/models/Job.php';

$id      = (int)($_GET['id'] ?? 0);
$company = Company::findById($id);
if (!$company || $company['status'] !== 'approved') {
    $_SESSION['error'] = 'Không tìm thấy doanh nghiệp.';
    header('Location: ' . BASE_URL . '/views/home/companies.php'); exit;
}

$jobs = dbQuery("SELECT j.*, cat.name as category_name
                 FROM jobs j
                 LEFT JOIN categories cat ON j.category_id=cat.id
                 WHERE j.company_id={$company['id']} AND j.status='active'
                 ORDER BY j.created_at DESC");

$pageTitle = htmlspecialchars($company['name']) . ' - RecruitPro';
$sizeLabels = ['1-10'=>'1-10','11-50'=>'11-50','51-200'=>'51-200','201-500'=>'201-500','500+'=>'Trên 500'];
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>

<main>
    <!-- Company Header -->
    <div class="company-detail-header">
        <div class="container">
            <div class="d-flex gap-4 align-items-center flex-wrap">
                <div class="co-detail-logo-wrap">
                    <?php if (!empty($company['logo'])): ?>
                        <img src="<?= UPLOAD_URL . htmlspecialchars($company['logo']) ?>" alt="Logo" class="co-detail-logo">
                    <?php else: ?>
                        <div class="co-detail-logo-ph"><i class="bi bi-building fs-1"></i></div>
                    <?php endif; ?>
                </div>
                <div class="flex-grow-1">
                    <h1 class="co-detail-name"><?= htmlspecialchars($company['name']) ?></h1>
                    <div class="co-detail-meta flex-wrap">
                        <?php if (!empty($company['city'])): ?>
                        <span><i class="bi bi-geo-alt-fill me-1"></i><?= htmlspecialchars($company['city']) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($company['size'])): ?>
                        <span><i class="bi bi-people-fill me-1"></i><?= $sizeLabels[$company['size']] ?? '' ?> nhân viên</span>
                        <?php endif; ?>
                        <?php if (!empty($company['founded_year'])): ?>
                        <span><i class="bi bi-calendar me-1"></i>Thành lập <?= $company['founded_year'] ?></span>
                        <?php endif; ?>
                        <?php if (!empty($company['category_name'])): ?>
                        <span><i class="bi bi-tag me-1"></i><?= htmlspecialchars($company['category_name']) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($company['website'])): ?>
                        <span><i class="bi bi-globe me-1"></i><a href="<?= htmlspecialchars($company['website']) ?>" target="_blank" rel="noopener" class="text-white"><?= htmlspecialchars($company['website']) ?></a></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div>
                    <span class="badge bg-white text-primary fs-6 px-3 py-2">
                        <?= count($jobs) ?> việc làm đang tuyển
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="container my-4">
        <div class="row g-4">
            <div class="col-lg-8">
                <!-- Giới thiệu -->
                <?php if (!empty($company['description'])): ?>
                <div class="job-detail-section mb-4">
                    <h4 class="jds-title"><i class="bi bi-info-circle me-2"></i>Giới thiệu công ty</h4>
                    <div class="jds-content"><?= nl2br(htmlspecialchars($company['description'])) ?></div>
                </div>
                <?php endif; ?>

                <!-- Danh sách việc làm -->
                <div class="job-detail-section">
                    <h4 class="jds-title"><i class="bi bi-briefcase me-2"></i>Việc làm đang tuyển (<?= count($jobs) ?>)</h4>
                    <?php if (empty($jobs)): ?>
                    <p class="text-muted">Hiện tại công ty chưa có tin tuyển dụng.</p>
                    <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($jobs as $job): ?>
                        <div class="col-12">
                            <div class="job-list-item">
                                <div class="jl-info flex-grow-1">
                                    <a href="<?= BASE_URL ?>/views/home/job_detail.php?id=<?= $job['id'] ?>" class="jl-title">
                                        <?= htmlspecialchars($job['title']) ?>
                                    </a>
                                    <div class="jl-meta mt-1">
                                        <span><i class="bi bi-geo-alt me-1 text-primary"></i><?= htmlspecialchars($job['city'] ?? '') ?></span>
                                        <?php if (!empty($job['deadline'])): ?>
                                        <span><i class="bi bi-calendar me-1 text-warning"></i>HSD: <?= date('d/m/Y', strtotime($job['deadline'])) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="jl-right text-end">
                                    <div class="jl-salary text-success small fw-semibold">
                                        <?php
                                        if (!empty($job['salary_text'])) echo htmlspecialchars($job['salary_text']);
                                        elseif ($job['salary_min'] && $job['salary_max'])
                                            echo number_format($job['salary_min']/1000000,0).'-'.number_format($job['salary_max']/1000000,0).'tr';
                                        else echo 'Thỏa thuận';
                                        ?>
                                    </div>
                                    <a href="<?= BASE_URL ?>/views/home/job_detail.php?id=<?= $job['id'] ?>" class="btn btn-sm btn-primary mt-1">
                                        Ứng tuyển
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="sidebar-widget">
                    <h5 class="sw-title">Thông tin liên hệ</h5>
                    <ul class="co-info-list">
                        <?php if (!empty($company['phone'])): ?>
                        <li><i class="bi bi-telephone text-primary"></i><?= htmlspecialchars($company['phone']) ?></li>
                        <?php endif; ?>
                        <?php if (!empty($company['email'])): ?>
                        <li><i class="bi bi-envelope text-primary"></i><?= htmlspecialchars($company['email']) ?></li>
                        <?php endif; ?>
                        <?php if (!empty($company['address'])): ?>
                        <li><i class="bi bi-geo-alt text-primary"></i><?= htmlspecialchars($company['address']) ?></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
