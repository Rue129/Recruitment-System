<?php
// =====================================================
// models/Company.php
// =====================================================
require_once dirname(__DIR__) . '/config/database.php';

class Company {

    public static function findByUserId(int $userId): ?array {
        return dbQueryOne("SELECT c.*, cat.name as category_name
                           FROM companies c
                           LEFT JOIN categories cat ON c.category_id=cat.id
                           WHERE c.user_id=$userId LIMIT 1");
    }

    public static function findById(int $id): ?array {
        return dbQueryOne("SELECT c.*, cat.name as category_name, u.email, u.status as user_status
                           FROM companies c
                           LEFT JOIN categories cat ON c.category_id=cat.id
                           LEFT JOIN users u ON c.user_id=u.id
                           WHERE c.id=$id LIMIT 1");
    }

    public static function findBySlug(string $slug): ?array {
        $slug = esc($slug);
        return dbQueryOne("SELECT c.*, cat.name as category_name
                           FROM companies c
                           LEFT JOIN categories cat ON c.category_id=cat.id
                           WHERE c.slug='$slug' LIMIT 1");
    }

    public static function createProfile(array $data): int {
        $userId      = (int)$data['user_id'];
        $name        = esc($data['name']);
        $slug        = esc(self::makeSlug($data['name']));
        $website     = esc($data['website']    ?? '');
        $phone       = esc($data['phone']       ?? '');
        $email       = esc($data['email']       ?? '');
        $address     = esc($data['address']     ?? '');
        $city        = esc($data['city']        ?? '');
        $size        = esc($data['size']        ?? '');
        $categoryId  = (int)($data['category_id'] ?? 0);
        $description = esc($data['description'] ?? '');
        $founded     = (int)($data['founded_year'] ?? 0);

        $catVal  = $categoryId  > 0 ? $categoryId  : 'NULL';
        $foundedVal = $founded  > 0 ? $founded      : 'NULL';

        dbExec("INSERT INTO companies (user_id,name,slug,website,phone,email,address,city,size,category_id,description,founded_year)
                VALUES ($userId,'$name','$slug','$website','$phone','$email','$address','$city','$size',$catVal,'$description',$foundedVal)");
        return dbLastId();
    }

    public static function updateProfile(int $id, array $data): bool {
        $name        = esc($data['name']        ?? '');
        $website     = esc($data['website']     ?? '');
        $phone       = esc($data['phone']       ?? '');
        $email       = esc($data['email']       ?? '');
        $address     = esc($data['address']     ?? '');
        $city        = esc($data['city']        ?? '');
        $size        = esc($data['size']        ?? '');
        $categoryId  = (int)($data['category_id'] ?? 0);
        $description = esc($data['description'] ?? '');
        $founded     = (int)($data['founded_year'] ?? 0);

        $catVal    = $categoryId > 0 ? $categoryId : 'NULL';
        $foundedVal = $founded   > 0 ? $founded     : 'NULL';

        return dbExec("UPDATE companies SET name='$name',website='$website',phone='$phone',
                       email='$email',address='$address',city='$city',size='$size',
                       category_id=$catVal,description='$description',founded_year=$foundedVal
                       WHERE id=$id");
    }

    public static function updateLogo(int $id, string $logo): bool {
        $logo = esc($logo);
        return dbExec("UPDATE companies SET logo='$logo' WHERE id=$id");
    }

    public static function updateStatus(int $id, string $status): bool {
        $status = esc($status);
        return dbExec("UPDATE companies SET status='$status' WHERE id=$id");
    }

    public static function getAll(int $page = 1, int $limit = 20, string $search = '', string $status = ''): array {
        $where = "1=1";
        if ($search !== '') {
            $s     = esc($search);
            $where .= " AND (c.name LIKE '%$s%' OR c.city LIKE '%$s%')";
        }
        if ($status !== '') {
            $st    = esc($status);
            $where .= " AND c.status='$st'";
        }
        return paginate("SELECT c.*, u.email as account_email, u.status as user_status, cat.name as category_name
                         FROM companies c
                         LEFT JOIN users u ON c.user_id=u.id
                         LEFT JOIN categories cat ON c.category_id=cat.id
                         WHERE $where 
                         ORDER BY c.created_at DESC", $page, $limit);
    }

    public static function getFeatured(int $limit = 8): array {
        return dbQuery("SELECT c.* FROM companies c
                        WHERE c.status='approved'
                        ORDER BY c.created_at DESC LIMIT $limit");
    }

    public static function makeSlug(string $name): string {
        $slug = mb_strtolower($name, 'UTF-8');
        $slug = str_replace(
            ['à','á','ả','ã','ạ','ă','ắ','ặ','ằ','ẳ','ẵ','â','ấ','ầ','ẩ','ẫ','ậ',
             'è','é','ẻ','ẽ','ẹ','ê','ế','ề','ể','ễ','ệ',
             'ì','í','ỉ','ĩ','ị',
             'ò','ó','ỏ','õ','ọ','ô','ố','ồ','ổ','ỗ','ộ','ơ','ớ','ờ','ở','ỡ','ợ',
             'ù','ú','ủ','ũ','ụ','ư','ứ','ừ','ử','ữ','ự',
             'ỳ','ý','ỷ','ỹ','ỵ','đ',' '],
            ['a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a',
             'e','e','e','e','e','e','e','e','e','e','e',
             'i','i','i','i','i',
             'o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o',
             'u','u','u','u','u','u','u','u','u','u','u',
             'y','y','y','y','y','d','-'],
            $slug
        );
        $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');
        $suffix = base_convert(time(), 10, 36) . substr(md5(microtime()), 0, 3);
        return substr($slug, 0, 80) . '-' . $suffix;
    }
}
