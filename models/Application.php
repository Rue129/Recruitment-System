<?php
// =====================================================
// models/Application.php
// =====================================================
require_once dirname(__DIR__) . '/config/database.php';

class Application {

    public static function findById(int $id): ?array {
        return dbQueryOne("SELECT a.*, j.title as job_title, j.city as job_city,
                           j.salary_min, j.salary_max, j.salary_text, j.job_type,
                           c.name as company_name, c.logo as company_logo,
                           ap.full_name as applicant_name, ap.phone as applicant_phone,
                           ap.avatar as applicant_avatar, ap.cv_file as applicant_cv,
                           u.email as applicant_email
                           FROM applications a
                           LEFT JOIN jobs j       ON a.job_id=j.id
                           LEFT JOIN companies c  ON j.company_id=c.id
                           LEFT JOIN applicants ap ON a.applicant_id=ap.id
                           LEFT JOIN users u       ON ap.user_id=u.id
                           WHERE a.id=$id LIMIT 1");
    }

    public static function findByJobAndApplicant(int $jobId, int $applicantId): ?array {
        return dbQueryOne("SELECT * FROM applications WHERE job_id=$jobId AND applicant_id=$applicantId LIMIT 1");
    }

    public static function create(array $data): int {
        $jobId       = (int)$data['job_id'];
        $applicantId = (int)$data['applicant_id'];
        $cover       = esc($data['cover_letter'] ?? '');
        $cvFile      = esc($data['cv_file']      ?? '');

        dbExec("INSERT INTO applications (job_id,applicant_id,cover_letter,cv_file)
                VALUES ($jobId,$applicantId,'$cover','$cvFile')");
        return dbLastId();
    }

    public static function updateStatus(int $id, string $status, string $note = ''): bool {
        $status = esc($status);
        $note   = esc($note);
        return dbExec("UPDATE applications SET status='$status',note='$note' WHERE id=$id");
    }

    public static function getByApplicant(int $applicantId, int $page = 1, int $limit = 10): array {
        return paginate("SELECT a.*, j.title as job_title, j.city as job_city,
                         j.salary_min, j.salary_max, j.salary_text, j.deadline,
                         c.name as company_name, c.logo as company_logo
                         FROM applications a
                         LEFT JOIN jobs j      ON a.job_id=j.id
                         LEFT JOIN companies c ON j.company_id=c.id
                         WHERE a.applicant_id=$applicantId
                         ORDER BY a.created_at DESC", $page, $limit);
    }

    public static function getByJob(int $jobId, int $page = 1, int $limit = 10, string $status = ''): array {
        $where = "a.job_id=$jobId";
        if ($status !== '') {
            $st = esc($status);
            $where .= " AND a.status='$st'";
        }
        return paginate("SELECT a.*, ap.full_name, ap.phone, ap.avatar, ap.cv_file as applicant_cv,
                         ap.skills, ap.experience as exp_text,
                         u.email
                         FROM applications a
                         LEFT JOIN applicants ap ON a.applicant_id=ap.id
                         LEFT JOIN users u        ON ap.user_id=u.id
                         WHERE $where
                         ORDER BY a.created_at DESC", $page, $limit);
    }

    public static function getByCompany(int $companyId, int $page = 1, int $limit = 10, string $status = '', string $search = ''): array {
        $where = "j.company_id=$companyId";
        if ($status !== '') {
            $st    = esc($status);
            $where .= " AND a.status='$st'";
        }
        if ($search !== '') {
            $s     = esc($search);
            $where .= " AND (ap.full_name LIKE '%$s%' OR u.email LIKE '%$s%')";
        }
        return paginate("SELECT a.*, 
                        j.title as job_title, 
                        j.city as job_city,
                        ap.full_name, 
                        ap.phone, 
                        ap.avatar, 
                        ap.cv_file as applicant_cv, /* ALIAS ADDED HERE */
                        ap.skills,
                        u.email
                 FROM applications a
                 LEFT JOIN jobs j        ON a.job_id=j.id
                 LEFT JOIN applicants ap ON a.applicant_id=ap.id
                 LEFT JOIN users u       ON ap.user_id=u.id
                 WHERE $where
                 ORDER BY a.created_at DESC", $page, $limit);
    }

    public static function countByStatus(int $companyId = 0): array {
        if ($companyId > 0) {
            $rows = dbQuery("SELECT a.status, COUNT(*) as cnt
                             FROM applications a
                             INNER JOIN jobs j ON a.job_id = j.id
                             WHERE j.company_id = $companyId
                             GROUP BY a.status");
        } else {
            $rows = dbQuery("SELECT status, COUNT(*) as cnt FROM applications GROUP BY status");
        }
        $result = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
        foreach ($rows as $r) {
            if (isset($result[$r['status']])) {
                $result[$r['status']] = (int)$r['cnt'];
            }
        }
        return $result;
    }

    public static function countTotal(): int {
        return dbCount('applications');
    }

    public static function getMonthlyStats(int $months = 6, int $companyId = 0): array {
        if ($companyId > 0) {
            return dbQuery("SELECT DATE_FORMAT(a.created_at,'%Y-%m') as month, COUNT(*) as cnt
                            FROM applications a
                            INNER JOIN jobs j ON a.job_id = j.id
                            WHERE j.company_id = $companyId
                            AND a.created_at >= DATE_SUB(NOW(), INTERVAL $months MONTH)
                            GROUP BY month ORDER BY month ASC");
        }
        return dbQuery("SELECT DATE_FORMAT(created_at,'%Y-%m') as month, COUNT(*) as cnt
                        FROM applications
                        WHERE created_at >= DATE_SUB(NOW(), INTERVAL $months MONTH)
                        GROUP BY month ORDER BY month ASC");
    }

    public static function hasApplied(int $jobId, int $applicantId): bool {
        return self::findByJobAndApplicant($jobId, $applicantId) !== null;
    }
}
