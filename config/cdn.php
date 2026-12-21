<?php

$csv = static fn ($value): array => array_values(array_filter(array_map('trim', explode(',', (string) $value)), 'strlen'));

return [

    /*
    |--------------------------------------------------------------------------
    | Thư mục gốc lưu file
    |--------------------------------------------------------------------------
    | Mặc định là thư mục public/ của bộ CDN, để Apache/LiteSpeed phát file
    | trực tiếp: file "images/donhang/1/design/a.jpg" sẽ nằm ở
    | public/images/donhang/1/design/a.jpg và có link CDN_URL/images/donhang/1/design/a.jpg
    | (giữ nguyên cấu trúc như public/ của web chính).
    */
    'root' => rtrim(env('CDN_ROOT') ?: public_path(), '/'),

    // Domain phát file, ví dụ https://cdn.tenmien.com
    'url' => rtrim(env('CDN_URL') ?: env('APP_URL', 'http://localhost'), '/'),

    // Chỉ cho phép ghi vào các thư mục cấp 1 này (giống public/ của web chính)
    'allowed_dirs' => $csv(env('CDN_ALLOWED_DIRS', 'images,uploads,download')),

    // Rỗng = cho phép mọi đuôi file trừ danh sách cấm bên dưới
    'allowed_extensions' => $csv(strtolower((string) env('CDN_ALLOWED_EXTENSIONS', ''))),

    // Đuôi file luôn bị cấm (kiểm tra cả đuôi kép như a.php.jpg)
    'blocked_extensions' => [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht', 'phps', 'pgif', 'inc',
        'shtml', 'cgi', 'pl', 'py', 'sh', 'bash', 'asp', 'aspx', 'jsp', 'jspx', 'htaccess', 'htpasswd', 'ini',
    ],

    // Dung lượng tối đa 1 file (MB), áp dụng cho cả upload thường và upload chia nhỏ
    'max_size_mb' => (int) env('CDN_MAX_SIZE_MB', 2048),

    /*
    |--------------------------------------------------------------------------
    | Xác thực
    |--------------------------------------------------------------------------
    | api_keys: khóa cho server gọi server (web chính), phân tách bằng dấu phẩy.
    | signing_secret: khóa bí mật để ký token upload ngắn hạn cho trình duyệt.
    */
    'api_keys' => $csv(env('CDN_API_KEYS', '')),
    'signing_secret' => (string) env('CDN_SIGNING_SECRET', ''),
    'token_max_ttl' => (int) env('CDN_TOKEN_MAX_TTL', 86400),

    // Upload chia nhỏ
    'chunk_dir' => storage_path('app/chunks'),
    'chunk_max_parts' => 10000,
    'chunk_expire_hours' => (int) env('CDN_CHUNK_EXPIRE_HOURS', 24),

    // File zip tạo ra để tải nhiều file một lần
    'zip_dir' => trim((string) env('CDN_ZIP_DIR', 'download/zip'), '/'),
    'zip_expire_hours' => (int) env('CDN_ZIP_EXPIRE_HOURS', 24),

    // Xóa cả thư mục chỉ cho phép khi sâu ít nhất N cấp (images/donhang/123 = 3 cấp)
    'delete_dir_min_depth' => 3,

    'dir_permission' => 0755,
    'file_permission' => 0644,
];
