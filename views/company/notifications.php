<?php
// views/company/notifications.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'company') {
    header('Location: ' . BASE_URL . '/views/auth/login.php'); exit;
}
$userId = (int)$_SESSION['user_id'];
dbExec("UPDATE notifications SET is_read=1 WHERE user_id=$userId");
$notifications = dbQuery("SELECT * FROM notifications WHERE user_id=$userId ORDER BY created_at DESC LIMIT 50");
$pageTitle='Thông báo - Doanh nghiệp'; $sidebarType='company'; $activePage='notifications';
require dirname(dirname(__DIR__)) . '/includes/header.php';
?>
<div class="dashboard-layout">
    <?php require dirname(dirname(__DIR__)) . '/includes/sidebar.php'; ?>
    <main class="dashboard-main" id="dashboardMain">
        <div class="dash-topbar">
            <button class="btn-sidebar-toggle-main d-lg-none" id="sidebarToggleMain"><i class="bi bi-list fs-5"></i></button>
            <div class="dash-topbar-title"><h4 class="mb-0 fw-bold">Thông báo</h4></div>
        </div>
        <div class="dash-content">
            <div class="dash-card">
                <div class="dash-card-body">
                    <?php if (empty($notifications)): ?>
                    <div class="empty-state"><i class="bi bi-bell-slash"></i><h5>Chưa có thông báo</h5></div>
                    <?php else: ?>
                    <div class="notification-list">
                        <?php foreach ($notifications as $n): ?>
                        <div class="notification-item">
                            <div class="notif-icon"><i class="bi bi-bell-fill text-primary"></i></div>
                            <div class="notif-body flex-grow-1">
                                <div class="notif-title fw-semibold"><?= htmlspecialchars($n['title']) ?></div>
                                <div class="notif-msg text-muted small"><?= htmlspecialchars($n['message']) ?></div>
                                <?php if (!empty($n['link'])): ?>
                                <a href="<?= BASE_URL . htmlspecialchars($n['link']) ?>" class="small text-primary">Xem chi tiết</a>
                                <?php endif; ?>
                            </div>
                            <div class="notif-time text-muted" style="font-size:0.72rem"><?= date('d/m/Y H:i', strtotime($n['created_at'])) ?></div>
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
