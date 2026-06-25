<?php
// views/applicant/applications.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'applicant') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/Application.php';
$applicantId = (int)$_SESSION['applicant_id'];
$page        = max(1,(int)($_GET['page']??1));
$result      = Application::getByApplicant($applicantId,$page,10);
$pageTitle   = 'Đơn ứng tuyển của tôi';
$sidebarType = 'applicant'; $activePage = 'applications';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title"><h4 class="mb-0 fw-bold">Đơn ứng tuyển của tôi</h4><small class="text-muted"><?= number_format($result['total']) ?> đơn đã nộp</small></div>
            <div class="ms-auto">
                <a href="<?= BASE_URL ?>/views/home/jobs.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i>Ứng tuyển thêm
                </a>
            </div>
        </div>
        <div class="dash-content">
            <?php if (empty($result['data'])): ?>
            <div class="empty-state">
                <i class="bi bi-file-earmark-x"></i>
                <h5>Chưa có đơn ứng tuyển</h5>
                <p>Hãy tìm kiếm và ứng tuyển những vị trí phù hợp với bạn</p>
                <a href="<?= BASE_URL ?>/views/home/jobs.php" class="btn btn-primary">
                    <i class="bi bi-search me-1"></i>Tìm việc làm
                </a>
            </div>
            <?php else: ?>
            <div class="row g-3">
                <?php foreach ($result['data'] as $app): ?>
                <div class="col-12">
                    <div class="applicant-app-card status-<?= $app['status'] ?>">
                        <div class="d-flex gap-3 align-items-start flex-wrap">
                            <!-- Company Logo -->
                            <div class="flex-shrink-0">
                                <?php if (!empty($app['company_logo'])): ?>
                                <img src="<?= UPLOAD_URL.htmlspecialchars($app['company_logo']) ?>" alt="Logo"
                                     style="width:56px;height:56px;object-fit:cover;border-radius:8px">
                                <?php else: ?>
                                <div class="jlc-logo-ph" style="width:56px;height:56px"><i class="bi bi-building"></i></div>
                                <?php endif; ?>
                            </div>
                            <!-- Info -->
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-start justify-content-between gap-2 flex-wrap">
                                    <div>
                                        <h5 class="mb-1">
                                            <a href="<?= BASE_URL ?>/views/home/job_detail.php?id=<?= $app['job_id'] ?>"
                                               class="text-decoration-none text-dark fw-bold">
                                                <?= htmlspecialchars($app['job_title']??'') ?>
                                            </a>
                                        </h5>
                                        <div class="text-muted small mb-1">
                                            <i class="bi bi-building me-1 text-primary"></i><?= htmlspecialchars($app['company_name']??'') ?>
                                            <?php if (!empty($app['job_city'])): ?>
                                            <span class="ms-2"><i class="bi bi-geo-alt me-1 text-danger"></i><?= htmlspecialchars($app['job_city']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-success small fw-semibold">
                                            <i class="bi bi-cash-coin me-1"></i>
                                            <?php
                                            if (!empty($app['salary_text'])) echo htmlspecialchars($app['salary_text']);
                                            elseif ($app['salary_min']&&$app['salary_max'])
                                                echo number_format($app['salary_min']/1000000,0).'-'.number_format($app['salary_max']/1000000,0).' triệu';
                                            else echo 'Thỏa thuận';
                                            ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <?php
                                        $aBadge=['pending'=>'warning','approved'=>'success','rejected'=>'danger'];
                                        $aLabel=['pending'=>'Đang chờ duyệt','approved'=>'Đã được duyệt','rejected'=>'Chưa phù hợp'];
                                        $aIcon =['pending'=>'bi-hourglass-split','approved'=>'bi-check-circle-fill','rejected'=>'bi-x-circle-fill'];
                                        ?>
                                        <span class="badge bg-<?= $aBadge[$app['status']] ?> px-3 py-2 fs-6">
                                            <i class="bi <?= $aIcon[$app['status']] ?> me-1"></i><?= $aLabel[$app['status']] ?>
                                        </span>
                                        <div class="text-muted mt-1" style="font-size:0.72rem">
                                            Nộp: <?= date('d/m/Y H:i', strtotime($app['created_at'])) ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if ($result['pages']>1): ?>
            <nav class="mt-4"><ul class="pagination justify-content-center">
                <?php for ($i=1;$i<=$result['pages'];$i++): ?>
                <li class="page-item <?= $i===$result['page']?'active':''?>">
                    <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
            </ul></nav>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
</div>
<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
