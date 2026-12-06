# Hoa Nghiêm Việt Phục - Website TMĐT

Website thương mại điện tử bán trang phục truyền thống Việt Nam, xây dựng bằng Laravel.

## 🛠 Công nghệ sử dụng

- **Backend:** Laravel 13, PHP 8.4+
- **Database:** MySQL
- **Frontend:** Blade, Bootstrap 5, Bootstrap Icons
- **Font:** Google Fonts (Merriweather, Montserrat)

## ✨ Chức năng chính

### Người dùng
- Đăng ký / Đăng nhập / Đăng xuất
- Xem danh sách sản phẩm, chi tiết sản phẩm
- Tìm kiếm, lọc sản phẩm
- Giỏ hàng (thêm, cập nhật, xóa)
- Đặt hàng (Checkout): nhập thông tin giao hàng
- Chọn phương thức thanh toán: COD hoặc QR
- Xem lịch sử đơn hàng cá nhân
- Đánh giá sản phẩm

### Admin
- Dashboard thống kê: tổng đơn hàng, sản phẩm, khách hàng
- Quản lý sản phẩm (CRUD)
- Quản lý đơn hàng: xem chi tiết, cập nhật trạng thái
- Rollback tồn kho khi hủy đơn

### Bảo mật
- Middleware `auth` cho user
- Middleware `admin` cho khu vực quản trị
- CSRF protection cho tất cả form
- Validation dữ liệu đầu vào
- Lấy giá sản phẩm từ DB (không tin client)

## 🚀 Cài đặt

### Yêu cầu
- PHP >= 8.4.1 (các gói Symfony 8 trong `composer.lock` yêu cầu phiên bản này)
- Composer
- MySQL >= 5.7

### Các bước cài đặt

```bash
# 1. Clone project
git clone https://github.com/tnnhuaa031204/vietphuc-store.git
cd vietphuc-store

# 2. Cài dependencies
composer install

# 3. Cấu hình môi trường
cp .env.example .env
php artisan key:generate

# 4. Tạo database MySQL
# Mở MySQL Workbench hoặc phpMyAdmin, tạo database:
# CREATE DATABASE db_vietphuc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 5. Khởi tạo dữ liệu
# Cách A: import file dump (nếu bạn có; file này KHÔNG được đưa lên repo)
mysql -u root -p db_vietphuc < database/dumps/db_vietphuc.sql

# Cách B: không có file .sql thì bỏ qua bước import ở trên.

# Dù dùng cách nào cũng chạy migration (với cách A là để thêm các bảng/cột mới hơn bản dump):
php artisan migrate

# 6. Tạo symbolic link cho storage
php artisan storage:link

# 7. Chạy project
php artisan serve
```

## 📥 Nhập sản phẩm hàng loạt từ CSV

Dùng để xây dựng bộ dữ liệu sản phẩm (phục vụ nghiên cứu gợi ý sản phẩm tương tự). File mẫu: `database/data/products_template.csv`.

```bash
# Chạy thử: kiểm tra file, liệt kê lỗi, KHÔNG ghi vào cơ sở dữ liệu
php artisan products:import database/data/products_template.csv --dry-run

# Nhập thật
php artisan products:import database/data/products_template.csv
```

- Cột bắt buộc: `category`, `name`, `price`. Cột tùy chọn: `description`, `stock`, `material`, `color`, `pattern`, `occasion`, `gender` (`nam`, `nu`, `unisex`), `image`.
- Sản phẩm trùng tên sẽ được cập nhật, không tạo bản sao; ô để trống không ghi đè dữ liệu đang có.
- Lưu file ở dạng CSV UTF-8 để không lỗi font tiếng Việt.
