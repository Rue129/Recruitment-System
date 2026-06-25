<?php
// =====================================================
// config/database.php
// Kết nối CSDL MySQL + Helpers
// Hỗ trợ cả XAMPP (localhost) và Docker (biến môi trường)
// =====================================================

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
}

// Đọc từ biến môi trường (Docker) hoặc dùng giá trị mặc định (XAMPP)
define('DB_HOST',    getenv('DB_HOST') ?: 'localhost');
define('DB_USER',    getenv('DB_USER') ?: 'root');
define('DB_PASS',    getenv('DB_PASS') ?: '');
define('DB_NAME',    getenv('DB_NAME') ?: 'recruitment_system');
define('DB_CHARSET', 'utf8mb4');

// BASE_URL: tự động phát hiện môi trường
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('BASE_URL',    'http://' . $host);
define('BASE_PATH',   dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/assets/uploads/');
define('UPLOAD_URL',  BASE_URL  . '/assets/uploads/');

// --- Database connection ---
function getDB(): mysqli {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('<div style="font-family:monospace;color:red;padding:20px">
                 Kết nối DB thất bại: ' . htmlspecialchars($conn->connect_error) . '<br>
                 Vui lòng kiểm tra MySQL đang chạy và database <b>' . DB_NAME . '</b> đã được tạo.</div>');
        }
        $conn->set_charset(DB_CHARSET);
        $conn->query("SET time_zone = '+07:00'");
    }
    return $conn;
}

// --- Query helpers ---
function esc(string $val): string {
    return getDB()->real_escape_string($val);
}

function dbQuery(string $sql): array {
    $result = getDB()->query($sql);
    if (!$result) return [];
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $result->free();
    return $rows;
}

function dbQueryOne(string $sql): ?array {
    $result = getDB()->query($sql);
    if (!$result) return null;
    $row = $result->fetch_assoc();
    $result->free();
    return $row ?: null;
}

function dbExec(string $sql): bool {
    return getDB()->query($sql) !== false;
}

function dbLastId(): int {
    return (int)getDB()->insert_id;
}

function dbAffected(): int {
    return getDB()->affected_rows;
}

function dbCount(string $table, string $where = '1'): int {
    $row = dbQueryOne("SELECT COUNT(*) as cnt FROM `$table` WHERE $where");
    return $row ? (int)$row['cnt'] : 0;
}

// --- Pagination ---
function paginate(string $sql, int $page, int $limit = 10): array {
    $page   = max(1, $page);
    $offset = ($page - 1) * $limit;
    $countSql = "SELECT COUNT(*) as cnt FROM (" . $sql . ") AS _count_wrap_";
    $countRow = dbQueryOne($countSql);
    $total    = $countRow ? (int)$countRow['cnt'] : 0;
    $pages    = $total > 0 ? (int)ceil($total / $limit) : 1;
    $data     = dbQuery($sql . " LIMIT $limit OFFSET $offset");
    return compact('data', 'total', 'pages', 'page', 'limit');
}

// --- CSRF Protection ---
function csrfToken(): string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="_csrf_token" value="' . csrfToken() . '">';
}

function verifyCsrf(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $token = trim($_POST['_csrf_token'] ?? '');
    if (empty($token) || !hash_equals(csrfToken(), $token)) {
        error_log('CSRF fail: got=' . $token . ' expected=' . ($_SESSION['csrf_token'] ?? 'none'));
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:2rem;color:#721c24;background:#f8d7da;border-radius:8px;margin:2rem">
             <h2>⚠️ Phiên làm việc hết hạn</h2>
             <p>Vui lòng <a href="javascript:history.back()">quay lại</a> và thử lại.</p>
             </div>');
    }
}
