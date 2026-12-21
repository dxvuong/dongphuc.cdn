<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * deleted_at: NULL = đang dùng, có giá trị = thời điểm web chính đã xoá file (record bên web chính không còn).
     * File thật trên CDN vẫn giữ, chỉ đánh dấu để tra cứu / dọn dẹp sau.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('cdn_files', 'deleted_at')) {
            Schema::table('cdn_files', function (Blueprint $table) {
                $table->timestamp('deleted_at')->nullable()->index()->after('uploaded_by');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('cdn_files', 'deleted_at')) {
            Schema::table('cdn_files', function (Blueprint $table) {
                $table->dropColumn('deleted_at');
            });
        }
    }
};
