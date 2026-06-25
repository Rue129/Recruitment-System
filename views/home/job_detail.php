<?php
// views/home/job_detail.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
require_once dirname(dirname(__DIR__)) . '/models/Job.php';
require_once dirname(dirname(__DIR__)) . '/models/Application.php';
require_once dirname(dirname(__DIR__)) . '/models/Applicant.php';

$id   = (int)($_GET['id']   ?? 0);
$slug = trim($_GET['slug']  ?? '');
$job  = $slug ? Job::findBySlug($slug) : ($id ? Job::findById($id) : null);

if (!$job) {
    $_SESSION['error'] = 'Không tìm thấy việc làm.';
    header('Location: ' . BASE_URL . '/views/home/jobs.php'); exit;
}

Job::incrementViews((int)$job['id']);

$hasApplied = false;
$applicant  = null;
if (!empty($_SESSION['applicant_id'])) {
    $hasApplied = Application::hasApplied((int)$job['id'], (int)$_SESSION['applicant_id']);
    $applicant  = Applicant::findById((int)$_SESSION['applicant_id']);
}

$relatedJobs = dbQuery("SELECT j.*, c.name as company_name, c.logo as company_logo
                         FROM jobs j LEFT JOIN companies c ON j.company_id=c.id
                         WHERE j.status='active' AND j.id != {$job['id']}
                         AND (j.category_id = " . (int)($job['category_id'] ?? 0) . " OR j.city = '" . esc($job['city'] ?? '') . "')
                         ORDER BY j.created_at DESC LIMIT 5");

$pageTitle = htmlspecialchars($job['title']) . ' - RecruitPro';
require dirname(dirname(__DIR__)) . '/includes/header.php';

$jobTypes = ['full-time'=>'Toàn thời gian','part-time'=>'Bán thời gian','remote'=>'Làm từ xa','internship'=>'Thực tập','contract'=>'Hợp đồng'];
$expLabels = ['no-experience'=>'Không cần kinh nghiệm','under-1'=>'Dưới 1 năm','1-3'=>'1-3 năm','3-5'=>'3-5 năm','over-5'=>'Trên 5 năm'];
?>

<main>
    <!-- Breadcrumb -->
    <div class="page-header-bar">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Trang chủ</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/views/home/jobs.php">Việc làm</a></li>
                    <li class="breadcrumb-item active text-truncate" style="max-width:300px">
                        <?= htmlspecialchars($job['title']) ?>
                    </li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="container my-4">
        <div class="row g-4">
            <!-- Main Content -->
            <div class="col-lg-8">

                <!-- Job Header Card -->
                <div class="job-detail-header-card mb-4">
                    <div class="d-flex gap-4 align-items-start">
                        <div class="jdh-logo-wrap flex-shrink-0">
                            <?php if (!empty($job['company_logo'])): ?>
                                <img src="<?= UPLOAD_URL . htmlspecialchars($job['company_logo']) ?>" alt="Logo" class="jdh-logo">
                            <?php else: ?>
                                <div class="jdh-logo-ph"><i class="bi bi-building fs-2"></i></div>
                            <?php endif; ?>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-start justify-content-between flex-wrap gap-2">
                                <div>
                                    <?php if ($job['is_featured']): ?>
                                    <span class="badge bg-warning text-dark mb-2"><i class="bi bi-star-fill me-1"></i>Tin nổi bật</span>
                                    <?php endif; ?>
                                    <h1 class="job-detail-title"><?= htmlspecialchars($job['title']) ?></h1>
                                    <div class="job-detail-company">
                                        <a href="<?= BASE_URL ?>/views/home/company_detail.php?id=<?= $job['company_id'] ?>" class="fw-semibold text-primary">
                                            <?= htmlspecialchars($job['company_name']) ?>
                                        </a>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-outline-secondary btn-sm" onclick="shareJob()">
                                        <i class="bi bi-share me-1"></i>Chia sẻ
                                    </button>
                                    <button class="btn btn-outline-warning btn-sm" id="saveJobBtn" onclick="toggleSave(this)">
                                        <i class="bi bi-bookmark me-1"></i>Lưu
                                    </button>
                                </div>
                            </div>

                            <div class="job-detail-meta mt-3 flex-wrap">
                                <span class="jdm-item">
                                    <i class="bi bi-geo-alt-fill text-primary"></i>
                                    <?= htmlspecialchars($job['city'] ?? 'Toàn quốc') ?>
                                </span>
                                <span class="jdm-item">
                                    <i class="bi bi-cash-coin text-success"></i>
                                    <?php
                                    if (!empty($job['salary_text'])) echo htmlspecialchars($job['salary_text']);
                                    elseif ($job['salary_min'] && $job['salary_max'])
                                        echo number_format($job['salary_min']/1000000,0).' - '.number_format($job['salary_max']/1000000,0).' triệu VNĐ';
                                    else echo 'Thỏa thuận';
                                    ?>
                                </span>
                                <span class="jdm-item">
                                    <i class="bi bi-briefcase text-warning"></i>
                                    <?= $jobTypes[$job['job_type']] ?? $job['job_type'] ?>
                                </span>
                                <?php if (!empty($job['experience'])): ?>
                                <span class="jdm-item">
                                    <i class="bi bi-star text-info"></i>
                                    <?= $expLabels[$job['experience']] ?? $job['experience'] ?>
                                </span>
                                <?php endif; ?>
                                <?php if (!empty($job['quantity'])): ?>
                                <span class="jdm-item">
                                    <i class="bi bi-people text-secondary"></i>
                                    <?= $job['quantity'] ?> vị trí
                                </span>
                                <?php endif; ?>
                                <span class="jdm-item">
                                    <i class="bi bi-eye text-muted"></i>
                                    <?= number_format($job['views']) ?> lượt xem
                                </span>
                            </div>

                            <?php if (!empty($job['deadline'])): ?>
                            <div class="deadline-badge mt-3">
                                <i class="bi bi-calendar-x me-1"></i>
                                Hạn nộp hồ sơ: <strong><?= date('d/m/Y', strtotime($job['deadline'])) ?></strong>
                                <?php
                                $daysLeft = (strtotime($job['deadline']) - time()) / 86400;
                                if ($daysLeft < 0): ?>
                                <span class="text-danger ms-2">(Đã hết hạn)</span>
                                <?php elseif ($daysLeft <= 7): ?>
                                <span class="text-warning ms-2">(Còn <?= (int)$daysLeft ?> ngày)</span>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Apply Button -->
                    <div class="jdh-apply-bar mt-4">
                        <?php if (empty($_SESSION['user_id'])): ?>
                        <a href="<?= BASE_URL ?>/views/auth/login.php" class="btn btn-primary btn-lg px-5">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Đăng nhập để ứng tuyển
                        </a>
                        <?php elseif (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'applicant'): ?>
                            <?php if ($hasApplied): ?>
                            <button class="btn btn-success btn-lg px-5" disabled>
                                <i class="bi bi-check-circle me-2"></i>Đã ứng tuyển
                            </button>
                            <?php elseif ($job['status'] !== 'active'): ?>
                            <button class="btn btn-secondary btn-lg px-5" disabled>
                                <i class="bi bi-x-circle me-2"></i>Tin đã đóng
                            </button>
                            <?php else: ?>
                            <button class="btn btn-primary btn-lg px-5" data-bs-toggle="modal" data-bs-target="#applyModal">
                                <i class="bi bi-send me-2"></i>Ứng tuyển ngay
                            </button>
                            <?php endif; ?>
                        <?php elseif (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'company'): ?>
                        <div class="alert alert-info py-2 mb-0">
                            <i class="bi bi-info-circle me-2"></i>Bạn đang đăng nhập với tài khoản doanh nghiệp
                        </div>
                        <?php endif; ?>
                        <div class="text-muted small mt-2">
                            <i class="bi bi-shield-check me-1 text-success"></i>
                            Đăng ngày <?= date('d/m/Y', strtotime($job['created_at'])) ?>
                        </div>
                    </div>
                </div>

                <!-- Job Description -->
                <div class="job-detail-section mb-4">
                    <h4 class="jds-title"><i class="bi bi-file-text me-2"></i>Mô tả công việc</h4>
                    <div class="jds-content">
                        <?= $job['description'] ?>
                    </div>
                </div>

                <?php if (!empty($job['requirements'])): ?>
                <div class="job-detail-section mb-4">
                    <h4 class="jds-title"><i class="bi bi-list-check me-2"></i>Yêu cầu ứng viên</h4>
                    <div class="jds-content"><?= $job['requirements'] ?></div>
                </div>
                <?php endif; ?>

                <?php if (!empty($job['benefits'])): ?>
                <div class="job-detail-section mb-4">
                    <h4 class="jds-title"><i class="bi bi-gift me-2"></i>Phúc lợi</h4>
                    <div class="jds-content"><?= $job['benefits'] ?></div>
                </div>
                <?php endif; ?>

                <?php if (!empty($job['address'])): ?>
                <div class="job-detail-section mb-4">
                    <h4 class="jds-title"><i class="bi bi-geo-alt me-2"></i>Địa điểm làm việc</h4>
                    <p class="mb-0"><i class="bi bi-pin-map text-primary me-2"></i><?= htmlspecialchars($job['address']) ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Company Info -->
                <div class="sidebar-widget mb-4">
                    <h5 class="sw-title">Thông tin công ty</h5>
                    <div class="text-center mb-3">
                        <?php if (!empty($job['company_logo'])): ?>
                            <img src="<?= UPLOAD_URL . htmlspecialchars($job['company_logo']) ?>" alt="Logo" class="co-info-logo">
                        <?php else: ?>
                            <div class="co-info-logo-ph"><i class="bi bi-building fs-3"></i></div>
                        <?php endif; ?>
                        <h6 class="fw-bold mt-2"><?= htmlspecialchars($job['company_name']) ?></h6>
                    </div>
                    <ul class="co-info-list">
                        <?php if (!empty($job['company_city'])): ?>
                        <li><i class="bi bi-geo-alt text-primary"></i><?= htmlspecialchars($job['company_city']) ?></li>
                        <?php endif; ?>
                        <?php if (!empty($job['size'])): ?>
                        <li><i class="bi bi-people text-primary"></i>Quy mô: <?= htmlspecialchars($job['size']) ?> nhân viên</li>
                        <?php endif; ?>
                        <?php if (!empty($job['website'])): ?>
                        <li>
                            <i class="bi bi-globe text-primary"></i>
                            <a href="<?= htmlspecialchars($job['website']) ?>" target="_blank" rel="noopener">
                                <?= htmlspecialchars($job['website']) ?>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                    <?php if (!empty($job['company_desc'])): ?>
                    <p class="small text-muted mt-2">
                        <?= htmlspecialchars(mb_substr(strip_tags($job['company_desc']), 0, 150)) ?>...
                    </p>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>/views/home/company_detail.php?id=<?= $job['company_id'] ?>"
                       class="btn btn-outline-primary btn-sm w-100 mt-2">
                        Xem thêm về công ty
                    </a>
                </div>

                <!-- Job Summary -->
                <div class="sidebar-widget mb-4">
                    <h5 class="sw-title">Tóm tắt công việc</h5>
                    <ul class="job-summary-list">
                        <li>
                            <span class="jsl-label">Ngày đăng</span>
                            <span class="jsl-value"><?= date('d/m/Y', strtotime($job['created_at'])) ?></span>
                        </li>
                        <?php if (!empty($job['deadline'])): ?>
                        <li>
                            <span class="jsl-label">Hạn nộp</span>
                            <span class="jsl-value text-danger"><?= date('d/m/Y', strtotime($job['deadline'])) ?></span>
                        </li>
                        <?php endif; ?>
                        <li>
                            <span class="jsl-label">Loại hình</span>
                            <span class="jsl-value"><?= $jobTypes[$job['job_type']] ?? '' ?></span>
                        </li>
                        <?php if (!empty($job['experience'])): ?>
                        <li>
                            <span class="jsl-label">Kinh nghiệm</span>
                            <span class="jsl-value"><?= $expLabels[$job['experience']] ?? '' ?></span>
                        </li>
                        <?php endif; ?>
                        <?php if (!empty($job['position'])): ?>
                        <li>
                            <span class="jsl-label">Vị trí</span>
                            <span class="jsl-value"><?= htmlspecialchars($job['position']) ?></span>
                        </li>
                        <?php endif; ?>
                        <?php if (!empty($job['quantity'])): ?>
                        <li>
                            <span class="jsl-label">Số lượng</span>
                            <span class="jsl-value"><?= $job['quantity'] ?> người</span>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>

                <!-- Related Jobs -->
                <?php if (!empty($relatedJobs)): ?>
                <div class="sidebar-widget">
                    <h5 class="sw-title">Việc làm liên quan</h5>
                    <?php foreach ($relatedJobs as $rj): ?>
                    <div class="related-job-item">
                        <a href="<?= BASE_URL ?>/views/home/job_detail.php?id=<?= $rj['id'] ?>" class="rji-title">
                            <?= htmlspecialchars($rj['title']) ?>
                        </a>
                        <div class="rji-company small text-muted"><?= htmlspecialchars($rj['company_name']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<!-- Apply Modal -->
<?php if (!empty($_SESSION['user_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'applicant' && !$hasApplied && $job['status'] === 'active'): ?>
<div class="modal fade" id="applyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-send me-2"></i>Ứng tuyển: <?= htmlspecialchars($job['title']) ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/controllers/job_handler.php" enctype="multipart/form-data">
                <?= csrfField() ?>
                <input type="hidden" name="action"  value="apply">
                <input type="hidden" name="job_id"  value="<?= $job['id'] ?>">
                <div class="modal-body">
                    <!-- Applicant Info -->
                    <?php if ($applicant): ?>
                    <div class="apply-applicant-info mb-4">
                        <div class="d-flex align-items-center gap-3">
                            <?php
                            $avSrc = UPLOAD_URL . ($applicant['avatar'] ?? '');
                            if (empty($applicant['avatar'])) $avSrc = BASE_URL . '/assets/images/default-avatar.png';
                            ?>
                            <img src="<?= $avSrc ?>" alt="Avatar" class="rounded-circle" width="56" height="56" style="object-fit:cover">
                            <div>
                                <div class="fw-bold"><?= htmlspecialchars($applicant['full_name']) ?></div>
                                <div class="small text-muted"><?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></div>
                                <?php if (!empty($applicant['cv_file'])): ?>
                                <div class="small text-success mt-1">
                                    <i class="bi bi-file-pdf me-1"></i>CV đã có sẵn
                                    <a href="<?= UPLOAD_URL . htmlspecialchars($applicant['cv_file']) ?>" target="_blank" class="ms-2">Xem CV</a>
                                </div>
                                <?php else: ?>
                                <div class="small text-warning mt-1"><i class="bi bi-exclamation-triangle me-1"></i>Chưa có CV</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Cover Letter -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Thư xin việc</label>
                        <textarea name="cover_letter" class="form-control" rows="6"
                                  placeholder="Giới thiệu bản thân và lý do bạn phù hợp với vị trí này..."></textarea>
                    </div>

                    <!-- Upload CV mới -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Upload CV mới (PDF, tối đa 5MB)
                            <span class="text-muted fw-normal"> - Bỏ trống để dùng CV trong hồ sơ</span>
                        </label>
                        <input type="file" name="cv_file" class="form-control" accept=".pdf">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-send me-2"></i>Gửi đơn ứng tuyển
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function shareJob() {
    if (navigator.share) {
        navigator.share({ title: '<?= addslashes($job['title']) ?>', url: window.location.href });
    } else {
        navigator.clipboard.writeText(window.location.href);
        alert('Đã copy link vào clipboard!');
    }
}
function toggleSave(btn) {
    btn.classList.toggle('btn-outline-warning');
    btn.classList.toggle('btn-warning');
    const saved = btn.classList.contains('btn-warning');
    btn.innerHTML = saved ? '<i class="bi bi-bookmark-fill me-1"></i>Đã lưu' : '<i class="bi bi-bookmark me-1"></i>Lưu';
}
</script>

<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
