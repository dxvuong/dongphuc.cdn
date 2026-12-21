<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bỏ cột del (thừa, đã dùng deleted_at: có giá trị = web chính đã xoá file).
     * Chỉ chạy khi server đã từng chạy bản migration cũ có cột del.
     */
    public function up(): void
    {
        if (Schema::hasColumn('cdn_files', 'del')) {
            // chuyển dữ liệu cũ: del = 1 mà chưa có deleted_at thì lấy thời điểm cập nhật
            DB::table('cdn_files')->where('del', 1)->whereNull('deleted_at')->update(['deleted_at' => DB::raw('updated_at')]);

            Schema::table('cdn_files', function (Blueprint $table) {
                $table->dropIndex(['del']);
                $table->dropColumn('del');
            });
        }

        if (! collect(Schema::getIndexes('cdn_files'))->contains(fn ($index) => $index['columns'] === ['deleted_at'])) {
            Schema::table('cdn_files', function (Blueprint $table) {
                $table->index('deleted_at');
            });
        }
    }

    public function down(): void
    {
        // không khôi phục cột del
    }
};
