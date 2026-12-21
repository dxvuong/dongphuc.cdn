<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nguồn của file bên web chính:
     *  - table_name: "<database>.<table>", vd manhnguyen_tramdongphuc.don_hang_file_di_so_do
     *  - table_id: id của record trong table đó, vd 231
     * Chỉ để tra cứu / đối soát; việc khớp file giữa 2 bên vẫn theo path.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('cdn_files', 'table_name')) {
            Schema::table('cdn_files', function (Blueprint $table) {
                $table->string('table_name', 191)->nullable()->after('uploaded_by');
                $table->unsignedBigInteger('table_id')->nullable()->after('table_name');
                $table->index(['table_name', 'table_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('cdn_files', 'table_name')) {
            Schema::table('cdn_files', function (Blueprint $table) {
                $table->dropIndex(['table_name', 'table_id']);
                $table->dropColumn(['table_name', 'table_id']);
            });
        }
    }
};
