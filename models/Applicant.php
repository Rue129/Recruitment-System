<?php
// =====================================================
// models/Applicant.php  (thêm vào models/)
// =====================================================
require_once dirname(__DIR__) . '/config/database.php';

class Applicant {

    public static function findByUserId(int $userId): ?array {
        return dbQueryOne("SELECT ap.*, u.email, u.status as user_status
                           FROM applicants ap
                           LEFT JOIN users u ON ap.user_id=u.id
                           WHERE ap.user_id=$userId LIMIT 1");
    }

    public static function findById(int $id): ?array {
        return dbQueryOne("SELECT ap.*, u.email, u.status as user_status
                           FROM applicants ap
                           LEFT JOIN users u ON ap.user_id=u.id
                           WHERE ap.id=$id LIMIT 1");
    }

    public static function createProfile(array $data): int {
        $userId   = (int)$data['user_id'];
        $fullName = esc($data['full_name']);
        $phone    = esc($data['phone']    ?? '');
        $gender   = esc($data['gender']   ?? 'other');
        $birthday = !empty($data['birthday']) ? "'" . esc($data['birthday']) . "'" : 'NULL';
        $address  = esc($data['address']  ?? '');
        $city     = esc($data['city']     ?? '');

        dbExec("INSERT INTO applicants (user_id,full_name,phone,gender,birthday,address,city)
                VALUES ($userId,'$fullName','$phone','$gender',$birthday,'$address','$city')");
        return dbLastId();
    }

    public static function updateProfile(int $id, array $data): bool {
        $fullName       = esc($data['full_name']        ?? '');
        $phone          = esc($data['phone']            ?? '');
        $gender         = esc($data['gender']           ?? 'other');
        $birthday       = !empty($data['birthday']) ? "'" . esc($data['birthday']) . "'" : 'NULL';
        $address        = esc($data['address']          ?? '');
        $city           = esc($data['city']             ?? '');
        $summary        = esc($data['summary']          ?? '');
        $experience     = esc($data['experience']       ?? '');
        $education      = esc($data['education']        ?? '');
        $skills         = esc($data['skills']           ?? '');
        $desireSalary   = !empty($data['desire_salary']) ? (int)$data['desire_salary'] : 'NULL';
        $desirePosition = esc($data['desire_position']  ?? '');
        $desireCity     = esc($data['desire_city']      ?? '');

        return dbExec("UPDATE applicants SET
                       full_name='$fullName',phone='$phone',gender='$gender',birthday=$birthday,
                       address='$address',city='$city',summary='$summary',experience='$experience',
                       education='$education',skills='$skills',desire_salary=$desireSalary,
                       desire_position='$desirePosition',desire_city='$desireCity'
                       WHERE id=$id");
    }

    public static function updateAvatar(int $id, string $avatar): bool {
        $avatar = esc($avatar);
        return dbExec("UPDATE applicants SET avatar='$avatar' WHERE id=$id");
    }

    public static function updateCV(int $id, string $cvFile): bool {
        $cvFile = esc($cvFile);
        return dbExec("UPDATE applicants SET cv_file='$cvFile' WHERE id=$id");
    }

    public static function getAll(int $page = 1, int $limit = 20, string $search = '', string $city = ''): array {
        $where = "1=1";
        if ($search !== '') {
            $s = esc($search);
            $where .= " AND (ap.full_name LIKE '%$s%' OR u.email LIKE '%$s%' OR ap.skills LIKE '%$s%')";
        }
        if ($city !== '') {
            $c = esc($city);
            $where .= " AND ap.city LIKE '%$c%'";
        }
        return paginate("SELECT ap.*, u.email, u.status as user_status
                         FROM applicants ap
                         LEFT JOIN users u ON ap.user_id=u.id
                         WHERE $where ORDER BY ap.created_at DESC", $page, $limit);
    }
}
