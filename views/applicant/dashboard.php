<?php
// views/applicant/dashboard.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'applicant') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/Applicant.php';
require_once dirname(dirname(__DIR__)) . '/models/Application.php';

$applicantId = (int)$_SESSION['applicant_id'];
$applicant   = Applicant::findById($applicantId);
$recentApps  = dbQuery("SELECT a.*, j.title as job_title, j.city as job_city, c.name as company_name, c.logo as company_logo
                         FROM applications a
                         LEFT JOIN jobs j      ON a.job_id=j.id
                         LEFT JOIN companies c ON j.company_id=c.id
                         WHERE a.applicant_id=$applicantId
                         ORDER BY a.created_at DESC LIMIT 5");
$totalApps   = dbCount('applications', "applicant_id=$applicantId");
$pendingApps = dbCount('applications', "applicant_id=$applicantId AND status='pending'");
$approvedApps= dbCount('applications', "applicant_id=$applicantId AND status='approved'");

// Hồ sơ đầy đủ không
$profileComplete = !empty($applicant['phone']) && !empty($applicant['cv_file']) && !empty($applicant['avatar']) && !empty($applicant['skills']);
$profilePercent  = 0;
if (!empty($applicant['full_name'])) $profilePercent += 20;
if (!empty($applicant['phone']))     $profilePercent += 15;
if (!empty($applicant['avatar']))    $profilePercent += 15;
if (!empty($applicant['cv_file']))   $profilePercent += 20;
if (!empty($applicant['skills']))    $profilePercent += 15;
if (!empty($applicant['summary']))   $profilePercent += 15;

$pageTitle   = 'Dashboard - ' . htmlspecialchars($applicant['full_name']??'');
$sidebarType = 'applicant'; $activePage = 'dashboard';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title">
                <h4 class="mb-0 fw-bold">Dashboard</h4>
                <small class="text-muted">Xin chào, <?= htmlspecialchars($applicant['full_name']??'') ?>!</small>
            </div>
            <div class="ms-auto">
                <a href="<?= BASE_URL ?>/views/home/jobs.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-search me-1"></i>Tìm việc làm
                </a>
            </div>
        </div>

        <div class="dash-content">
            <!-- Profile completion alert -->
            <?php if ($profilePercent < 100): ?>
            <div class="alert alert-info border-0 mb-4 d-flex align-items-center gap-3">
                <i class="bi bi-info-circle fs-4 text-info flex-shrink-0"></i>
                <div class="flex-grow-1">
                    <div class="fw-semibold mb-1">Hồ sơ của bạn đã hoàn thành <?= $profilePercent ?>%</div>
                    <div class="progress" style="height:8px">
                        <div class="progress-bar bg-info" style="width:<?= $profilePercent ?>%"></div>
                    </div>
                </div>
                <a href="<?= BASE_URL ?>/views/applicant/profile.php" class="btn btn-sm btn-info text-white flex-shrink-0">
                    Hoàn thiện ngay
                </a>
            </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="stat-card stat-card-blue">
                        <div class="stat-card-icon"><i class="bi bi-file-earmark-text-fill"></i></div>
                        <div class="stat-card-body"><div class="stat-card-number"><?= $totalApps ?></div><div class="stat-card-label">Đã ứng tuyển</div></div>
                        <div class="stat-card-bg-icon"><i class="bi bi-file-earmark-text-fill"></i></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card stat-card-orange">
                        <div class="stat-card-icon"><i class="bi bi-hourglass-split"></i></div>
                        <div class="stat-card-body"><div class="stat-card-number"><?= $pendingApps ?></div><div class="stat-card-label">Đang chờ duyệt</div></div>
                        <div class="stat-card-bg-icon"><i class="bi bi-hourglass-split"></i></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card stat-card-green">
                        <div class="stat-card-icon"><i class="bi bi-check-circle-fill"></i></div>
                        <div class="stat-card-body"><div class="stat-card-number"><?= $approvedApps ?></div><div class="stat-card-label">Được duyệt</div></div>
                        <div class="stat-card-bg-icon"><i class="bi bi-check-circle-fill"></i></div>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <!-- Đơn ứng tuyển gần đây -->
                <div class="col-lg-8">
                    <div class="dash-card">
                        <div class="dash-card-header d-flex justify-content-between">
                            <h5 class="dash-card-title"><i class="bi bi-file-earmark-text me-2"></i>Đơn ứng tuyển gần đây</h5>
                            <a href="<?= BASE_URL ?>/views/applicant/applications.php" class="btn btn-sm btn-outline-primary">Xem tất cả</a>
                        </div>
                        <div class="dash-card-body p-0">
                            <?php if (empty($recentApps)): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                Chưa có đơn ứng tuyển nào.<br>
                                <a href="<?= BASE_URL ?>/views/home/jobs.php" class="btn btn-sm btn-primary mt-2">Tìm việc ngay</a>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light"><tr><th>Vị trí</th><th>Công ty</th><th>Trạng thái</th><th>Ngày nộp</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($recentApps as $app): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <?php if (!empty($app['company_logo'])): ?>
                                                    <img src="<?= UPLOAD_URL.htmlspecialchars($app['company_logo']) ?>" alt="" width="28" height="28" class="rounded" style="object-fit:cover">
                                                    <?php endif; ?>
                                                    <a href="<?= BASE_URL ?>/views/home/job_detail.php?id=<?= $app['job_id'] ?>" class="small fw-semibold text-decoration-none">
                                                        <?= htmlspecialchars(mb_substr($app['job_title']??'',0,30)) ?>
                                                    </a>
                                                </div>
                                            </td>
                                            <td class="small text-muted"><?= htmlspecialchars($app['company_name']??'') ?></td>
                                            <td>
                                                <?php $aBadge=['pending'=>'warning','approved'=>'success','rejected'=>'danger']; $aLabel=['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Từ chối']; ?>
                                                <span class="badge bg-<?= $aBadge[$app['status']] ?>"><?= $aLabel[$app['status']] ?></span>
                                            </td>
                                            <td class="small text-muted"><?= date('d/m/Y', strtotime($app['created_at'])) ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Profile card -->
                <div class="col-lg-4">
                    <div class="dash-card">
                        <div class="dash-card-header"><h5 class="dash-card-title"><i class="bi bi-person-circle me-2"></i>Hồ sơ của bạn</h5></div>
                        <div class="dash-card-body text-center">
                            <?php
                            $avSrc = BASE_URL . '/assets/images/default-avatar.png';
                            if (!empty($applicant['avatar'])) $avSrc = UPLOAD_URL . $applicant['avatar'];
                            ?>
                            <img src="<?= $avSrc ?>" alt="Avatar" class="rounded-circle mb-3 shadow-sm" style="width:80px;height:80px;object-fit:cover">
                            <h6 class="fw-bold"><?= htmlspecialchars($applicant['full_name']??'') ?></h6>
                            <p class="text-muted small mb-3"><?= htmlspecialchars($applicant['desire_position']??'Chưa cập nhật vị trí') ?></p>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span>Độ hoàn thiện hồ sơ</span>
                                    <span class="fw-bold"><?= $profilePercent ?>%</span>
                                </div>
                                <div class="progress" style="height:8px">
                                    <div class="progress-bar <?= $profilePercent>=80?'bg-success':($profilePercent>=50?'bg-warning':'bg-danger') ?>"
                                         style="width:<?= $profilePercent ?>%"></div>
                                </div>
                            </div>
                            <ul class="profile-checklist text-start small">
                                <li class="<?= !empty($applicant['full_name'])?'done':'' ?>"><i class="bi bi-<?= !empty($applicant['full_name'])?'check-circle-fill text-success':'circle text-muted' ?> me-2"></i>Họ tên</li>
                                <li class="<?= !empty($applicant['phone'])?'done':'' ?>"><i class="bi bi-<?= !empty($applicant['phone'])?'check-circle-fill text-success':'circle text-muted' ?> me-2"></i>Số điện thoại</li>
                                <li class="<?= !empty($applicant['avatar'])?'done':'' ?>"><i class="bi bi-<?= !empty($applicant['avatar'])?'check-circle-fill text-success':'circle text-muted' ?> me-2"></i>Ảnh đại diện</li>
                                <li class="<?= !empty($applicant['cv_file'])?'done':'' ?>"><i class="bi bi-<?= !empty($applicant['cv_file'])?'check-circle-fill text-success':'circle text-muted' ?> me-2"></i>File CV (PDF)</li>
                                <li class="<?= !empty($applicant['skills'])?'done':'' ?>"><i class="bi bi-<?= !empty($applicant['skills'])?'check-circle-fill text-success':'circle text-muted' ?> me-2"></i>Kỹ năng</li>
                            </ul>
                            <a href="<?= BASE_URL ?>/views/applicant/profile.php" class="btn btn-primary btn-sm w-100 mt-2">
                                <i class="bi bi-pencil me-1"></i>Cập nhật hồ sơ
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
