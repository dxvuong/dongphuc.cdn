<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Nhật ký file đang lưu trên CDN (để thống kê / tra cứu).
 * File thật vẫn là nguồn chính; bảng này chỉ là chỉ mục.
 */
class CdnFile extends Model
{
    protected $fillable = ['path_hash', 'path', 'size', 'mime', 'original_name', 'uploaded_by'];

    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public static function hashPath(string $path): string
    {
        return hash('sha256', $path);
    }
}
