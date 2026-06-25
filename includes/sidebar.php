<?php
// includes/sidebar.php  - dùng cho admin, company, applicant
// Biến $sidebarType phải được set trước khi include: 'admin' | 'company' | 'applicant'
$sidebarType = $sidebarType ?? 'admin';
$activePage  = $activePage  ?? '';
?>
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <?php if ($sidebarType === 'admin'): ?>
            <div class="sidebar-logo">
                <i class="bi bi-shield-check text-warning fs-4 me-2"></i>
                <span class="fw-bold">Admin Panel</span>
            </div>
        <?php elseif ($sidebarType === 'company'): ?>
            <div class="sidebar-logo">
                <i class="bi bi-building text-warning fs-4 me-2"></i>
                <span class="fw-bold">Doanh Nghiệp</span>
            </div>
        <?php else: ?>
            <div class="sidebar-logo">
                <i class="bi bi-person-circle text-warning fs-4 me-2"></i>
                <span class="fw-bold">Ứng Viên</span>
            </div>
        <?php endif; ?>
        <button class="btn-sidebar-toggle d-lg-none" id="sidebarClose">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <!-- User info -->
    <div class="sidebar-user">
        <?php
        $avatarSrc  = BASE_URL . '/assets/images/default-avatar.png';
        $displayName = 'User';
        if ($sidebarType === 'admin') {
            $displayName = 'Administrator';
        } elseif ($sidebarType === 'company') {
            $displayName = $_SESSION['company_name'] ?? 'Công ty';
            $co = dbQueryOne("SELECT logo FROM companies WHERE id=" . (int)($_SESSION['company_id'] ?? 0));
            if ($co && !empty($co['logo'])) $avatarSrc = UPLOAD_URL . $co['logo'];
        } else {
            $displayName = $_SESSION['applicant_name'] ?? 'Ứng viên';
            $ap = dbQueryOne("SELECT avatar FROM applicants WHERE id=" . (int)($_SESSION['applicant_id'] ?? 0));
            if ($ap && !empty($ap['avatar'])) $avatarSrc = UPLOAD_URL . $ap['avatar'];
        }
        ?>
        <img src="<?= $avatarSrc ?>" alt="Avatar" class="sidebar-avatar">
        <div class="sidebar-user-info">
            <div class="fw-semibold small text-truncate"><?= htmlspecialchars($displayName) ?></div>
            <div class="text-muted" style="font-size:0.7rem"><?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <?php if ($sidebarType === 'admin'): ?>
        <div class="sidebar-section-label">TỔNG QUAN</div>
        <a href="<?= BASE_URL ?>/views/admin/dashboard.php"
           class="sidebar-link <?= $activePage === 'dashboard' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i><span>Dashboard</span>
        </a>
        <a href="<?= BASE_URL ?>/views/admin/statistics.php"
           class="sidebar-link <?= $activePage === 'statistics' ? 'active' : '' ?>">
            <i class="bi bi-bar-chart-line"></i><span>Thống kê</span>
        </a>
        <div class="sidebar-section-label">QUẢN LÝ</div>
        <a href="<?= BASE_URL ?>/views/admin/users.php"
           class="sidebar-link <?= $activePage === 'users' ? 'active' : '' ?>">
            <i class="bi bi-people"></i><span>Tài khoản</span>
        </a>
        <a href="<?= BASE_URL ?>/views/admin/companies.php"
           class="sidebar-link <?= $activePage === 'companies' ? 'active' : '' ?>">
            <i class="bi bi-building"></i><span>Doanh nghiệp</span>
        </a>
        <a href="<?= BASE_URL ?>/views/admin/applicants.php"
           class="sidebar-link <?= $activePage === 'applicants' ? 'active' : '' ?>">
            <i class="bi bi-person-badge"></i><span>Ứng viên</span>
        </a>
        <a href="<?= BASE_URL ?>/views/admin/jobs.php"
           class="sidebar-link <?= $activePage === 'jobs' ? 'active' : '' ?>">
            <i class="bi bi-briefcase"></i><span>Tin tuyển dụng</span>
        </a>

        <?php elseif ($sidebarType === 'company'): ?>
        <div class="sidebar-section-label">TỔNG QUAN</div>
        <a href="<?= BASE_URL ?>/views/company/dashboard.php"
           class="sidebar-link <?= $activePage === 'dashboard' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i><span>Dashboard</span>
        </a>
        <a href="<?= BASE_URL ?>/views/company/statistics.php"
           class="sidebar-link <?= $activePage === 'statistics' ? 'active' : '' ?>">
            <i class="bi bi-bar-chart-line"></i><span>Thống kê</span>
        </a>
        <div class="sidebar-section-label">TUYỂN DỤNG</div>
        <a href="<?= BASE_URL ?>/views/company/jobs.php"
           class="sidebar-link <?= $activePage === 'jobs' ? 'active' : '' ?>">
            <i class="bi bi-briefcase"></i><span>Tin tuyển dụng</span>
        </a>
        <a href="<?= BASE_URL ?>/views/company/job_create.php"
           class="sidebar-link <?= $activePage === 'job_create' ? 'active' : '' ?>">
            <i class="bi bi-plus-circle"></i><span>Đăng tin mới</span>
        </a>
        <a href="<?= BASE_URL ?>/views/company/applications.php"
           class="sidebar-link <?= $activePage === 'applications' ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-person"></i><span>Hồ sơ ứng tuyển</span>
        </a>
        <div class="sidebar-section-label">TÀI KHOẢN</div>
        <a href="<?= BASE_URL ?>/views/company/profile.php"
           class="sidebar-link <?= $activePage === 'profile' ? 'active' : '' ?>">
            <i class="bi bi-building-gear"></i><span>Hồ sơ công ty</span>
        </a>
        <a href="<?= BASE_URL ?>/views/company/notifications.php"
           class="sidebar-link <?= $activePage === 'notifications' ? 'active' : '' ?>">
            <i class="bi bi-bell"></i><span>Thông báo</span>
            <?php if ($unreadCount > 0): ?>
            <span class="badge bg-danger ms-auto"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
            <?php endif; ?>
        </a>

        <?php else: ?>
        <div class="sidebar-section-label">CÁ NHÂN</div>
        <a href="<?= BASE_URL ?>/views/applicant/dashboard.php"
           class="sidebar-link <?= $activePage === 'dashboard' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i><span>Dashboard</span>
        </a>
        <a href="<?= BASE_URL ?>/views/applicant/profile.php"
           class="sidebar-link <?= $activePage === 'profile' ? 'active' : '' ?>">
            <i class="bi bi-person-circle"></i><span>Hồ sơ cá nhân</span>
        </a>
        <div class="sidebar-section-label">ỨNG TUYỂN</div>
        <a href="<?= BASE_URL ?>/views/applicant/applications.php"
           class="sidebar-link <?= $activePage === 'applications' ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-text"></i><span>Đơn ứng tuyển</span>
        </a>
        <a href="<?= BASE_URL ?>/views/home/jobs.php"
           class="sidebar-link">
            <i class="bi bi-search"></i><span>Tìm việc làm</span>
        </a>
        <div class="sidebar-section-label">THÔNG BÁO</div>
        <a href="<?= BASE_URL ?>/views/applicant/notifications.php"
           class="sidebar-link <?= $activePage === 'notifications' ? 'active' : '' ?>">
            <i class="bi bi-bell"></i><span>Thông báo</span>
            <?php if ($unreadCount > 0): ?>
            <span class="badge bg-danger ms-auto"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>

        <div class="sidebar-section-label mt-2">HỆ THỐNG</div>
        <a href="<?= BASE_URL ?>/controllers/logout.php" class="sidebar-link text-danger">
            <i class="bi bi-box-arrow-right"></i><span>Đăng xuất</span>
        </a>
    </nav>
</div>

<!-- Overlay mobile -->
<div class="sidebar-overlay d-lg-none" id="sidebarOverlay"></div>
