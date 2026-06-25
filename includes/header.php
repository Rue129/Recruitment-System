<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(__DIR__) . '/config/database.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$userRole    = $_SESSION['user_role']  ?? '';
$userId      = (int)($_SESSION['user_id']   ?? 0);

// Đếm thông báo chưa đọc
$unreadCount = 0;
if ($userId > 0) {
    $nb = dbQueryOne("SELECT COUNT(*) as cnt FROM notifications WHERE user_id=$userId AND is_read=0");
    $unreadCount = $nb ? (int)$nb['cnt'] : 0;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'RecruitPro - Hệ thống tuyển dụng') ?></title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
    <?php if (isset($extraCss)) echo $extraCss; ?>
</head>
<body>

<!-- ===== NAVBAR ===== -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top" id="mainNav">
    <div class="container">
        <!-- Logo -->
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/index.php">
            <div class="brand-icon">
                <i class="bi bi-briefcase-fill"></i>
            </div>
            <span class="brand-text">Recruit<span class="brand-highlight">Pro</span></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMenu">
            <!-- Nav links giữa -->
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/index.php">
                        <i class="bi bi-house me-1"></i>Trang chủ
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'jobs.php' ? 'active' : '' ?>"
                       href="<?= BASE_URL ?>/views/home/jobs.php">
                        <i class="bi bi-search me-1"></i>Việc làm
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-grid me-1"></i>Ngành nghề
                    </a>
                    <ul class="dropdown-menu dropdown-menu-animated">
                        <?php
                        static $navCats = null;
                        if ($navCats === null) {
                            $navCats = dbQuery("SELECT * FROM categories ORDER BY name ASC");
                        }
                        foreach ($navCats as $cat):
                        ?>
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>/views/home/jobs.php?category_id=<?= $cat['id'] ?>">
                                <i class="bi <?= htmlspecialchars($cat['icon']) ?> me-2 text-primary"></i>
                                <?= htmlspecialchars($cat['name']) ?>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/views/home/companies.php">
                        <i class="bi bi-building me-1"></i>Doanh nghiệp
                    </a>
                </li>
            </ul>

            <!-- Nav phải -->
            <ul class="navbar-nav align-items-center gap-2">
                <?php if ($userId > 0): ?>
                    <!-- Thông báo -->
                    <li class="nav-item">
                        <?php
                        $notifLink = '#';
                        if ($userRole === 'applicant') $notifLink = BASE_URL . '/views/applicant/notifications.php';
                        elseif ($userRole === 'company')  $notifLink = BASE_URL . '/views/company/notifications.php';
                        elseif ($userRole === 'admin')    $notifLink = BASE_URL . '/views/admin/notifications.php';
                        ?>
                        <a class="nav-link position-relative" href="<?= $notifLink ?>">
                            <i class="bi bi-bell fs-5"></i>
                            <?php if ($unreadCount > 0): ?>
                            <span class="badge bg-danger position-absolute top-0 start-100 translate-middle badge-sm">
                                <?= $unreadCount > 9 ? '9+' : $unreadCount ?>
                            </span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <!-- User menu -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
                            <?php
                            $avatarSrc = BASE_URL . '/assets/images/default-avatar.png';
                            if ($userRole === 'applicant' && !empty($_SESSION['applicant_id'])) {
                                $ap = dbQueryOne("SELECT avatar FROM applicants WHERE id=" . (int)$_SESSION['applicant_id']);
                                if ($ap && !empty($ap['avatar'])) $avatarSrc = UPLOAD_URL . $ap['avatar'];
                            } elseif ($userRole === 'company' && !empty($_SESSION['company_id'])) {
                                $co = dbQueryOne("SELECT logo FROM companies WHERE id=" . (int)$_SESSION['company_id']);
                                if ($co && !empty($co['logo'])) $avatarSrc = UPLOAD_URL . $co['logo'];
                            }
                            ?>
                            <img src="<?= $avatarSrc ?>" alt="Avatar" class="rounded-circle nav-avatar">
                            <span class="d-none d-lg-inline">
                                <?= htmlspecialchars($_SESSION['applicant_name'] ?? $_SESSION['company_name'] ?? 'Admin') ?>
                            </span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-animated">
                            <?php if ($userRole === 'admin'): ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/views/admin/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                            <?php elseif ($userRole === 'company'): ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/views/company/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/views/company/profile.php"><i class="bi bi-building me-2"></i>Hồ sơ công ty</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/views/company/jobs.php"><i class="bi bi-list-ul me-2"></i>Quản lý tin</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/views/applicant/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/views/applicant/profile.php"><i class="bi bi-person me-2"></i>Hồ sơ cá nhân</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/views/applicant/applications.php"><i class="bi bi-file-text me-2"></i>Đơn ứng tuyển</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/controllers/logout.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>Đăng xuất
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm px-3" href="<?= BASE_URL ?>/views/auth/login.php">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Đăng nhập
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-warning btn-sm px-3 fw-semibold" href="<?= BASE_URL ?>/views/auth/register.php">
                            <i class="bi bi-person-plus me-1"></i>Đăng ký
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Flash Messages -->
<?php if (!empty($_SESSION['success'])): ?>
<div class="alert alert-success alert-dismissible fade show alert-floating" role="alert">
    <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($_SESSION['success']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['success']); ?>
<?php endif; ?>

<?php if (!empty($_SESSION['error'])): ?>
<div class="alert alert-danger alert-dismissible fade show alert-floating" role="alert">
    <i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($_SESSION['error']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['error']); ?>
<?php endif; ?>

<?php if (!empty($_SESSION['errors'])): ?>
<div class="alert alert-warning alert-dismissible fade show alert-floating" role="alert">
    <i class="bi bi-exclamation-triangle me-2"></i>
    <ul class="mb-0 ps-3">
        <?php foreach ($_SESSION['errors'] as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php unset($_SESSION['errors']); ?>
<?php endif; ?>
