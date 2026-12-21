<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Nhật ký file đang lưu trên CDN (để thống kê / tra cứu).
 * File thật vẫn là nguồn chính; bảng này chỉ là chỉ mục.
 */
class CdnFile extends Model
{
    protected $fillable = ['path_hash', 'path', 'size', 'mime', 'original_name', 'uploaded_by', 'table_name', 'table_id', 'del', 'deleted_at'];

    protected function casts(): array
    {
        return ['size' => 'integer', 'table_id' => 'integer', 'del' => 'integer', 'deleted_at' => 'datetime'];
    }

    public static function hashPath(string $path): string
    {
        return hash('sha256', $path);
    }
}
