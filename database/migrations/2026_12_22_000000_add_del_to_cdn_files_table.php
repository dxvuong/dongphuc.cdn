<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * del: 0 = đang dùng, 1 = web chính đã xoá file (record bên web chính không còn).
     * File thật trên CDN vẫn giữ, chỉ đánh dấu để tra cứu / dọn dẹp sau.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('cdn_files', 'del')) {
            Schema::table('cdn_files', function (Blueprint $table) {
                $table->tinyInteger('del')->default(0)->index()->after('uploaded_by');
                $table->timestamp('deleted_at')->nullable()->after('del');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('cdn_files', 'del')) {
            Schema::table('cdn_files', function (Blueprint $table) {
                $table->dropIndex(['del']);
                $table->dropColumn(['del', 'deleted_at']);
            });
        }
    }
};
