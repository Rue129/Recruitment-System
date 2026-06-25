-- =====================================================
-- HỆ THỐNG QUẢN LÝ TUYỂN DỤNG DOANH NGHIỆP
-- Database: recruitment_system
-- =====================================================

CREATE DATABASE IF NOT EXISTS `recruitment_system`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `recruitment_system`;

-- =====================================================
-- TABLE: users (tài khoản chung)
-- =====================================================
CREATE TABLE `users` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email`      VARCHAR(191) NOT NULL,
  `password`   VARCHAR(255) NOT NULL,
  `role`       ENUM('admin','company','applicant') NOT NULL DEFAULT 'applicant',
  `status`     ENUM('active','locked') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: admins
-- =====================================================
CREATE TABLE `admins` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `full_name`  VARCHAR(100) NOT NULL DEFAULT 'Administrator',
  `avatar`     VARCHAR(255) DEFAULT NULL,
  `phone`      VARCHAR(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_user` (`user_id`),
  CONSTRAINT `fk_admins_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: applicants (ứng viên)
-- =====================================================
CREATE TABLE `applicants` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`       INT UNSIGNED NOT NULL,
  `full_name`     VARCHAR(100) NOT NULL,
  `phone`         VARCHAR(20) DEFAULT NULL,
  `gender`        ENUM('male','female','other') DEFAULT NULL,
  `birthday`      DATE DEFAULT NULL,
  `address`       VARCHAR(255) DEFAULT NULL,
  `city`          VARCHAR(100) DEFAULT NULL,
  `avatar`        VARCHAR(255) DEFAULT NULL,
  `cv_file`       VARCHAR(255) DEFAULT NULL,
  `summary`       TEXT DEFAULT NULL,
  `experience`    TEXT DEFAULT NULL,
  `education`     TEXT DEFAULT NULL,
  `skills`        TEXT DEFAULT NULL,
  `desire_salary` DECIMAL(15,0) DEFAULT NULL,
  `desire_position` VARCHAR(150) DEFAULT NULL,
  `desire_city`   VARCHAR(100) DEFAULT NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_applicants_user` (`user_id`),
  CONSTRAINT `fk_applicants_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: categories (ngành nghề)
-- =====================================================
CREATE TABLE `categories` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `slug`       VARCHAR(120) NOT NULL,
  `icon`       VARCHAR(50) DEFAULT 'bi-briefcase',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: companies (doanh nghiệp)
-- =====================================================
CREATE TABLE `companies` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `name`        VARCHAR(200) NOT NULL,
  `slug`        VARCHAR(220) NOT NULL,
  `logo`        VARCHAR(255) DEFAULT NULL,
  `website`     VARCHAR(255) DEFAULT NULL,
  `phone`       VARCHAR(20) DEFAULT NULL,
  `email`       VARCHAR(191) DEFAULT NULL,
  `address`     VARCHAR(255) DEFAULT NULL,
  `city`        VARCHAR(100) DEFAULT NULL,
  `size`        ENUM('1-10','11-50','51-200','201-500','500+') DEFAULT NULL,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `founded_year` YEAR DEFAULT NULL,
  `status`      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_companies_user` (`user_id`),
  UNIQUE KEY `uq_companies_slug` (`slug`),
  CONSTRAINT `fk_companies_user`     FOREIGN KEY (`user_id`)     REFERENCES `users`(`id`)      ON DELETE CASCADE,
  CONSTRAINT `fk_companies_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: jobs (bài tuyển dụng)
-- =====================================================
CREATE TABLE `jobs` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id`    INT UNSIGNED NOT NULL,
  `category_id`   INT UNSIGNED DEFAULT NULL,
  `title`         VARCHAR(200) NOT NULL,
  `slug`          VARCHAR(220) NOT NULL,
  `description`   LONGTEXT NOT NULL,
  `requirements`  TEXT DEFAULT NULL,
  `benefits`      TEXT DEFAULT NULL,
  `position`      VARCHAR(100) DEFAULT NULL,
  `job_type`      ENUM('full-time','part-time','remote','internship','contract') NOT NULL DEFAULT 'full-time',
  `experience`    ENUM('no-experience','under-1','1-3','3-5','over-5') DEFAULT NULL,
  `salary_min`    DECIMAL(15,0) DEFAULT NULL,
  `salary_max`    DECIMAL(15,0) DEFAULT NULL,
  `salary_text`   VARCHAR(100) DEFAULT NULL,
  `city`          VARCHAR(100) DEFAULT NULL,
  `address`       VARCHAR(255) DEFAULT NULL,
  `quantity`      INT UNSIGNED DEFAULT 1,
  `deadline`      DATE DEFAULT NULL,
  `status`        ENUM('active','closed','draft') NOT NULL DEFAULT 'active',
  `is_featured`   TINYINT(1) NOT NULL DEFAULT 0,
  `views`         INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jobs_slug` (`slug`),
  KEY `idx_jobs_company`  (`company_id`),
  KEY `idx_jobs_category` (`category_id`),
  KEY `idx_jobs_status`   (`status`),
  KEY `idx_jobs_city`     (`city`),
  CONSTRAINT `fk_jobs_company`   FOREIGN KEY (`company_id`)  REFERENCES `companies`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_jobs_category`  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: applications (đơn ứng tuyển)
-- =====================================================
CREATE TABLE `applications` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `job_id`       INT UNSIGNED NOT NULL,
  `applicant_id` INT UNSIGNED NOT NULL,
  `cover_letter` TEXT DEFAULT NULL,
  `cv_file`      VARCHAR(255) DEFAULT NULL,
  `status`       ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `note`         TEXT DEFAULT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_applications_job_applicant` (`job_id`, `applicant_id`),
  KEY `idx_applications_applicant` (`applicant_id`),
  KEY `idx_applications_status`    (`status`),
  CONSTRAINT `fk_applications_job`       FOREIGN KEY (`job_id`)       REFERENCES `jobs`(`id`)       ON DELETE CASCADE,
  CONSTRAINT `fk_applications_applicant` FOREIGN KEY (`applicant_id`) REFERENCES `applicants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: notifications (thông báo)
-- =====================================================
CREATE TABLE `notifications` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `title`      VARCHAR(200) NOT NULL,
  `message`    TEXT NOT NULL,
  `link`       VARCHAR(255) DEFAULT NULL,
  `is_read`    TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user` (`user_id`),
  KEY `idx_notifications_read` (`is_read`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DỮ LIỆU MẪU
-- =====================================================

-- Categories
INSERT INTO `categories` (`name`, `slug`, `icon`) VALUES
('Công nghệ thông tin',  'cong-nghe-thong-tin',   'bi-laptop'),
('Kế toán - Tài chính', 'ke-toan-tai-chinh',      'bi-calculator'),
('Marketing',           'marketing',              'bi-megaphone'),
('Nhân sự',             'nhan-su',                'bi-people'),
('Kinh doanh - Bán hàng','kinh-doanh-ban-hang',   'bi-cart'),
('Thiết kế',            'thiet-ke',               'bi-palette'),
('Giáo dục - Đào tạo',  'giao-duc-dao-tao',       'bi-book'),
('Y tế - Sức khỏe',     'y-te-suc-khoe',          'bi-heart-pulse'),
('Xây dựng - Bất động sản','xay-dung-bat-dong-san','bi-building'),
('Logistics - Vận tải', 'logistics-van-tai',       'bi-truck');

-- Users: admin
INSERT INTO `users` (`email`, `password`, `role`, `status`) VALUES
('admin@recruitment.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active');
-- password: password

INSERT INTO `admins` (`user_id`, `full_name`, `phone`) VALUES
(1, 'Super Admin', '0901234567');

-- Users: companies
INSERT INTO `users` (`email`, `password`, `role`, `status`) VALUES
('fpt@company.vn',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'company', 'active'),
('vingroup@company.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'company', 'active'),
('viettel@company.vn',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'company', 'active');

INSERT INTO `companies` (`user_id`,`name`,`slug`,`website`,`phone`,`email`,`address`,`city`,`size`,`category_id`,`description`,`founded_year`,`status`) VALUES
(2,'FPT Software','fpt-software','https://fpt-software.com','024 3768 9898','hr@fpt-software.com','Tòa nhà FPT, 17 Duy Tân, Cầu Giấy','Hà Nội','500+',1,'FPT Software là công ty phần mềm hàng đầu Việt Nam với hơn 20.000 nhân viên.',2000,'approved'),
(3,'Vingroup','vingroup','https://vingroup.net','024 3974 9999','hr@vingroup.net','Số 7, Đường Bằng Lăng 1, Vinhomes Riverside','Hà Nội','500+',9,'Vingroup là tập đoàn kinh tế tư nhân lớn nhất Việt Nam.',2001,'approved'),
(4,'Viettel','viettel','https://viettel.com.vn','18001198','hr@viettel.com.vn','Số 1, Giang Văn Minh, Ba Đình','Hà Nội','500+',1,'Viettel là tập đoàn viễn thông và công nghệ hàng đầu Việt Nam.',1989,'approved');

-- Users: applicants
INSERT INTO `users` (`email`, `password`, `role`, `status`) VALUES
('nguyen.van.a@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'applicant', 'active'),
('tran.thi.b@gmail.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'applicant', 'active'),
('le.van.c@gmail.com',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'applicant', 'active');

INSERT INTO `applicants` (`user_id`,`full_name`,`phone`,`gender`,`birthday`,`address`,`city`,`summary`,`skills`,`desire_salary`,`desire_position`,`desire_city`) VALUES
(5,'Nguyễn Văn A','0912345678','male','1998-03-15','123 Nguyễn Trãi, Thanh Xuân','Hà Nội','Lập trình viên PHP với 3 năm kinh nghiệm','PHP, MySQL, JavaScript, HTML/CSS',15000000,'PHP Developer','Hà Nội'),
(6,'Trần Thị B','0923456789','female','1999-07-20','456 Lê Văn Việt, Quận 9','TP. Hồ Chí Minh','Chuyên viên Marketing với 2 năm kinh nghiệm','SEO, Google Ads, Facebook Ads, Content',12000000,'Marketing Executive','TP. Hồ Chí Minh'),
(7,'Lê Văn C','0934567890','male','1997-11-05','789 Hải Phòng, Hải Châu','Đà Nẵng','Kế toán viên với 4 năm kinh nghiệm','Kế toán tổng hợp, Excel, SAP',18000000,'Senior Accountant','Đà Nẵng');

-- Jobs
INSERT INTO `jobs` (`company_id`,`category_id`,`title`,`slug`,`description`,`requirements`,`benefits`,`position`,`job_type`,`experience`,`salary_min`,`salary_max`,`salary_text`,`city`,`address`,`quantity`,`deadline`,`status`,`is_featured`) VALUES
(1,1,'Senior PHP Developer','senior-php-developer-fpt',
 '<p>FPT Software tuyển dụng Senior PHP Developer để tham gia các dự án phần mềm lớn cho khách hàng quốc tế.</p><p>Bạn sẽ làm việc trong môi trường chuyên nghiệp, năng động với đội ngũ kỹ sư giỏi.</p>',
 '<ul><li>Tốt nghiệp Đại học chuyên ngành CNTT</li><li>Có ít nhất 3 năm kinh nghiệm PHP</li><li>Thành thạo MySQL, RESTful API</li><li>Biết sử dụng Git</li></ul>',
 '<ul><li>Lương cạnh tranh từ 20-35 triệu</li><li>Thưởng dự án, thưởng cuối năm</li><li>Bảo hiểm sức khỏe cao cấp</li><li>Đào tạo và phát triển</li></ul>',
 'Senior Developer','full-time','3-5',20000000,35000000,NULL,'Hà Nội','Tòa nhà FPT, 17 Duy Tân',3,'2025-12-31','active',1),

(1,1,'React Frontend Developer','react-frontend-developer-fpt',
 '<p>Chúng tôi cần Frontend Developer có kinh nghiệm React để xây dựng giao diện web hiện đại.</p>',
 '<ul><li>2+ năm kinh nghiệm React.js</li><li>Thành thạo JavaScript ES6+</li><li>Biết TypeScript là lợi thế</li></ul>',
 '<ul><li>Lương 15-25 triệu</li><li>Remote 2 ngày/tuần</li><li>Laptop được cấp</li></ul>',
 'Frontend Developer','full-time','1-3',15000000,25000000,NULL,'Hà Nội','Tòa nhà FPT, 17 Duy Tân',2,'2025-11-30','active',0),

(2,9,'Kỹ sư Xây dựng','ky-su-xay-dung-vingroup',
 '<p>Vingroup tuyển kỹ sư xây dựng tham gia các dự án bất động sản cao cấp trên toàn quốc.</p>',
 '<ul><li>Tốt nghiệp ĐH Xây dựng hoặc tương đương</li><li>1-3 năm kinh nghiệm</li><li>Đọc bản vẽ tốt</li></ul>',
 '<ul><li>Lương 12-20 triệu</li><li>Xe đưa đón công trình</li><li>Nhà ở tập thể</li></ul>',
 'Kỹ sư xây dựng','full-time','1-3',12000000,20000000,NULL,'TP. Hồ Chí Minh','Vinhomes Grand Park, Quận 9',5,'2025-10-31','active',1),

(3,1,'Kỹ sư Phần mềm Mobile','ky-su-phan-mem-mobile-viettel',
 '<p>Viettel Digital tuyển kỹ sư phát triển ứng dụng di động Android/iOS cho hàng triệu người dùng.</p>',
 '<ul><li>3+ năm kinh nghiệm Android hoặc iOS</li><li>Biết Kotlin/Swift</li><li>Kinh nghiệm với REST API</li></ul>',
 '<ul><li>Lương 20-40 triệu</li><li>Cổ phần dự án</li><li>Làm việc với công nghệ mới nhất</li></ul>',
 'Mobile Developer','full-time','3-5',20000000,40000000,NULL,'Hà Nội','Số 1, Giang Văn Minh',4,'2025-12-15','active',1),

(2,5,'Chuyên viên Kinh doanh BĐS','chuyen-vien-kinh-doanh-bds-vingroup',
 '<p>Vingroup tuyển Chuyên viên Kinh doanh bất động sản để tư vấn và bán sản phẩm cao cấp.</p>',
 '<ul><li>Tốt nghiệp ĐH các ngành Kinh tế, Kinh doanh</li><li>Kỹ năng giao tiếp tốt</li><li>Ưu tiên có kinh nghiệm BĐS</li></ul>',
 '<ul><li>Lương cứng 8-12 triệu + hoa hồng hấp dẫn</li><li>Thu nhập không giới hạn</li><li>Đào tạo bài bản</li></ul>',
 'Sales Executive','full-time','under-1',8000000,30000000,'Thỏa thuận','TP. Hồ Chí Minh','Vinhomes Central Park, Bình Thạnh',10,'2025-12-31','active',0),

(1,3,'Digital Marketing Executive','digital-marketing-executive-fpt',
 '<p>FPT cần Digital Marketing Executive để quảng bá thương hiệu và sản phẩm trên các kênh digital.</p>',
 '<ul><li>1-2 năm kinh nghiệm Digital Marketing</li><li>Biết Google Ads, Facebook Ads</li><li>Kỹ năng viết content tốt</li></ul>',
 '<ul><li>Lương 10-18 triệu</li><li>Budget marketing lớn để thực hành</li><li>Môi trường trẻ năng động</li></ul>',
 'Marketing Executive','full-time','1-3',10000000,18000000,NULL,'Hà Nội','FPT Tower, Cầu Giấy',2,'2025-11-15','active',0);

-- Applications mẫu
INSERT INTO `applications` (`job_id`,`applicant_id`,`cover_letter`,`status`) VALUES
(1,1,'Kính gửi FPT Software, tôi rất muốn ứng tuyển vào vị trí Senior PHP Developer...','pending'),
(2,1,'Tôi có 2 năm kinh nghiệm React và muốn ứng tuyển vào vị trí này...','approved'),
(3,2,'Kính gửi Vingroup, tôi quan tâm đến vị trí Kỹ sư xây dựng...','rejected'),
(6,2,'Tôi có kinh nghiệm Marketing 2 năm, xin ứng tuyển vị trí này...','pending'),
(4,3,'Tôi muốn ứng tuyển vào vị trí Mobile Developer tại Viettel...','pending');

-- Notifications mẫu
INSERT INTO `notifications` (`user_id`,`title`,`message`,`link`,`is_read`) VALUES
(5,'Đơn ứng tuyển được duyệt','Đơn ứng tuyển React Frontend Developer của bạn đã được duyệt.','/applicant/applications.php',0),
(6,'Đơn ứng tuyển bị từ chối','Rất tiếc, đơn ứng tuyển Kỹ sư Xây dựng của bạn chưa phù hợp.','/applicant/applications.php',0),
(2,'Có ứng viên mới','Có 1 ứng viên mới ứng tuyển vào Senior PHP Developer.','/company/applications.php',0);
