<?php

namespace App\Support;

/**
 * Mô tả các API để hiển thị ở trang admin "Tài liệu API".
 * Khi thêm/sửa route trong routes/api.php nhớ cập nhật ở đây.
 */
final class ApiDocs
{
    /** @return array<int, array{title: string, auth: string, endpoints: array<int, array<string, mixed>>}> */
    public static function groups(): array
    {
        return [
            [
                'title' => 'Upload',
                'auth' => 'API key hoặc token upload',
                'endpoints' => [
                    [
                        'method' => 'POST', 'uri' => '/api/files/upload',
                        'summary' => 'Upload 1 file (multipart) hoặc nội dung base64. Lưu đúng thư mục + tên gửi lên.',
                        'params' => [
                            ['file', 'file', 'File upload. Bắt buộc nếu không gửi content_base64'],
                            ['content_base64', 'string', 'Nội dung base64, nhận cả dạng data:image/png;base64,...'],
                            ['path', 'string', 'Đường dẫn đầy đủ, vd images/donhang/123/design/abc.jpg'],
                            ['dir', 'string', 'Thư mục (dùng khi không gửi path)'],
                            ['name', 'string', 'Tên file. Không gửi thì giữ tên file gốc'],
                            ['overwrite', '0|1', 'Ghi đè nếu đã tồn tại (mặc định 1)'],
                            ['table_name', 'string', 'Tùy chọn: table nguồn bên web chính "<database>.<table>", vd manhnguyen_tramdongphuc.don_hang_file_di_so_do'],
                            ['table_id', 'int', 'Tùy chọn: id record nguồn, vd 231'],
                        ],
                        'example' => "curl -H 'X-Api-Key: KEY' -F file=@abc.jpg -F path=images/donhang/123/design/abc.jpg {base}/api/files/upload",
                    ],
                    [
                        'method' => 'POST', 'uri' => '/api/files/upload-many',
                        'summary' => 'Upload nhiều file vào 1 thư mục.',
                        'params' => [
                            ['dir', 'string', 'Thư mục đích (bắt buộc)'],
                            ['files[]', 'file[]', 'Danh sách file (bắt buộc)'],
                            ['names[]', 'string[]', 'Tên tương ứng từng file (tùy chọn)'],
                            ['overwrite', '0|1', 'Mặc định 1'],
                            ['table_name', 'string', 'Tùy chọn: table nguồn bên web chính'],
                            ['table_ids[]', 'int[]', 'Tùy chọn: id record nguồn tương ứng từng file'],
                        ],
                        'example' => "curl -H 'X-Api-Key: KEY' -F dir=images/thanhtoan -F 'files[]=@a.jpg' -F 'files[]=@b.jpg' {base}/api/files/upload-many",
                    ],
                    [
                        'method' => 'POST', 'uri' => '/api/files/chunk',
                        'summary' => 'Upload file nặng theo từng phần, gửi lần lượt. Phần cuối trả completed: true. Hỗ trợ tham số Dropzone (dzuuid, dzchunkindex, dztotalchunkcount).',
                        'params' => [
                            ['upload_id', 'string', 'Mã duy nhất cho 1 file (8-64 ký tự a-z0-9-_)'],
                            ['index', 'int', 'Thứ tự phần, bắt đầu từ 0'],
                            ['total', 'int', 'Tổng số phần'],
                            ['file', 'file', 'Nội dung phần'],
                            ['path | dir + name', 'string', 'Đường dẫn file đích. Không gửi name thì lấy tên file gốc'],
                            ['overwrite', '0|1', 'Mặc định 1'],
                            ['table_name', 'string', 'Tùy chọn: table nguồn bên web chính "<database>.<table>", vd manhnguyen_tramdongphuc.don_hang_file_di_so_do'],
                            ['table_id', 'int', 'Tùy chọn: id record nguồn, vd 231'],
                        ],
                        'example' => "curl -H 'X-Api-Key: KEY' -F upload_id=abc12345 -F index=0 -F total=3 -F path=uploads/file/big.zip -F file=@part0 {base}/api/files/chunk",
                    ],
                ],
            ],
            [
                'title' => 'Quản lý file',
                'auth' => 'Chỉ API key',
                'endpoints' => [
                    [
                        'method' => 'GET', 'uri' => '/api/ping',
                        'summary' => 'Kiểm tra kết nối, dung lượng ổ còn trống, giới hạn upload của PHP.',
                        'params' => [],
                        'example' => "curl -H 'X-Api-Key: KEY' {base}/api/ping",
                    ],
                    [
                        'method' => 'GET', 'uri' => '/api/files/info',
                        'summary' => 'Thông tin 1 file (exists, size, mime, url...).',
                        'params' => [['path', 'string', 'Đường dẫn file']],
                        'example' => "curl -H 'X-Api-Key: KEY' '{base}/api/files/info?path=images/donhang/123/design/abc.jpg'",
                    ],
                    [
                        'method' => 'POST', 'uri' => '/api/files/exists',
                        'summary' => 'Kiểm tra nhiều file một lần (thay cho file_exists).',
                        'params' => [['paths[]', 'string[]', 'Tối đa 1000 đường dẫn']],
                        'example' => "curl -H 'X-Api-Key: KEY' -d 'paths[]=images/a.jpg' -d 'paths[]=images/b.jpg' {base}/api/files/exists",
                    ],
                    [
                        'method' => 'GET', 'uri' => '/api/files/list',
                        'summary' => 'Danh sách file và thư mục con.',
                        'params' => [['dir', 'string', 'Thư mục'], ['recursive', '0|1', 'Lấy cả thư mục con']],
                        'example' => "curl -H 'X-Api-Key: KEY' '{base}/api/files/list?dir=images/donhang/123&recursive=1'",
                    ],
                    [
                        'method' => 'GET', 'uri' => '/api/files/download',
                        'summary' => 'Trả về nội dung file (web chính lấy file về xử lý).',
                        'params' => [['path', 'string', 'Đường dẫn file'], ['name', 'string', 'Tên file khi tải (tùy chọn)'], ['inline', '0|1', 'Hiển thị thay vì tải']],
                        'example' => "curl -H 'X-Api-Key: KEY' -o abc.jpg '{base}/api/files/download?path=images/donhang/123/design/abc.jpg'",
                    ],
                    [
                        'method' => 'POST', 'uri' => '/api/files/delete',
                        'summary' => 'Xoá mềm 1 hoặc nhiều file: chỉ ghi cdn_files.deleted_at, file thật vẫn giữ trên CDN.',
                        'params' => [['path', 'string', '1 file'], ['paths[]', 'string[]', 'Nhiều file']],
                        'example' => "curl -H 'X-Api-Key: KEY' -d path=images/donhang/123/design/abc.jpg {base}/api/files/delete",
                    ],
                    [
                        'method' => 'POST', 'uri' => '/api/files/mark-deleted',
                        'summary' => 'Web chính đã xoá file: ghi thời điểm xoá vào cdn_files.deleted_at, KHÔNG xoá file thật. Trả về { path: true/false }.',
                        'params' => [['path', 'string', '1 file'], ['paths[]', 'string[]', 'Nhiều file']],
                        'example' => "curl -H 'X-Api-Key: KEY' -d path=images/donhang/123/file-di-so-do/abc.rar {base}/api/files/mark-deleted",
                    ],
                    [
                        'method' => 'POST', 'uri' => '/api/files/delete-dir',
                        'summary' => 'Xoá mềm mọi file trong thư mục (ghi deleted_at, file thật vẫn giữ). Chỉ cho phép từ 3 cấp trở lên (vd images/donhang/123).',
                        'params' => [['dir', 'string', 'Thư mục cần xóa']],
                        'example' => "curl -H 'X-Api-Key: KEY' -d dir=images/donhang/123 {base}/api/files/delete-dir",
                    ],
                    [
                        'method' => 'POST', 'uri' => '/api/files/move',
                        'summary' => 'Copy sang đường dẫn mới + xoá mềm đường dẫn cũ (file cũ vẫn giữ trên ổ đĩa).',
                        'params' => [['from', 'string', 'Đường dẫn cũ'], ['to', 'string', 'Đường dẫn mới'], ['overwrite', '0|1', 'Mặc định 1']],
                        'example' => "curl -H 'X-Api-Key: KEY' -d from=images/a.jpg -d to=images/b.jpg {base}/api/files/move",
                    ],
                    [
                        'method' => 'POST', 'uri' => '/api/files/copy',
                        'summary' => 'Sao chép file.',
                        'params' => [['from', 'string', 'File nguồn'], ['to', 'string', 'File đích'], ['overwrite', '0|1', 'Mặc định 1']],
                        'example' => "curl -H 'X-Api-Key: KEY' -d from=images/a.jpg -d to=images/copy/a.jpg {base}/api/files/copy",
                    ],
                    [
                        'method' => 'POST', 'uri' => '/api/files/zip',
                        'summary' => 'Nén nhiều file để tải 1 lần, trả về url. File zip tự xóa sau CDN_ZIP_EXPIRE_HOURS giờ.',
                        'params' => [['paths[]', 'string[]', 'Danh sách file'], ['dir', 'string', 'Hoặc nén cả thư mục'], ['name', 'string', 'Tên file zip']],
                        'example' => "curl -H 'X-Api-Key: KEY' -d dir=images/donhang/123 -d name=don-123.zip {base}/api/files/zip",
                    ],
                    [
                        'method' => 'POST', 'uri' => '/api/tokens',
                        'summary' => 'Tạo token upload ngắn hạn cho trình duyệt (chỉ upload được trong dir).',
                        'params' => [['dir', 'string', 'Thư mục được phép upload'], ['ttl', 'int', 'Số giây hiệu lực (mặc định 3600)'], ['overwrite', '0|1', 'Cho phép ghi đè']],
                        'example' => "curl -H 'X-Api-Key: KEY' -d dir=images/donhang/123 -d ttl=3600 {base}/api/tokens",
                    ],
                ],
            ],
        ];
    }
}
