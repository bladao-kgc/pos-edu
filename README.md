# POS EDU — Hệ thống POS mô phỏng nghiệp vụ F&B / Khách sạn

Ứng dụng web POS dùng cho **dạy học**: sinh viên ngành Quản trị khách sạn – Quản trị nhà hàng thực hành đúng quy trình thao tác chuẩn (SOP-HDV-01) như ở nhà hàng, khách sạn thật.

- **Hai ngôn ngữ:** Tiếng Việt / English (nút EN ↔ VI trên thanh công cụ và trang đăng nhập)
- **Màu sắc:** nền trắng, Luminous Blue `#0A84FF`, chữ đen – đỏ – trắng – vàng
- **Công nghệ:** PHP 8.2+ · MySQL 8 / MariaDB 10.6+ (có chế độ SQLite để chạy thử) · không cần Composer
- **Kiến trúc:** 3 tầng – MVC nhẹ tự viết (Router → Controller → Service → PDO)

---

## 1. Chức năng

| Nhóm | Nghiệp vụ |
| --- | --- |
| Đăng nhập & phân quyền | 3 vai trò: **Admin** (giảng viên), **Manager** (Quản lý ca – RSM), **Cashier** (Thu ngân / Phục vụ). Mật khẩu demo mặc định `Abc@12345` |
| Tổng quan (Dashboard) | Doanh thu hôm nay, bàn đang phục vụ, khách trong nhà hàng, hóa đơn hủy; biểu đồ doanh thu 7 ngày; cơ cấu thanh toán; top món bán chạy; cảnh báo tồn kho |
| Sơ đồ bàn | 4 khu vực (Sảnh, Sân vườn, VIP, Bar), trạng thái **Trống / Có khách / Đặt trước / Ghép bàn**. Mở bàn, đặt trước (chuột phải), chuyển bàn, gộp bàn, tách bàn |
| Gọi món | Chọn món theo danh mục, tìm kiếm tức thời, **modifier** (ít cay, không đá, thêm phô mai…), ghi chú chế biến, tăng/giảm/xoá món, gửi bếp/bar (in phiếu chế biến 80 mm) |
| Thanh toán | Tiền mặt, Thẻ nội địa, Thẻ quốc tế, Chuyển khoản, Tính vào phòng. Tính tiền thối, gắn khách hàng tích điểm, VAT 8% |
| Chứng từ | **Hóa đơn bán hàng**, **R50061 – Biên nhận đặt hàng**, **R50062 – Phiếu đổi trả hàng**, **R50065 – Báo cáo kết ca Z/X**, phiếu chế biến. In A4/PDF qua trình duyệt (Ctrl+P) |
| Bill treo & giao sau | Tạm dừng hóa đơn, ghi nhận đặt cọc, thời điểm giao, địa điểm nhận; chuyển đơn sang quầy thu tiền |
| Lịch sử giao dịch | Lọc theo ngày, trạng thái, hình thức thanh toán; xem chi tiết; **hủy bill có lý do** (cần Manager); **lập phiếu trả hàng** (ghi âm, hoàn kho) |
| Báo cáo | Báo cáo kết ca Z/X theo ngày và máy POS, doanh số theo nhân viên, đối soát tiền mặt đầu ca – thực đếm – chênh lệch; báo cáo doanh thu theo ngày, món, danh mục; xuất CSV |
| Thực đơn & kho | Quản lý món (giá bán, giá vốn, lãi gộp, trạng thái bán), nguyên vật liệu, hạn dùng, **định lượng (recipe)**. Thanh toán tự trừ kho, hủy/trả tự hoàn kho |
| CRM | Hồ sơ khách, hạng thành viên (Bronze/Silver/Gold/VIP), điểm tích lũy (1 điểm / 10.000 ₫), món yêu thích, số phòng khách sạn |
| Quản trị | Tạo tài khoản, đặt lại mật khẩu, khóa tài khoản, **đặt lại dữ liệu mẫu** sau mỗi buổi thực hành, trang hướng dẫn 5 bài thực hành |

---

## 2. Cài đặt nhanh (máy giảng viên, không cần MySQL)

```bash
# Yêu cầu: PHP 8.2+ có extension pdo_sqlite, mbstring
cp .env.local .env
mkdir storage
php database/install.php --fresh
php -S 0.0.0.0:8090 -t public public/index.php
```

Mở `http://localhost:8090` → đăng nhập `admin` / `Abc@12345`.

> Trình thử PHP tích hợp không xử lý file tĩnh trong `public/` qua router script; nếu CSS không tải, chạy `php -S 0.0.0.0:8090 -t public` (không kèm router) hoặc dùng Apache/Nginx.

## 3. Cài đặt trên máy chủ (aaPanel / BT Panel)

1. Tạo website với document root trỏ vào thư mục **`public/`** của ứng dụng.
2. Tạo CSDL MySQL (ví dụ `pos_edu`) và người dùng CSDL.
3. Sao chép `.env.example` → `.env` và điền `POS_DB_*`.
4. Chạy:
   ```bash
   /www/server/php/84/bin/php database/install.php --fresh
   ```
5. Cấp quyền ghi cho thư mục `storage/` nếu dùng SQLite: `chown -R www:www storage`.
6. Nginx: thêm `try_files $uri $uri/ /index.php?$query_string;` trong `location /` và cấu hình PHP 8.x.

## 4. Tài khoản demo

| Tài khoản | Vai trò | Quyền chính |
| --- | --- | --- |
| `admin` | Giảng viên / Quản trị | Toàn quyền, reset dữ liệu, quản lý tài khoản |
| `manager` | Quản lý ca (RSM) | Duyệt hủy bill, trả hàng, kho, báo cáo |
| `cashier` | Thu ngân / Phục vụ | Mở bàn, gọi món, thanh toán, in chứng từ |
| `cashier2` | Thu ngân (máy POS #2) | Như cashier, dùng để thực hành nhiều quầy |

Mật khẩu chung: **`Abc@12345`**

## 5. Cấu trúc thư mục

```
bootstrap/    khởi động, nạp .env, autoload
core/         Router, Database (PDO), Auth, helpers
routes/       bảng định tuyến + middleware phân quyền
app/
  LoginController.php
  modules/    Auth, Dashboard, Order (OrderService nghiệp vụ), Sales,
              Reports, Catalog, Customer, Admin
  views/      layout chính, layout chứng từ, các màn hình nghiệp vụ
lang/         vi.php, en.php
database/     schema.sql, seed.php, install.php
public/       index.php, assets/css, assets/js (document root)
```

## 6. Ghi chú cho giảng viên

- Dữ liệu là **mô phỏng**, không dùng cho kinh doanh thật.
- Trước mỗi buổi: đăng nhập `admin` → **Quản trị hệ thống → Đặt lại dữ liệu mẫu**.
- Bài thực hành gợi ý có trong trang **Hướng dẫn thực hành** của ứng dụng.

## 7. Bản triển khai thực tế (demo)

- Mã nguồn: <https://github.com/bladao-kgc/pos-edu>
- Tên miền chính: **<https://posedu.giamsataiot.io.vn>** (site đã tạo trong aaPanel, HTTPS dùng chứng chỉ Cloudflare Origin wildcard `*.giamsataiot.io.vn`; cần bản ghi DNS `A` cho `posedu` trỏ về máy chủ qua Cloudflare proxy)
- Địa chỉ (mạng nội bộ): **<http://192.168.1.40:8090>**
- Máy chủ aaPanel: Nginx + PHP 8.4 + MariaDB 10.11, thư mục `/www/wwwroot/pos-edu`
- Cấu hình: `/www/wwwroot/pos-edu/.env` (`POS_DB_DRIVER=mysql`, CSDL `pos_edu`, user `pos_edu`)
- Nginx vhost: `/www/server/panel/vhost/nginx/posedu.giamsataiot.io.vn.conf` (site aaPanel, cổng 80 → chuyển hướng 443, document root trỏ vào `public/`) và `/www/server/panel/vhost/nginx/pos-edu.conf` (cổng 8090 nội bộ)
- Cập nhật mã nguồn: `git pull` trong `/www/wwwroot/pos-edu` rồi `chown -R www:www /www/wwwroot/pos-edu`.
- Sau khi cập nhật cấu trúc CSDL: `sudo -u www /www/server/php/84/bin/php database/install.php --fresh` (xoá và nạp lại dữ liệu mẫu).