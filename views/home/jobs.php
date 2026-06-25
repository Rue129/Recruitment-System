<?php
// views/home/jobs.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once dirname(dirname(__DIR__)) . '/config/database.php';
require_once dirname(dirname(__DIR__)) . '/models/Job.php';

$pageTitle  = 'Tìm việc làm - RecruitPro';
$filters = [
    'keyword'     => trim($_GET['keyword']     ?? ''),
    'city'        => trim($_GET['city']        ?? ''),
    'category_id' => (int)($_GET['category_id'] ?? 0),
    'salary_min'  => (int)($_GET['salary_min']  ?? 0),
    'salary_max'  => (int)($_GET['salary_max']  ?? 0),
    'job_type'    => trim($_GET['job_type']    ?? ''),
    'experience'  => trim($_GET['experience']  ?? ''),
];
foreach ($filters as $k => $v) { if ($v === 0 || $v === '') unset($filters[$k]); }

$page       = max(1, (int)($_GET['page'] ?? 1));
$result     = Job::search($filters, $page, 10);
$jobs       = $result['data'];
$categories = dbQuery("SELECT * FROM categories ORDER BY name ASC");
$cities     = dbQuery("SELECT DISTINCT city FROM jobs WHERE status='active' AND city != '' ORDER BY city ASC");

require dirname(dirname(__DIR__)) . '/includes/header.php';
?>

<main class="jobs-page">
    <!-- Page Header -->
    <div class="page-header-bar">
        <div class="container">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <h1 class="page-header-title">Tìm kiếm việc làm</h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 small">
                            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Trang chủ</a></li>
                            <li class="breadcrumb-item active">Việc làm</li>
                        </ol>
                    </nav>
                </div>
                <div class="text-end d-none d-md-block">
                    <span class="fs-5 fw-bold text-primary"><?= number_format($result['total']) ?></span>
                    <span class="text-muted ms-1">việc làm phù hợp</span>
                </div>
            </div>
        </div>
    </div>

    <div class="container my-4">
        <!-- Search bar -->
        <div class="search-bar-sticky mb-4">
            <form method="GET" class="search-bar-form">
                <div class="row g-2">
                    <div class="col-lg-4 col-md-5">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-primary"></i></span>
                            <input type="text" name="keyword" class="form-control border-start-0"
                                   placeholder="Từ khóa, tên công ty..."
                                   value="<?= htmlspecialchars($_GET['keyword'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="bi bi-geo-alt text-primary"></i></span>
                            <input type="text" name="city" class="form-control border-start-0"
                                   placeholder="Địa điểm..."
                                   value="<?= htmlspecialchars($_GET['city'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-lg-2 col-md-3">
                        <select name="category_id" class="form-select">
                            <option value="">Tất cả ngành</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= (($_GET['category_id'] ?? 0) == $cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-12">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">
                                <i class="bi bi-search me-1"></i>Tìm kiếm
                            </button>
                            <a href="<?= BASE_URL ?>/views/home/jobs.php" class="btn btn-outline-secondary">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <div class="row g-4">
            <!-- Sidebar Filters -->
            <div class="col-lg-3">
                <div class="filter-sidebar">
                    <div class="filter-header">
                        <i class="bi bi-funnel me-2"></i>Bộ lọc nâng cao
                    </div>

                    <form method="GET" id="filterForm">
                        <input type="hidden" name="keyword" value="<?= htmlspecialchars($_GET['keyword'] ?? '') ?>">
                        <input type="hidden" name="city"    value="<?= htmlspecialchars($_GET['city']    ?? '') ?>">

                        <!-- Loại hình -->
                        <div class="filter-group">
                            <div class="filter-group-title">Loại hình công việc</div>
                            <?php
                            $jobTypes = ['full-time'=>'Toàn thời gian','part-time'=>'Bán thời gian','remote'=>'Làm từ xa','internship'=>'Thực tập','contract'=>'Hợp đồng'];
                            foreach ($jobTypes as $val => $label):
                            ?>
                            <div class="form-check filter-check">
                                <input class="form-check-input" type="radio" name="job_type" id="jt_<?= $val ?>"
                                       value="<?= $val ?>" <?= (($_GET['job_type'] ?? '') === $val) ? 'checked' : '' ?>
                                       onchange="this.form.submit()">
                                <label class="form-check-label" for="jt_<?= $val ?>"><?= $label ?></label>
                            </div>
                            <?php endforeach; ?>
                            <?php if (!empty($_GET['job_type'])): ?>
                            <a href="javascript:void(0)" class="small text-danger" onclick="clearFilter('job_type')">Xóa bộ lọc</a>
                            <?php endif; ?>
                        </div>

                        <!-- Kinh nghiệm -->
                        <div class="filter-group">
                            <div class="filter-group-title">Kinh nghiệm</div>
                            <?php
                            $exps = ['no-experience'=>'Không cần kinh nghiệm','under-1'=>'Dưới 1 năm','1-3'=>'1-3 năm','3-5'=>'3-5 năm','over-5'=>'Trên 5 năm'];
                            foreach ($exps as $val => $label):
                            ?>
                            <div class="form-check filter-check">
                                <input class="form-check-input" type="radio" name="experience" id="exp_<?= $val ?>"
                                       value="<?= $val ?>" <?= (($_GET['experience'] ?? '') === $val) ? 'checked' : '' ?>
                                       onchange="this.form.submit()">
                                <label class="form-check-label" for="exp_<?= $val ?>"><?= $label ?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Mức lương -->
                        <div class="filter-group">
                            <div class="filter-group-title">Mức lương (triệu VNĐ)</div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <input type="number" name="salary_min" class="form-control form-control-sm"
                                           placeholder="Từ" min="0"
                                           value="<?= htmlspecialchars($_GET['salary_min'] ?? '') ?>">
                                </div>
                                <div class="col-6">
                                    <input type="number" name="salary_max" class="form-control form-control-sm"
                                           placeholder="Đến" min="0"
                                           value="<?= htmlspecialchars($_GET['salary_max'] ?? '') ?>">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-sm btn-outline-primary mt-2 w-100">Áp dụng</button>
                        </div>

                        <!-- Địa điểm -->
                        <div class="filter-group">
                            <div class="filter-group-title">Địa điểm phổ biến</div>
                            <?php foreach ($cities as $c): if (empty($c['city'])) continue; ?>
                            <div class="form-check filter-check">
                                <input class="form-check-input" type="radio" name="city" id="city_<?= md5($c['city']) ?>"
                                       value="<?= htmlspecialchars($c['city']) ?>"
                                       <?= (($_GET['city'] ?? '') === $c['city']) ? 'checked' : '' ?>
                                       onchange="this.form.submit()">
                                <label class="form-check-label" for="city_<?= md5($c['city']) ?>"><?= htmlspecialchars($c['city']) ?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Job List -->
            <div class="col-lg-9">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="text-muted small">
                        Hiển thị <strong><?= count($jobs) ?></strong> / <?= number_format($result['total']) ?> việc làm
                    </div>
                    <div class="active-filters">
                        <?php if (!empty($_GET['keyword'])): ?>
                        <span class="active-filter-badge">
                            Từ khóa: <?= htmlspecialchars($_GET['keyword']) ?>
                            <a href="javascript:void(0)" onclick="clearFilter('keyword')"><i class="bi bi-x"></i></a>
                        </span>
                        <?php endif; ?>
                        <?php if (!empty($_GET['city'])): ?>
                        <span class="active-filter-badge">
                            <?= htmlspecialchars($_GET['city']) ?>
                            <a href="javascript:void(0)" onclick="clearFilter('city')"><i class="bi bi-x"></i></a>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (empty($jobs)): ?>
                <div class="empty-state">
                    <i class="bi bi-search"></i>
                    <h5>Không tìm thấy việc làm</h5>
                    <p>Thử thay đổi từ khóa hoặc bộ lọc</p>
                    <a href="<?= BASE_URL ?>/views/home/jobs.php" class="btn btn-primary">Xem tất cả việc làm</a>
                </div>
                <?php else: ?>
                <div class="job-list-grid">
                    <?php foreach ($jobs as $job): ?>
                    <div class="job-list-card">
                        <?php if ($job['is_featured']): ?>
                        <div class="jlc-featured-badge"><i class="bi bi-star-fill me-1"></i>Nổi bật</div>
                        <?php endif; ?>
                        <div class="d-flex gap-3 align-items-start">
                            <div class="jlc-logo-wrap">
                                <?php if (!empty($job['company_logo'])): ?>
                                    <img src="<?= UPLOAD_URL . htmlspecialchars($job['company_logo']) ?>" alt="Logo" class="jlc-logo">
                                <?php else: ?>
                                    <div class="jlc-logo-ph"><i class="bi bi-building"></i></div>
                                <?php endif; ?>
                            </div>
                            <div class="flex-grow-1">
                                <h4 class="jlc-title">
                                    <a href="<?= BASE_URL ?>/views/home/job_detail.php?id=<?= $job['id'] ?>">
                                        <?= htmlspecialchars($job['title']) ?>
                                    </a>
                                </h4>
                                <div class="jlc-company"><?= htmlspecialchars($job['company_name']) ?></div>
                                <div class="jlc-meta mt-2 flex-wrap">
                                    <?php if (!empty($job['city'])): ?>
                                    <span><i class="bi bi-geo-alt text-primary me-1"></i><?= htmlspecialchars($job['city']) ?></span>
                                    <?php endif; ?>
                                    <span><i class="bi bi-clock text-warning me-1"></i>
                                        <?php
                                        $types = ['full-time'=>'Toàn thời gian','part-time'=>'Bán thời gian','remote'=>'Remote','internship'=>'Thực tập','contract'=>'Hợp đồng'];
                                        echo htmlspecialchars($types[$job['job_type']] ?? $job['job_type']);
                                        ?>
                                    </span>
                                    <?php if (!empty($job['category_name'])): ?>
                                    <span><i class="bi bi-tag text-info me-1"></i><?= htmlspecialchars($job['category_name']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="jlc-right text-end">
                                <div class="jlc-salary">
                                    <?php
                                    if (!empty($job['salary_text'])) echo htmlspecialchars($job['salary_text']);
                                    elseif ($job['salary_min'] && $job['salary_max'])
                                        echo number_format($job['salary_min']/1000000,0).' - '.number_format($job['salary_max']/1000000,0).' triệu';
                                    else echo 'Thỏa thuận';
                                    ?>
                                </div>
                                <?php if (!empty($job['deadline'])): ?>
                                <div class="jlc-deadline small text-muted">
                                    HSD: <?= date('d/m/Y', strtotime($job['deadline'])) ?>
                                </div>
                                <?php endif; ?>
                                <a href="<?= BASE_URL ?>/views/home/job_detail.php?id=<?= $job['id'] ?>"
                                   class="btn btn-sm btn-primary mt-2">Xem chi tiết</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Phân trang -->
                <?php if ($result['pages'] > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($result['page'] > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $result['page']-1])) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php for ($i = max(1,$result['page']-2); $i <= min($result['pages'],$result['page']+2); $i++): ?>
                        <li class="page-item <?= $i === $result['page'] ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                        </li>
                        <?php endfor; ?>
                        <?php if ($result['page'] < $result['pages']): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $result['page']+1])) ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script>
function clearFilter(name) {
    const url = new URL(window.location.href);
    url.searchParams.delete(name);
    url.searchParams.delete('page');
    window.location.href = url.toString();
}
</script>

<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>
