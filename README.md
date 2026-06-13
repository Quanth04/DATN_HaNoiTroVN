# HaNoiTroVN

## Thông tin đồ án

- **Loại đồ án:** Đồ án tốt nghiệp
- **Đề tài:** XÂY DỰNG HỆ THỐNG ỨNG DỤNG WEB HỖ TRỢ TÌM KIẾM VÀ CHO THUÊ PHÒNG TRỌ Ở HÀ NỘI
- **Sinh viên thực hiện:** Trần Hồng Quân
- **Mã sinh viên:** 2022605308
- **Lớp:** KHMT02
- **Giảng viên hướng dẫn:** ThS. Vũ Thị Dương

## Giới thiệu

HaNoiTroVN là hệ thống web hỗ trợ kết nối người có nhu cầu thuê trọ với chủ nhà tại Hà Nội. Người tìm trọ có thể tra cứu tin đăng theo khu vực, mức giá, diện tích và xem vị trí trên bản đồ. Chủ nhà có thể đăng tin, quản lý phòng, khách thuê, hợp đồng và hóa đơn. Quản trị viên chịu trách nhiệm quản lý người dùng, kiểm duyệt nội dung và theo dõi hoạt động của hệ thống.

Hệ thống được xây dựng phục vụ mục đích học tập và nghiên cứu trong phạm vi đồ án tốt nghiệp.

## Chức năng chính

### Người tìm trọ

- Đăng ký, đăng nhập và quản lý thông tin cá nhân.
- Tìm kiếm phòng trọ theo từ khóa, khu vực, giá và diện tích.
- Xem thông tin chi tiết, hình ảnh, tiện ích và vị trí trên bản đồ.
- Lưu tin đăng để xem lại.
- Báo cáo tin đăng có nội dung không phù hợp.
- Nhận thông báo và theo dõi hợp đồng thuê của mình.

### Chủ nhà

- Đăng, sửa, ẩn, hiện và đăng lại tin cho thuê.
- Ghim vị trí phòng trọ trên bản đồ.
- Quản lý nhà trọ, phòng, khách thuê, hợp đồng và hóa đơn.
- Gửi hợp đồng cho khách thuê xác nhận.
- Gia hạn, kết thúc, thanh lý và in hợp đồng.
- Quản lý ví, lịch sử giao dịch và các gói quảng cáo.

### Quản trị viên

- Quản lý người dùng, danh mục, tiện ích và địa điểm.
- Duyệt, từ chối, ẩn hoặc xóa tin đăng.
- Xử lý báo cáo tin đăng.
- Quản lý gói thành viên và giao dịch.
- Theo dõi nhật ký hoạt động, thông báo và sao lưu dữ liệu.

### Chức năng hỗ trợ

- Chatbot hỗ trợ tìm kiếm phòng bằng Google Gemini.
- Bản đồ hỗ trợ lựa chọn và hiển thị vị trí.
- Gửi mã OTP qua email.
- Tạo mã QR chuyển khoản VietQR và tiếp nhận webhook thanh toán.

Các chức năng tích hợp bên ngoài cần được cấu hình khóa API hoặc tài khoản dịch vụ tương ứng.

## Công nghệ sử dụng

- **Back-end:** PHP 8.2, Laravel 12, Eloquent ORM
- **Front-end:** Blade, HTML, CSS, JavaScript, Bootstrap, Vite
- **Cơ sở dữ liệu:** MySQL
- **Phân quyền:** Spatie Laravel Permission
- **Bản đồ:** Leaflet và dịch vụ bản đồ
- **Chatbot:** Google Gemini API
- **Công cụ khác:** Composer, Node.js, npm

## Yêu cầu trước khi cài đặt

Máy tính cần có:

- PHP từ phiên bản 8.2 trở lên.
- Composer.
- Node.js và npm.
- MySQL hoặc bộ công cụ có MySQL như XAMPP/Laragon.
- Git, nếu tải dự án bằng lệnh `git clone`.
- Kết nối Internet trong lần cài đặt thư viện và tạo dữ liệu địa giới Hà Nội.

Trên Windows, người dùng không chuyên có thể cài **Laragon** hoặc **XAMPP** để có PHP và MySQL, sau đó cài thêm Composer và Node.js.

## Hướng dẫn cài đặt

### Bước 1: Tải mã nguồn

Tải dự án từ GitHub bằng nút **Code > Download ZIP**, giải nén vào một thư mục dễ tìm.

Nếu đã cài Git, có thể dùng:

```bash
git clone <DUONG_DAN_REPOSITORY>
cd HaNoiTroVN
```

Thay `<DUONG_DAN_REPOSITORY>` bằng đường dẫn GitHub của dự án.

### Bước 2: Cài thư viện PHP

Mở Terminal, PowerShell hoặc Command Prompt tại thư mục dự án và chạy:

```bash
composer install
```

### Bước 3: Tạo file cấu hình

Trên Windows:

```powershell
Copy-Item .env.example .env
```

Trên macOS/Linux:

```bash
cp .env.example .env
```

Sau đó tạo khóa bảo mật cho ứng dụng:

```bash
php artisan key:generate
```

### Bước 4: Tạo cơ sở dữ liệu

1. Khởi động MySQL bằng XAMPP, Laragon hoặc dịch vụ MySQL đang sử dụng.
2. Mở phpMyAdmin hoặc công cụ quản lý MySQL.
3. Tạo cơ sở dữ liệu mới có tên `hanoitrovn`.
4. Mở file `.env` và kiểm tra:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hanoitrovn
DB_USERNAME=root
DB_PASSWORD=
```

Nếu MySQL có mật khẩu, nhập mật khẩu vào `DB_PASSWORD`.

### Bước 5: Tạo bảng và dữ liệu ban đầu

```bash
php artisan migrate --seed
```

Lệnh này tạo bảng, danh mục, tiện ích, dữ liệu địa giới Hà Nội, vai trò và tài khoản dùng thử. Quá trình lấy dữ liệu địa giới cần kết nối Internet.

Nếu muốn làm mới hoàn toàn cơ sở dữ liệu:

```bash
php artisan migrate:fresh --seed
```

> Lưu ý: Lệnh `migrate:fresh` xóa toàn bộ dữ liệu hiện có trong cơ sở dữ liệu.

### Bước 6: Liên kết thư mục ảnh

```bash
php artisan storage:link
```

### Bước 7: Cài thư viện giao diện

```bash
npm install
npm run build
```

### Bước 8: Chạy website

```bash
php artisan serve
```

Mở trình duyệt và truy cập:

```text
http://127.0.0.1:8000
```

Giữ cửa sổ Terminal đang chạy `php artisan serve`. Để dừng website, nhấn `Ctrl + C`.

## Tài khoản dùng thử

Sau khi chạy `php artisan migrate --seed`, có thể đăng nhập bằng:

| Vai trò       | Email                | Mật khẩu   |
| ------------- | -------------------- | ---------- |
| Quản trị viên | `quantran@gmail.com` | `12345678` |
| Chủ nhà mẫu   | `a@gmail.com`        | `12345678` |

Các tài khoản trên chỉ dùng trong môi trường phát triển. Cần đổi hoặc xóa trước khi triển khai website công khai.

Trang quản trị:

```text
http://127.0.0.1:8000/admin
```

## Cấu hình chức năng tùy chọn

Website vẫn có thể chạy các chức năng cơ bản khi chưa cấu hình các mục dưới đây.

### Chatbot Gemini

Điền khóa API vào file `.env`:

```env
GEMINI_API_KEY=your_api_key
GEMINI_MODEL=gemini-1.5-flash
```

Không đưa khóa API thật lên GitHub.

### Gửi email và OTP

Mặc định `MAIL_MAILER=log`, vì vậy email chỉ được ghi vào `storage/logs/laravel.log`. Muốn gửi email thật, cần cấu hình SMTP trong `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_FROM_ADDRESS="your_email@example.com"
MAIL_FROM_NAME="${APP_NAME}"
```

### Ngân hàng và VietQR

```env
BANK_BIN=
BANK_ACCOUNT_NO=
BANK_ACCOUNT_NAME=
BANK_NAME=
BANK_WEBHOOK_TOKEN=
```

Không chia sẻ thông tin ngân hàng hoặc webhook token trong repository công khai.

### Xử lý hàng đợi

Một số tác vụ nền có thể cần tiến trình queue. Mở thêm một Terminal tại thư mục dự án:

```bash
php artisan queue:work
```

## Một số lỗi thường gặp

### Không kết nối được cơ sở dữ liệu

- Kiểm tra MySQL đã được khởi động chưa.
- Kiểm tra `DB_DATABASE`, `DB_USERNAME` và `DB_PASSWORD` trong `.env`.
- Chạy `php artisan config:clear` sau khi sửa `.env`.

### Không hiển thị ảnh đã tải lên

Chạy lại:

```bash
php artisan storage:link
```

### Giao diện thiếu CSS hoặc JavaScript

Chạy:

```bash
npm install
npm run build
```

Sau đó tải lại trang bằng `Ctrl + F5`.

### Dữ liệu cấu hình cũ vẫn được sử dụng

```bash
php artisan optimize:clear
```

### Cổng 8000 đang được sử dụng

Chạy website bằng cổng khác:

```bash
php artisan serve --port=8001
```

Sau đó truy cập `http://127.0.0.1:8001`.

## Chạy kiểm thử

```bash
php artisan test
```

Kiểm tra quá trình đóng gói giao diện:

```bash
npm run build
```

## Cấu trúc thư mục chính

```text
app/                 Mã nguồn xử lý nghiệp vụ
config/              Cấu hình Laravel và dịch vụ
database/            Migration, seeder và factory
public/              CSS, JavaScript, ảnh và tệp công khai
resources/views/     Giao diện Blade
routes/              Khai báo đường dẫn của website
storage/             Log, cache và tệp người dùng tải lên
tests/               Mã kiểm thử
```

## Lưu ý bảo mật

- Không commit file `.env` lên GitHub.
- Không đưa API key, mật khẩu email, mật khẩu MySQL hoặc webhook token vào mã nguồn.
- Chỉ chia sẻ `.env.example` với các giá trị trống hoặc minh họa.
- Khi triển khai thật, đặt `APP_DEBUG=false` và sử dụng mật khẩu mạnh.

## Tác giả

- **Trần Hồng Quân**
- Mã sinh viên: **2022605308**
- Lớp: **KHMT02**
