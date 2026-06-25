<?php
// views/applicant/notifications.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'applicant') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
$userId = (int)$_SESSION['user_id'];
dbExec("UPDATE notifications SET is_read=1 WHERE user_id=$userId");
$notifications = dbQuery("SELECT * FROM notifications WHERE user_id=$userId ORDER BY created_at DESC LIMIT 50");
$pageTitle='Thông báo'; $sidebarType='applicant'; $activePage='notifications';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title"><h4 class="mb-0 fw-bold">Thông báo của tôi</h4></div>
        </div>
        <div class="dash-content">
            <div class="dash-card">
                <div class="dash-card-body">
                    <?php if (empty($notifications)): ?>
                    <div class="empty-state"><i class="bi bi-bell-slash"></i><h5>Chưa có thông báo</h5><p>Ứng tuyển việc làm để nhận thông báo cập nhật</p></div>
                    <?php else: ?>
                    <div class="notification-list">
                        <?php foreach ($notifications as $n):
                            $isApproved = strpos($n['title'],'duyệt') !== false || strpos($n['title'],'chấp') !== false;
                            $isRejected = strpos($n['title'],'từ chối') !== false || strpos($n['title'],'chưa phù hợp') !== false;
                            $iconClass  = $isApproved ? 'text-success' : ($isRejected ? 'text-danger' : 'text-primary');
                            $icon       = $isApproved ? 'bi-check-circle-fill' : ($isRejected ? 'bi-x-circle-fill' : 'bi-bell-fill');
                        ?>
                        <div class="notification-item <?= $isApproved?'notif-approved':($isRejected?'notif-rejected':'') ?>">
                            <div class="notif-icon <?= $iconClass ?>">
                                <i class="bi <?= $icon ?> fs-4"></i>
                            </div>
                            <div class="notif-body flex-grow-1">
                                <div class="notif-title fw-semibold"><?= htmlspecialchars($n['title']) ?></div>
                                <div class="notif-msg text-muted small"><?= htmlspecialchars($n['message']) ?></div>
                                <?php if (!empty($n['link'])): ?>
                                <a href="<?= BASE_URL . htmlspecialchars($n['link']) ?>" class="small text-primary mt-1 d-inline-block">
                                    <i class="bi bi-arrow-right me-1"></i>Xem chi tiết
                                </a>
                                <?php endif; ?>
                            </div>
                            <div class="notif-time text-muted" style="font-size:0.72rem;white-space:nowrap">
                                <?= date('d/m/Y H:i', strtotime($n['created_at'])) ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>
<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
