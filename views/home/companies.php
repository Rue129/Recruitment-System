<?php
// views/home/companies.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';

$pageTitle  = 'Doanh nghiệp - RecruitPro';
$search     = trim($_GET['search'] ?? '');
$city       = trim($_GET['city']   ?? '');
$catId      = (int)($_GET['category_id'] ?? 0);
$page       = max(1, (int)($_GET['page']  ?? 1));
$limit      = 12;
$offset     = ($page-1) * $limit;

$where = "c.status='approved'";
if ($search !== '') { $s = esc($search); $where .= " AND c.name LIKE '%$s%'"; }
if ($city   !== '') { $ci = esc($city);  $where .= " AND c.city LIKE '%$ci%'"; }
if ($catId  > 0)    { $where .= " AND c.category_id=$catId"; }

$total    = dbQueryOne("SELECT COUNT(*) as cnt FROM companies c WHERE $where")['cnt'] ?? 0;
$pages    = (int)ceil($total / $limit);
$companies = dbQuery("SELECT c.*, cat.name as category_name,
                      (SELECT COUNT(*) FROM jobs j WHERE j.company_id=c.id AND j.status='active') as job_count
                      FROM companies c
                      LEFT JOIN categories cat ON c.category_id=cat.id
                      WHERE $where ORDER BY c.created_at DESC LIMIT $limit OFFSET $offset");
$categories = dbQuery("SELECT * FROM categories ORDER BY name ASC");
$cities  = dbQuery("SELECT DISTINCT city FROM companies WHERE status='approved' AND city != '' ORDER BY city ASC");

require dirname(dirname(__DIR__)) . '/includes/header.php';
?>

<main>
    <div class="page-header-bar">
        <div class="container">
            <h1 class="page-header-title">Doanh nghiệp hàng đầu</h1>
            <p class="text-muted mb-0">Khám phá <?= number_format($total) ?>+ doanh nghiệp đang tuyển dụng</p>
        </div>
    </div>

    <div class="container my-4">
        <!-- Search Bar -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-3">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-lg-4 col-md-5">
                        <input type="text" name="search" class="form-control" placeholder="Tên công ty..."
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-lg-3 col-md-4">
                        <select name="category_id" class="form-select">
                            <option value="">Tất cả ngành</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $catId == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-3">
                        <select name="city" class="form-select">
                            <option value="">Tất cả tỉnh/thành</option>
                            <?php foreach ($cities as $ci): ?>
                            <option value="<?= htmlspecialchars($ci['city']) ?>" <?= $city === $ci['city'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ci['city']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-search me-1"></i>Tìm kiếm</button>
                        <a href="<?= BASE_URL ?>/views/home/companies.php" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                    </div>
                </form>
            </div>
        </div>

        <?php if (empty($companies)): ?>
        <div class="empty-state">
            <i class="bi bi-building-x"></i>
            <h5>Không tìm thấy doanh nghiệp</h5>
            <p>Thử thay đổi từ khóa tìm kiếm</p>
        </div>
        <?php else: ?>
        <div class="row g-4">
            <?php foreach ($companies as $co): ?>
            <div class="col-lg-3 col-md-4 col-sm-6">
                <a href="<?= BASE_URL ?>/views/home/company_detail.php?id=<?= $co['id'] ?>" class="company-card d-block text-decoration-none">
                    <div class="company-card-logo">
                        <?php if (!empty($co['logo'])): ?>
                            <img src="<?= UPLOAD_URL . htmlspecialchars($co['logo']) ?>" alt="<?= htmlspecialchars($co['name']) ?>">
                        <?php else: ?>
                            <div class="co-logo-ph"><i class="bi bi-building fs-2"></i></div>
                        <?php endif; ?>
                    </div>
                    <div class="company-card-body">
                        <h5 class="company-card-name"><?= htmlspecialchars($co['name']) ?></h5>
                        <?php if (!empty($co['category_name'])): ?>
                        <p class="company-card-city small text-muted"><i class="bi bi-tag me-1"></i><?= htmlspecialchars($co['category_name']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($co['city'])): ?>
                        <p class="company-card-city small"><i class="bi bi-geo-alt me-1 text-primary"></i><?= htmlspecialchars($co['city']) ?></p>
                        <?php endif; ?>
                        <span class="company-card-jobs-badge">
                            <i class="bi bi-briefcase me-1"></i><?= $co['job_count'] ?> việc làm
                        </span>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($pages > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page'=>$i])) ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
