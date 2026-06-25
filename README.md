# RecruitPro - Hệ thống Quản lý Tuyển dụng

Ứng dụng web quản lý tuyển dụng xây dựng bằng PHP MVC, MySQL, Bootstrap 5.

## 🚀 Chạy bằng Docker (khuyến nghị)

### Yêu cầu
- [Docker Desktop](https://www.docker.com/products/docker-desktop/)

### Các bước

```bash
# 1. Clone dự án
git clone https://github.com/YOUR_USERNAME/RecruitmentSystem.git
cd RecruitmentSystem

# 2. Thay file database.php mới (hỗ trợ Docker)
cp config/database.docker.php config/database.php

# 3. Chạy
docker-compose up -d

# 4. Mở trình duyệt
http://localhost:8080
```

> Lần đầu chạy sẽ mất 1-2 phút để MySQL khởi động và import database tự động.

### Dừng ứng dụng
```bash
docker-compose down
```

### Xóa toàn bộ dữ liệu (reset)
```bash
docker-compose down -v
```

---

## 💻 Chạy bằng XAMPP (truyền thống)

### Yêu cầu
- XAMPP (PHP 8.0+, MySQL)

### Các bước

1. Copy thư mục dự án vào `C:\xampp\htdocs\RecruitmentSystem`
2. Mở **phpMyAdmin** → tạo database `recruitment_system` → import file `database.sql`
3. Kiểm tra `config/database.php` — mặc định đã cấu hình cho XAMPP
4. Truy cập: `http://localhost/RecruitmentSystem`

---

## 👤 Tài khoản mặc định

| Vai trò | Email | Mật khẩu |
|---------|-------|----------|
| Admin | admin@recruitpro.com | 123456 |

---

## 🛠 Công nghệ sử dụng

- PHP 8.x (MVC pattern)
- MySQL 8.0
- Bootstrap 5
- JavaScript / jQuery
- Docker + Docker Compose
