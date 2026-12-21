<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cdn_files', function (Blueprint $table) {
            $table->id();
            $table->char('path_hash', 64)->unique();      // sha256 của path, để đánh index
            $table->text('path');                         // vd: images/donhang/123/design/abc.jpg
            $table->unsignedBigInteger('size')->default(0);
            $table->string('mime', 191)->nullable();
            $table->string('original_name')->nullable();  // tên file gốc lúc upload
            $table->string('uploaded_by', 100)->nullable(); // api-key / token / ip
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cdn_files');
    }
};
