<?php
// views/company/job_applicants.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
require_once dirname(dirname(__DIR__)) . '/models/Job.php';
require_once dirname(dirname(__DIR__)) . '/models/Application.php';

$companyId = (int)$_SESSION['company_id'];
$jobId     = (int)($_GET['job_id'] ?? 0);
$job       = Job::findById($jobId);
if (!$job || (int)$job['company_id'] !== $companyId) {
    $_SESSION['error'] = 'Không tìm thấy tin tuyển dụng.';
    header('Location: ' . BASE_URL . '/views/company/jobs.php'); exit;
}
$page   = max(1,(int)($_GET['page']??1));
$status = trim($_GET['status']??'');
$result = Application::getByJob($jobId,$page,15,$status);

$pageTitle   = 'Hồ sơ ứng tuyển - ' . htmlspecialchars($job['title']);
$sidebarType = 'company'; $activePage = 'jobs';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title">
                <h4 class="mb-0 fw-bold">Hồ sơ ứng tuyển</h4>
                <small class="text-muted"><?= htmlspecialchars($job['title']) ?> — <?= number_format($result['total']) ?> hồ sơ</small>
            </div>
            <div class="ms-auto">
                <a href="<?= BASE_URL ?>/views/company/jobs.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Quay lại
                </a>
            </div>
        </div>
        <div class="dash-content">
            <!-- Status filter -->
            <div class="dash-card mb-4">
                <div class="dash-card-body py-2">
                    <div class="d-flex gap-2">
                        <a href="?job_id=<?= $jobId ?>" class="btn btn-sm <?= $status===''?'btn-primary':'btn-outline-secondary'?>">Tất cả (<?= $result['total'] ?>)</a>
                        <?php
                        $counts = Application::countByStatus($companyId); // approximate
                        $countsByStatus = dbQuery("SELECT status, COUNT(*) as cnt FROM applications WHERE job_id=$jobId GROUP BY status");
                        $cMap = ['pending'=>0,'approved'=>0,'rejected'=>0];
                        foreach ($countsByStatus as $cs) $cMap[$cs['status']] = $cs['cnt'];
                        ?>
                        <a href="?job_id=<?= $jobId ?>&status=pending"  class="btn btn-sm <?= $status==='pending'?'btn-warning':'btn-outline-warning'?>">Chờ duyệt (<?= $cMap['pending'] ?>)</a>
                        <a href="?job_id=<?= $jobId ?>&status=approved" class="btn btn-sm <?= $status==='approved'?'btn-success':'btn-outline-success'?>">Đã duyệt (<?= $cMap['approved'] ?>)</a>
                        <a href="?job_id=<?= $jobId ?>&status=rejected" class="btn btn-sm <?= $status==='rejected'?'btn-danger':'btn-outline-danger'?>">Từ chối (<?= $cMap['rejected'] ?>)</a>
                    </div>
                </div>
            </div>

            <?php if (empty($result['data'])): ?>
            <div class="empty-state"><i class="bi bi-person-x"></i><h5>Chưa có hồ sơ ứng tuyển</h5></div>
            <?php else: ?>
            <div class="row g-3">
                <?php foreach ($result['data'] as $app): ?>
                <div class="col-12">
                    <div class="applicant-card <?= $app['status'] === 'approved' ? 'border-success' : ($app['status']==='rejected'?'border-danger':'') ?>">
                        <div class="d-flex align-items-start gap-3 flex-wrap">
                            <!-- Avatar -->
                            <div class="flex-shrink-0">
                                <?php if (!empty($app['avatar'])): ?>
                                <img src="<?= UPLOAD_URL.htmlspecialchars($app['avatar']) ?>" alt="" width="56" height="56" class="rounded-circle" style="object-fit:cover">
                                <?php else: ?>
                                <div class="user-role-icon role-applicant" style="width:56px;height:56px;font-size:1.4rem"><i class="bi bi-person"></i></div>
                                <?php endif; ?>
                            </div>
                            <!-- Info -->
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                    <h5 class="mb-0 fw-bold"><?= htmlspecialchars($app['full_name']??'') ?></h5>
                                    <?php $aBadge=['pending'=>'warning','approved'=>'success','rejected'=>'danger']; $aLabel=['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Từ chối']; ?>
                                    <span class="badge bg-<?= $aBadge[$app['status']] ?>"><?= $aLabel[$app['status']] ?></span>
                                </div>
                                <div class="text-muted small mb-1">
                                    <i class="bi bi-envelope me-1"></i><?= htmlspecialchars($app['email']??'') ?>
                                    <?php if (!empty($app['phone'])): ?>
                                    <span class="ms-3"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($app['phone']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($app['skills'])): ?>
                                <div class="text-muted small">
                                    <i class="bi bi-tools me-1"></i><?= htmlspecialchars(mb_substr($app['skills'],0,80)) ?>
                                </div>
                                <?php endif; ?>
                                <div class="text-muted mt-1" style="font-size:0.72rem">
                                    <i class="bi bi-clock me-1"></i>Nộp ngày <?= date('d/m/Y H:i', strtotime($app['created_at'])) ?>
                                </div>
                            </div>
                            <!-- Actions -->
                            <div class="d-flex flex-column gap-2 align-items-end">
                                <?php if (!empty($app['cv_file'])): ?>
                                <a href="<?= UPLOAD_URL.htmlspecialchars($app['cv_file']) ?>" target="_blank"
                                   class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-file-pdf me-1"></i>Xem CV
                                </a>
                                <?php endif; ?>

                                <?php if ($app['status'] === 'pending'): ?>
                                <div class="d-flex gap-1">
                                    <form method="POST" action="<?= BASE_URL ?>/controllers/job_handler.php" class="d-inline">
                <?= csrfField() ?>
                                        <input type="hidden" name="action"  value="review_application">
                                        <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                        <input type="hidden" name="status" value="approved">
                                        <input type="hidden" name="note"   value="">
                                        <button class="btn btn-sm btn-success" onclick="return confirm('Duyệt hồ sơ này?')">
                                            <i class="bi bi-check-lg me-1"></i>Duyệt
                                        </button>
                                    </form>
                                    <button class="btn btn-sm btn-danger" data-bs-toggle="modal"
                                            data-bs-target="#rejectModal<?= $app['id'] ?>">
                                        <i class="bi bi-x-lg me-1"></i>Từ chối
                                    </button>
                                </div>
                                <?php elseif ($app['status'] === 'approved'): ?>
                                <form method="POST" action="<?= BASE_URL ?>/controllers/job_handler.php" class="d-inline">
                <?= csrfField() ?>
                                    <input type="hidden" name="action"  value="review_application">
                                    <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                    <input type="hidden" name="status" value="rejected">
                                    <input type="hidden" name="note"   value="">
                                    <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Hủy duyệt hồ sơ này?')">
                                        <i class="bi bi-x-lg me-1"></i>Hủy duyệt
                                    </button>
                                </form>
                                <?php elseif ($app['status'] === 'rejected'): ?>
                                <form method="POST" action="<?= BASE_URL ?>/controllers/job_handler.php" class="d-inline">
                <?= csrfField() ?>
                                    <input type="hidden" name="action"  value="review_application">
                                    <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                    <input type="hidden" name="status" value="approved">
                                    <input type="hidden" name="note"   value="">
                                    <button class="btn btn-sm btn-outline-success" onclick="return confirm('Duyệt lại hồ sơ này?')">
                                        <i class="bi bi-check-lg me-1"></i>Duyệt lại
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Cover letter -->
                        <?php if (!empty($app['cover_letter'])): ?>
                        <div class="mt-3 pt-3 border-top">
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse"
                                    data-bs-target="#letter<?= $app['id'] ?>">
                                <i class="bi bi-envelope-open me-1"></i>Thư xin việc
                            </button>
                            <div class="collapse mt-2" id="letter<?= $app['id'] ?>">
                                <div class="bg-light p-3 rounded small">
                                    <?= nl2br(htmlspecialchars($app['cover_letter'])) ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($app['note'])): ?>
                        <div class="mt-2 small text-muted">
                            <i class="bi bi-chat-left-text me-1"></i>Ghi chú: <?= htmlspecialchars($app['note']) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Reject modal -->
                <div class="modal fade" id="rejectModal<?= $app['id'] ?>" tabindex="-1">
                    <div class="modal-dialog modal-sm">
                        <div class="modal-content">
                            <div class="modal-header bg-danger text-white">
                                <h6 class="modal-title"><i class="bi bi-x-circle me-1"></i>Từ chối hồ sơ</h6>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST" action="<?= BASE_URL ?>/controllers/job_handler.php">
                <?= csrfField() ?>
                                <input type="hidden" name="action"  value="review_application">
                                <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                <input type="hidden" name="status" value="rejected">
                                <div class="modal-body">
                                    <label class="form-label small fw-semibold">Lý do từ chối (tùy chọn)</label>
                                    <textarea name="note" class="form-control form-control-sm" rows="3"
                                              placeholder="Ứng viên chưa đủ kinh nghiệm..."></textarea>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                                    <button type="submit" class="btn btn-danger btn-sm">Xác nhận từ chối</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if ($result['pages']>1): ?>
            <nav class="mt-4"><ul class="pagination justify-content-center">
                <?php for ($i=1;$i<=$result['pages'];$i++): ?>
                <li class="page-item <?= $i===$result['page']?'active':''?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
            </ul></nav>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
</div>
<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
