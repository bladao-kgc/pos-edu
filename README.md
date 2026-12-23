# POS EDU — Hệ thống POS mô phỏng nghiệp vụ F&B / Khách sạn

Ứng dụng web POS dùng cho **dạy học**: sinh viên ngành Quản trị khách sạn – Quản trị nhà hàng thực hành đúng quy trình thao tác chuẩn (SOP-HDV-01) như ở nhà hàng, khách sạn thật.

- **Hai ngôn ngữ:** Tiếng Việt / English (nút EN ↔ VI trên thanh công cụ và trang đăng nhập)
- **Màu sắc:** nền trắng, Luminous Blue `#0A84FF`, chữ đen – đỏ – trắng – vàng
- **Công nghệ (nhánh `main`):** Node.js 20+ · TypeScript · Express 5 · EJS · phiên bản lưu trong bộ nhớ (in-memory)
- **Kiến trúc:** Express Router → Service → Store trong bộ nhớ (`src/store.ts`), giao diện EJS (`views/`), tài nguyên tĩnh (`public/assets/`)
- **Lưu ý:** Bản PHP 8 + MySQL/SQLite cũ vẫn nằm ở nhánh `giaodien` (commit `2edb398`)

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

## 2. Cài đặt nhanh (máy giảng viên)

```bash
# Yêu cầu: Node.js 20+ (khuyến nghị 22/24) và npm
npm install
cp .env.example .env   # tùy chọn: điền SESSION_SECRET, APP_STORE_*, APP_BASE_PATH
npm run dev            # chạy tsx server.ts, mặc định cổng 3000 (đổi bằng biến PORT)
```

Mở `http://localhost:3000` → đăng nhập `admin` / `Abc@12345`.

Chạy bản build production:

```bash
npm run build
npm start              # node dist/server.js (đặt PORT nếu cần, ví dụ PORT=3100)
```

> Dữ liệu hiện lưu **trong bộ nhớ**: khởi động lại server sẽ nạp lại dữ liệu mẫu, không ghi xuống CSDL. Dùng **Quản trị hệ thống → Đặt lại dữ liệu mẫu** để reset trong buổi thực hành.

## 3. Triển khai trên máy chủ (Node.js + reverse proxy)

1. Cài Node.js 20+ trên máy chủ, sao chép mã nguồn nhánh `main` và chạy `npm install` (hoặc `bun install` nếu dùng Bun).
2. Tạo file `.env` theo `.env.example`:
   - `SESSION_SECRET`: chuỗi ngẫu nhiên dài (bắt buộc đặt khi chạy production).
   - `APP_BASE_PATH`: để trống nếu chạy ở gốc tên miền, hoặc `/pos` nếu mount dưới thư mục con.
   - `PORT`: cổng nội bộ cho Node (ví dụ `3100`).
   - `APP_STORE_NAME`, `APP_STORE_ADDRESS`, `APP_STORE_PHONE`, `APP_TZ`… tùy chọn.
3. Chạy `npm run build` rồi `npm start` (nên dùng PM2/systemd để giữ tiến trình).
4. Nginx/Apache làm reverse proxy tới `http://127.0.0.1:<PORT>` (nhớ chuyển header `X-Forwarded-Proto` để cookie `Secure` hoạt động qua HTTPS).

> Hướng dẫn aaPanel/PHP/MySQL cũ chỉ áp dụng cho nhánh `giaodien` (bản PHP 8), không áp dụng cho nhánh `main` hiện tại.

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
server.ts     khởi động Express, session, static assets, xử lý lỗi
src/
  routes.ts   toàn bộ route + controller mỏng
  auth.ts     đăng nhập, phân quyền, CSRF, session
  render.ts   locals dùng chung + render layout/trang lỗi
  orderService.ts  nghiệp vụ bán hàng (gọi món, thanh toán, hủy, trả, tách)
  reportService.ts báo cáo doanh thu, kết ca
  store.ts    dữ liệu mẫu + lưu trữ trong bộ nhớ
  helpers.ts  tiện ích định dạng, URL, icon
  lang.ts     từ điển giao diện VI / EN
views/        EJS: layouts, auth, tables, order, history, reports, catalog,
              customers, admin, docs, errors
public/assets/ css/pos.css, js/app.js, img/brand, manifest
```

## 6. Ghi chú cho giảng viên

- Dữ liệu là **mô phỏng**, không dùng cho kinh doanh thật.
- Trước mỗi buổi: đăng nhập `admin` → **Quản trị hệ thống → Đặt lại dữ liệu mẫu**.
- Bài thực hành gợi ý có trong trang **Hướng dẫn thực hành** của ứng dụng.

## 7. Bản triển khai thực tế (demo)

- Mã nguồn: <https://github.com/bladao-kgc/pos-edu>
- Tên miền chính: **<https://posedu.giamsataiot.io.vn>**
- Nhánh `main`: ứng dụng Node.js/TypeScript (Express + EJS), cần chạy tiến trình Node phía sau Nginx/Apache reverse proxy và đặt `SESSION_SECRET`, `APP_BASE_PATH` (nếu dùng thư mục con), `PORT`.
- Nhánh `giaodien`: bản PHP 8.4 + MariaDB 10.11 cũ trên aaPanel (thư mục `/www/wwwroot/pos-edu`, vhost `posedu.giamsataiot.io.vn.conf`, cổng nội bộ `8090`), dùng `database/install.php --fresh` để nạp lại CSDL.