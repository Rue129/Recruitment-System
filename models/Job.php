<?php
// =====================================================
// models/Job.php
// =====================================================
require_once dirname(__DIR__) . '/config/database.php';

class Job {

    public static function findById(int $id): ?array {
        return dbQueryOne("SELECT j.*, c.name as company_name, c.logo as company_logo,
                           c.id as company_id, c.city as company_city, c.address as company_address,
                           c.website, c.description as company_desc, c.size,
                           cat.name as category_name
                           FROM jobs j
                           LEFT JOIN companies c  ON j.company_id=c.id
                           LEFT JOIN categories cat ON j.category_id=cat.id
                           WHERE j.id=$id LIMIT 1");
    }

    public static function findBySlug(string $slug): ?array {
        $slug = esc($slug);
        return dbQueryOne("SELECT j.*, c.name as company_name, c.logo as company_logo,
                           c.id as company_id, c.city as company_city, c.address as company_address,
                           c.website, c.description as company_desc, c.size,
                           cat.name as category_name
                           FROM jobs j
                           LEFT JOIN companies c  ON j.company_id=c.id
                           LEFT JOIN categories cat ON j.category_id=cat.id
                           WHERE j.slug='$slug' LIMIT 1");
    }

    public static function search(array $filters = [], int $page = 1, int $limit = 10): array {
        $where = "j.status='active'";

        if (!empty($filters['keyword'])) {
            $kw    = esc($filters['keyword']);
            $where .= " AND (j.title LIKE '%$kw%' OR c.name LIKE '%$kw%' OR j.position LIKE '%$kw%')";
        }
        if (!empty($filters['city'])) {
            $city  = esc($filters['city']);
            $where .= " AND j.city LIKE '%$city%'";
        }
        if (!empty($filters['category_id'])) {
            $catId = (int)$filters['category_id'];
            $where .= " AND j.category_id=$catId";
        }
        if (!empty($filters['salary_min'])) {
            $smin  = (int)$filters['salary_min'];
            $where .= " AND (j.salary_max IS NULL OR j.salary_max >= $smin)";
        }
        if (!empty($filters['salary_max'])) {
            $smax  = (int)$filters['salary_max'];
            $where .= " AND (j.salary_min IS NULL OR j.salary_min <= $smax)";
        }
        if (!empty($filters['job_type'])) {
            $jt    = esc($filters['job_type']);
            $where .= " AND j.job_type='$jt'";
        }
        if (!empty($filters['experience'])) {
            $exp   = esc($filters['experience']);
            $where .= " AND j.experience='$exp'";
        }

        $order = "j.is_featured DESC, j.created_at DESC";

        return paginate("SELECT j.*, c.name as company_name, c.logo as company_logo, c.city as company_city,
                         cat.name as category_name
                         FROM jobs j
                         LEFT JOIN companies c  ON j.company_id=c.id
                         LEFT JOIN categories cat ON j.category_id=cat.id
                         WHERE $where ORDER BY $order", $page, $limit);
    }

    public static function getByCompany(int $companyId, int $page = 1, int $limit = 10, string $status = ''): array {
        $where = "j.company_id=$companyId";
        if ($status !== '') {
            $st    = esc($status);
            $where .= " AND j.status='$st'";
        }
        return paginate("SELECT j.*, cat.name as category_name,
                         (SELECT COUNT(*) FROM applications WHERE job_id=j.id) as applicant_count
                         FROM jobs j
                         LEFT JOIN categories cat ON j.category_id=cat.id
                         WHERE $where ORDER BY j.created_at DESC", $page, $limit);
    }

    public static function getFeatured(int $limit = 6): array {
        return dbQuery("SELECT j.*, c.name as company_name, c.logo as company_logo, c.city as company_city,
                        cat.name as category_name
                        FROM jobs j
                        LEFT JOIN companies c  ON j.company_id=c.id
                        LEFT JOIN categories cat ON j.category_id=cat.id
                        WHERE j.status='active' AND j.is_featured=1
                        ORDER BY j.created_at DESC LIMIT $limit");
    }

    public static function getLatest(int $limit = 8): array {
        return dbQuery("SELECT j.*, c.name as company_name, c.logo as company_logo, c.city as company_city
                        FROM jobs j
                        LEFT JOIN companies c ON j.company_id=c.id
                        WHERE j.status='active'
                        ORDER BY j.created_at DESC LIMIT $limit");
    }

    public static function create(array $data): int {
        $companyId  = (int)$data['company_id'];
        $categoryId = (int)($data['category_id'] ?? 0);
        $title      = esc($data['title']);
        $slug       = esc(self::makeSlug($data['title']));
        $desc       = esc($data['description']  ?? '');
        $req        = esc($data['requirements'] ?? '');
        $ben        = esc($data['benefits']     ?? '');
        $position   = esc($data['position']     ?? '');
        $jobType    = esc($data['job_type']     ?? 'full-time');
        $experience = esc($data['experience']   ?? '');
        $salMin     = !empty($data['salary_min']) ? (int)$data['salary_min'] : 'NULL';
        $salMax     = !empty($data['salary_max']) ? (int)$data['salary_max'] : 'NULL';
        $salText    = esc($data['salary_text']  ?? '');
        $city       = esc($data['city']         ?? '');
        $address    = esc($data['address']      ?? '');
        $quantity   = (int)($data['quantity']   ?? 1);
        $deadline   = !empty($data['deadline'])  ? "'" . esc($data['deadline']) . "'" : 'NULL';
        $status     = esc($data['status']       ?? 'active');
        $featured   = (int)($data['is_featured'] ?? 0);
        $catVal     = $categoryId > 0 ? $categoryId : 'NULL';

        dbExec("INSERT INTO jobs
                (company_id,category_id,title,slug,description,requirements,benefits,position,
                 job_type,experience,salary_min,salary_max,salary_text,city,address,quantity,deadline,status,is_featured)
                VALUES ($companyId,$catVal,'$title','$slug','$desc','$req','$ben','$position',
                        '$jobType','$experience',$salMin,$salMax,'$salText','$city','$address',
                        $quantity,$deadline,'$status',$featured)");
        return dbLastId();
    }

    public static function update(int $id, array $data): bool {
        $categoryId = (int)($data['category_id'] ?? 0);
        $title      = esc($data['title']);
        $desc       = esc($data['description']  ?? '');
        $req        = esc($data['requirements'] ?? '');
        $ben        = esc($data['benefits']     ?? '');
        $position   = esc($data['position']     ?? '');
        $jobType    = esc($data['job_type']     ?? 'full-time');
        $experience = esc($data['experience']   ?? '');
        $salMin     = !empty($data['salary_min']) ? (int)$data['salary_min'] : 'NULL';
        $salMax     = !empty($data['salary_max']) ? (int)$data['salary_max'] : 'NULL';
        $salText    = esc($data['salary_text']  ?? '');
        $city       = esc($data['city']         ?? '');
        $address    = esc($data['address']      ?? '');
        $quantity   = (int)($data['quantity']   ?? 1);
        $deadline   = !empty($data['deadline'])  ? "'" . esc($data['deadline']) . "'" : 'NULL';
        $status     = esc($data['status']       ?? 'active');
        $featured   = (int)($data['is_featured'] ?? 0);
        $catVal     = $categoryId > 0 ? $categoryId : 'NULL';

        return dbExec("UPDATE jobs SET category_id=$catVal,title='$title',description='$desc',
                       requirements='$req',benefits='$ben',position='$position',job_type='$jobType',
                       experience='$experience',salary_min=$salMin,salary_max=$salMax,
                       salary_text='$salText',city='$city',address='$address',quantity=$quantity,
                       deadline=$deadline,status='$status',is_featured=$featured
                       WHERE id=$id");
    }

    public static function delete(int $id): bool {
        return dbExec("DELETE FROM jobs WHERE id=$id");
    }

    public static function incrementViews(int $id): void {
        dbExec("UPDATE jobs SET views=views+1 WHERE id=$id");
    }

    public static function makeSlug(string $title): string {
        $slug = mb_strtolower($title, 'UTF-8');
        $map  = ['à'=>'a','á'=>'a','ả'=>'a','ã'=>'a','ạ'=>'a','ă'=>'a','ắ'=>'a','ặ'=>'a','ằ'=>'a','ẳ'=>'a','ẵ'=>'a',
                 'â'=>'a','ấ'=>'a','ầ'=>'a','ẩ'=>'a','ẫ'=>'a','ậ'=>'a',
                 'è'=>'e','é'=>'e','ẻ'=>'e','ẽ'=>'e','ẹ'=>'e','ê'=>'e','ế'=>'e','ề'=>'e','ể'=>'e','ễ'=>'e','ệ'=>'e',
                 'ì'=>'i','í'=>'i','ỉ'=>'i','ĩ'=>'i','ị'=>'i',
                 'ò'=>'o','ó'=>'o','ỏ'=>'o','õ'=>'o','ọ'=>'o','ô'=>'o','ố'=>'o','ồ'=>'o','ổ'=>'o','ỗ'=>'o','ộ'=>'o',
                 'ơ'=>'o','ớ'=>'o','ờ'=>'o','ở'=>'o','ỡ'=>'o','ợ'=>'o',
                 'ù'=>'u','ú'=>'u','ủ'=>'u','ũ'=>'u','ụ'=>'u','ư'=>'u','ứ'=>'u','ừ'=>'u','ử'=>'u','ữ'=>'u','ự'=>'u',
                 'ỳ'=>'y','ý'=>'y','ỷ'=>'y','ỹ'=>'y','ỵ'=>'y','đ'=>'d',' '=>'-'];
        $slug = strtr($slug, $map);
        $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');
        // Dùng timestamp ngắn + random 3 ký tự để tránh trùng slug
        $suffix = base_convert(time(), 10, 36) . substr(md5(microtime()), 0, 3);
        return substr($slug, 0, 80) . '-' . $suffix;
    }

    public static function countAll(string $status = 'active'): int {
        $st = esc($status);
        return dbCount('jobs', "status='$st'");
    }

    public static function getAdminAll(int $page = 1, int $limit = 15, string $search = '', string $status = ''): array {
        $where = "1=1";
        if ($search !== '') {
            $s = esc($search);
            $where .= " AND (j.title LIKE '%$s%' OR c.name LIKE '%$s%')";
        }
        if ($status !== '') {
            $st = esc($status);
            $where .= " AND j.status='$st'";
        }
        return paginate("SELECT j.*, c.name as company_name, cat.name as category_name,
                         (SELECT COUNT(*) FROM applications WHERE job_id=j.id) as applicant_count
                         FROM jobs j
                         LEFT JOIN companies c ON j.company_id=c.id
                         LEFT JOIN categories cat ON j.category_id=cat.id
                         WHERE $where ORDER BY j.created_at DESC", $page, $limit);
    }
}
