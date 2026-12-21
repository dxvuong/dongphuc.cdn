# CDN lưu hình ảnh & file cho web sản xuất

Bộ Laravel 13 chạy trên VPS storage. Web chính (`sanxuat`) gọi API để gửi, lấy, xóa hình ảnh và file.
File được lưu **đúng thư mục và tên file** mà web chính gửi lên, trong thư mục `public/` của bộ CDN.

| Web chính hiện tại | Trên CDN |
|---|---|
| `public/images/donhang/123/design/abc.jpg` | `public/images/donhang/123/design/abc.jpg` |
| `https://tenmien.com/images/donhang/123/design/abc.jpg` | `https://cdn.tenmien.com/images/donhang/123/design/abc.jpg` |

Hình và file được Apache/LiteSpeed phát trực tiếp từ ổ đĩa. Laravel chỉ xử lý các request `/api/*`.

---

## 1. Cài đặt trên cPanel

**Yêu cầu:** PHP 8.3 trở lên, có các extension `pdo_mysql`, `zip`, `fileinfo`, `mbstring`.

1. **Tạo subdomain** `cdn.tenmien.com` và trỏ **Document Root** vào `/home/USER/cdn/public`.
2. **Upload source** lên `/home/USER/cdn`. Không upload thư mục `vendor` mà chạy lệnh ở bước 4. Nếu cPanel không có Terminal thì upload cả `vendor`.
3. **Tạo database MySQL** và user: cPanel → MySQL Databases, cấp quyền ALL PRIVILEGES.
4. **Mở Terminal** (cPanel → Terminal, hoặc SSH) và chạy:
   ```bash
   cd ~/cdn
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   php artisan key:generate
   php artisan cdn:make-key        # tạo CDN_API_KEYS và CDN_SIGNING_SECRET
   ```
5. **Sửa `.env`:**
   - `APP_URL`, `CDN_URL` = `https://cdn.tenmien.com`
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - `CDN_API_KEYS`, `CDN_SIGNING_SECRET`: dán giá trị vừa tạo ở bước 4
   - `CDN_CORS_ORIGINS=https://tenmien.com,https://www.tenmien.com` (domain web chính)
6. **Tạo bảng và cache cấu hình:**
   ```bash
   php artisan migrate --force
   php artisan config:cache && php artisan route:cache
   chmod -R 775 storage bootstrap/cache
   ```
7. **Cron** (cPanel → Cron Jobs, chạy mỗi phút) để tự dọn upload dở dang và file zip cũ:
   ```
   * * * * * cd /home/USER/cdn && php artisan schedule:run >> /dev/null 2>&1
   ```
8. **PHP** (cPanel → MultiPHP INI Editor) cho domain cdn:
   ```
   upload_max_filesize = 512M
   post_max_size = 520M
   max_execution_time = 600
   max_input_time = 600
   memory_limit = 512M
   ```
   File lớn hơn giới hạn này thì dùng API upload chia nhỏ (`/api/files/chunk`).
9. **SSL:** cPanel → SSL/TLS Status → Run AutoSSL cho `cdn.tenmien.com`.
10. **Kiểm tra:**
    ```bash
    curl -H "X-Api-Key: KEY" https://cdn.tenmien.com/api/ping
    ```

### Chuyển file cũ từ web chính sang

Chạy trên VPS storage, kéo thẳng từ VPS chính về:

```bash
rsync -avh --progress root@IP_VPS_CHINH:/duong-dan/sanxuat/public/images/  ~/cdn/public/images/
rsync -avh --progress root@IP_VPS_CHINH:/duong-dan/sanxuat/public/uploads/ ~/cdn/public/uploads/
php artisan cdn:index          # ghi các file vừa copy vào bảng cdn_files
```

Lưu ý: `public/images` của web chính có lẫn hình giao diện (logo, icon…). Copy sang cũng không sao.

### Lệnh artisan

| Lệnh | Công dụng |
|---|---|
| `php artisan cdn:make-key` | Tạo API key và signing secret |
| `php artisan cdn:index [dir] [--prune]` | Quét ổ đĩa, ghi vào bảng `cdn_files`. `--prune` xóa bản ghi của file không còn tồn tại |
| `php artisan cdn:admin email` | Tạo tài khoản admin / đổi mật khẩu |
| `php artisan cdn:cleanup` | Xóa upload chia nhỏ dở dang và file zip hết hạn (đã tự chạy mỗi giờ qua cron) |

---

## CDN luôn giữ file

Không có thao tác nào xóa file thật của người dùng:
- **Xóa** (`delete`, `delete-dir`, `mark-deleted`, `move`) chỉ ghi thời điểm vào `cdn_files.deleted_at`. File vẫn nằm nguyên trên ổ và link vẫn mở được.
- **Upload trùng đường dẫn + tên file** (mặc định `overwrite=1`) thì ghi đè trực tiếp lên file cũ.
- Chỉ có file tạm bị dọn: các phần upload chia nhỏ dở dang và file zip tạo ra để tải nhiều file (`download/zip`).

---

## 2. Xác thực

- **Web chính gọi server-to-server:** gửi header `X-Api-Key: <CDN_API_KEYS>` (hoặc `Authorization: Bearer <key>`). Có toàn quyền.
- **Trình duyệt upload thẳng lên CDN:** web chính xin token qua `POST /api/tokens`, rồi trình duyệt gửi `Authorization: Bearer <token>`. Token chỉ dùng được cho các API upload, chỉ ghi được trong thư mục ghi trong token, và có hạn dùng.

Mọi response đều là JSON. Thành công trả `{"success": true, ...}`. Lỗi dữ liệu trả HTTP 422 dạng `{"message": "...", "errors": {...}}`. Sai key trả 401.

**Quy tắc đường dẫn:**
- Luôn là đường dẫn tương đối, bắt đầu bằng một thư mục trong `CDN_ALLOWED_DIRS` (mặc định `images`, `uploads`, `download`).
- Không được chứa `..` và không được là file/thư mục ẩn.
- Luôn chặn các đuôi file thực thi (`.php`, `.phtml`, `.sh`…), kể cả khi là đuôi kép như `a.php.jpg`.

---

## 3. API

Base URL: `https://cdn.tenmien.com/api`

### Upload (API key hoặc token)

| Method & URL | Tham số | Ghi chú |
|---|---|---|
| `POST /files/upload` | `file` **hoặc** `content_base64`; `path` **hoặc** `dir` + `name`; `overwrite` (mặc định 1); `table_name`, `table_id` (tùy chọn) | Không gửi `name` thì giữ tên file gốc. `content_base64` nhận được cả dạng `data:image/png;base64,...` |
| `POST /files/upload-many` | `dir`, `files[]`, `names[]` (tùy chọn); `table_name`, `table_ids[]` (tùy chọn) | Upload nhiều file vào một thư mục |
| `POST /files/chunk` | `upload_id`, `index` (từ 0), `total`, `file` (một phần), `path` **hoặc** `dir` + `name` (không gửi `name` thì lấy tên file gốc); `table_name`, `table_id` (tùy chọn) | Gửi lần lượt từng phần. Phần cuối trả `completed: true`. Hỗ trợ sẵn tham số của Dropzone (`dzuuid`, `dzchunkindex`, `dztotalchunkcount`) |

`table_name` / `table_id`: record nguồn bên web chính, vd `manhnguyen_tramdongphuc.don_hang_file_di_so_do` + `231`. Chỉ lưu vào `cdn_files` để tra cứu / đối soát, việc khớp file giữa 2 bên vẫn theo `path`.

Response upload:
```json
{"success": true, "file": {"path": "images/donhang/123/design/abc.jpg", "exists": true, "name": "abc.jpg",
 "size": 300000, "mime": "image/jpeg", "modified_at": "2026-12-21T15:22:22+07:00",
 "url": "https://cdn.tenmien.com/images/donhang/123/design/abc.jpg"}}
```

### Quản lý file (chỉ API key)

| Method & URL | Tham số | Ghi chú |
|---|---|---|
| `GET /ping` | – | Kiểm tra kết nối, dung lượng ổ còn trống |
| `GET /files/info` | `path` | Thông tin file (`exists`, `size`, `url`…) |
| `POST /files/exists` | `paths[]` | Kiểm tra nhiều file một lần, thay cho `file_exists()` |
| `GET /files/list` | `dir`, `recursive` (0/1) | Danh sách file và thư mục con |
| `GET /files/download` | `path`, `name` (tùy chọn), `inline` (0/1) | Trả nội dung file (web chính lấy file về để xử lý) |
| `POST /files/delete` | `path` hoặc `paths[]` | Xóa mềm: chỉ ghi `deleted_at`, file thật vẫn giữ |
| `POST /files/mark-deleted` | `path` hoặc `paths[]` | Web chính đã xóa file: ghi thời điểm xóa vào `cdn_files.deleted_at`, **không** xóa file thật |
| `POST /files/delete-dir` | `dir` | Xóa mềm mọi file trong thư mục (file thật vẫn giữ). Chỉ cho phép từ 3 cấp trở lên, ví dụ `images/donhang/123` |
| `POST /files/move` | `from`, `to`, `overwrite` | Copy sang đường dẫn mới + xóa mềm đường dẫn cũ (file cũ vẫn giữ) |
| `POST /files/copy` | `from`, `to`, `overwrite` | Sao chép |
| `POST /files/zip` | `paths[]` **hoặc** `dir`; `name` | Nén file, trả `file.url` để người dùng tải. Tự xóa sau `CDN_ZIP_EXPIRE_HOURS` giờ |
| `POST /tokens` | `dir`, `ttl` (giây, mặc định 3600), `overwrite` | Tạo token upload cho trình duyệt |

---

## 4. Ví dụ gọi từ web chính (Laravel 5.7 / Guzzle 6)

```php
$client = new \GuzzleHttp\Client([
    'base_uri' => 'https://cdn.tenmien.com/api/',
    'headers'  => ['X-Api-Key' => env('CDN_API_KEY'), 'Accept' => 'application/json'],
    'timeout'  => 600,
]);

// Upload: giữ nguyên thư mục + tên như code cũ đang dùng $file->move($path, $name)
$res = $client->post('files/upload', ['multipart' => [
    ['name' => 'file', 'contents' => fopen($request->file('hinh')->getRealPath(), 'r'), 'filename' => $name],
    ['name' => 'path', 'contents' => 'images/donhang/'.$id.'/design/'.$name],
]]);
$url = json_decode($res->getBody(), true)['file']['url'];

// Xóa
$client->post('files/delete', ['form_params' => ['path' => 'images/donhang/'.$id.'/design/'.$name]]);

// Kiểm tra tồn tại
$client->post('files/exists', ['form_params' => ['paths' => ['images/a.jpg', 'images/b.jpg']]]);
```

### Upload thẳng từ trình duyệt (file nặng, không đi qua VPS chính)

1. Web chính gọi `POST /api/tokens` với `dir=images/donhang/123`, rồi đưa `token` xuống view.
2. Trình duyệt dùng Dropzone:
   ```js
   new Dropzone('#upload', {
       url: 'https://cdn.tenmien.com/api/files/chunk',
       headers: { Authorization: 'Bearer ' + token },
       params: { dir: 'images/donhang/123/design' },   // tên file = tên gốc; muốn đổi tên thì gửi thêm name
       chunking: true, forceChunking: true, chunkSize: 10 * 1024 * 1024,
       maxFilesize: 2048,
   });
   ```
   Dropzone gửi kèm tên file gốc trong từng phần, nên chỉ cần `dir`. Muốn đặt tên khác thì gửi thêm `name`.
3. Khi nhận `completed: true`, gửi `file.path` về web chính để lưu vào DB.

Web chính cũng có thể tự ký token mà không cần gọi API, dùng cùng `CDN_SIGNING_SECRET`:
```php
$b64 = function ($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); };
$payload = $b64(json_encode(['p' => 'images/donhang/123', 'e' => time() + 3600, 'o' => 1], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
$token = $payload.'.'.$b64(hash_hmac('sha256', $payload, env('CDN_SIGNING_SECRET'), true));
```

---

## 5. Cấu trúc code

| File | Vai trò |
|---|---|
| `config/cdn.php` | Toàn bộ cấu hình (đọc từ `.env`) |
| `app/Support/CdnPath.php` | Kiểm tra đường dẫn: chặn `..`, file ẩn, đuôi nguy hiểm, thư mục không được phép |
| `app/Support/UploadToken.php` | Tạo và kiểm tra token upload |
| `app/Http/Middleware/AuthenticateCdn.php` | Xác thực API key / token |
| `app/Services/FileStore.php` | Ghi, xóa, di chuyển, copy, liệt kê file, ghi nhật ký vào `cdn_files` |
| `app/Http/Controllers/Api/UploadController.php` | Upload thường, nhiều file, base64, chia nhỏ |
| `app/Http/Controllers/Api/FileController.php` | info, exists, list, download, delete, move, copy, zip, tokens, ping |
| `database/migrations/*_create_cdn_files_table.php` | Bảng nhật ký file |
| `public/.htaccess` | Chặn chạy script trong thư mục upload, cache hình, CORS cho hình |

Session, cache và queue đều lưu trong MySQL (bảng `sessions`, `cache`, `cache_locks`, `jobs`… do migration mặc định của Laravel tạo).
Bảng `cdn_files` chỉ là nhật ký phục vụ tra cứu: nếu DB lỗi, upload vẫn thành công và lỗi được ghi vào `storage/logs`.

---

## 6. Trang admin

Địa chỉ: `https://cdn.tenmien.com/admin`. Đăng nhập bằng tài khoản trong bảng `users`, session lưu trong DB.

**Tạo tài khoản** (chạy lại với email cũ để đổi mật khẩu):
```bash
php artisan cdn:admin admin@tenmien.com --name="Admin"
```

| Trang | Chức năng |
|---|---|
| Tổng quan `/admin` | Dung lượng ổ đĩa, số file và tổng dung lượng (bảng `cdn_files`), upload gần đây, cấu hình PHP, log mới nhất |
| Thư mục & file `/admin/files` | Duyệt thư mục, xem ảnh thumbnail, lọc theo tên, sắp xếp theo tên/mới nhất, copy link, tải file. Mỗi trang 100 mục |
| Tìm file `/admin/files/search` | Tìm theo đường dẫn/tên trong bảng `cdn_files` |
| Log `/admin/logs` | Xem log Laravel theo file, lọc theo mức (error, warning…), tìm nội dung, xem stack trace, tải hoặc xóa file log |
| Tài liệu API `/admin/api` | Mô tả từng API, ví dụ `curl`, trạng thái cấu hình (API key, secret, CORS) và danh sách route thực tế |

Log ghi mỗi ngày 1 file (`storage/logs/laravel-YYYY-MM-DD.log`) và chỉ giữ 10 ngày gần nhất. Đổi số ngày bằng `LOG_DAILY_DAYS` trong `.env`.

Đăng nhập sai 5 lần sẽ bị khóa 5 phút theo email + IP.
Khi thêm/sửa API, cập nhật phần mô tả trong `app/Support/ApiDocs.php`.
