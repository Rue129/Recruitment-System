<?php
// =====================================================
// models/User.php
// =====================================================
require_once dirname(__DIR__) . '/config/database.php';

class User {

    public static function findByEmail(string $email): ?array {
        $email = esc($email);
        return dbQueryOne("SELECT * FROM users WHERE email='$email' LIMIT 1");
    }

    public static function findById(int $id): ?array {
        return dbQueryOne("SELECT * FROM users WHERE id=$id LIMIT 1");
    }

    public static function create(string $email, string $password, string $role): int {
        $email    = esc($email);
        $hash     = password_hash($password, PASSWORD_BCRYPT);
        $hash     = esc($hash);
        $role     = esc($role);
        dbExec("INSERT INTO users (email,password,role) VALUES ('$email','$hash','$role')");
        return dbLastId();
    }

    public static function updatePassword(int $id, string $newPassword): bool {
        $hash = esc(password_hash($newPassword, PASSWORD_BCRYPT));
        return dbExec("UPDATE users SET password='$hash' WHERE id=$id");
    }

    public static function setStatus(int $id, string $status): bool {
        $status = esc($status);
        return dbExec("UPDATE users SET status='$status' WHERE id=$id");
    }

    public static function getAll(int $page = 1, int $limit = 20, string $search = '', string $role = ''): array {
        $where = "1=1";
        if ($search !== '') {
            $s     = esc($search);
            $where .= " AND email LIKE '%$s%'";
        }
        if ($role !== '') {
            $r     = esc($role);
            $where .= " AND role='$r'";
        }
        return paginate("SELECT * FROM users WHERE $where ORDER BY created_at DESC", $page, $limit);
    }

    public static function countByRole(): array {
        $rows = dbQuery("SELECT role, COUNT(*) as cnt FROM users GROUP BY role");
        $result = ['admin' => 0, 'company' => 0, 'applicant' => 0];
        foreach ($rows as $r) {
            $result[$r['role']] = (int)$r['cnt'];
        }
        return $result;
    }

    public static function emailExists(string $email): bool {
        return self::findByEmail($email) !== null;
    }

    public static function getRegistrationStats(int $months = 6): array {
        $rows = dbQuery("SELECT DATE_FORMAT(created_at,'%Y-%m') as month, COUNT(*) as cnt
                         FROM users
                         WHERE created_at >= DATE_SUB(NOW(), INTERVAL $months MONTH)
                         GROUP BY month ORDER BY month ASC");
        return $rows;
    }
}
