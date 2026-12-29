<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tạo bảng bài viết tin tức / blog (posts)
    public function up(): void
{
    Schema::create('posts', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // Tác giả bài viết
        $table->string('title');
        $table->string('slug')->unique();
        $table->string('thumbnail')->nullable();
        $table->text('summary')->nullable();
        $table->longText('content');
        $table->boolean('is_published')->default(true); // Trạng thái xuất bản
        $table->timestamp('published_at')->nullable();
        $table->timestamps();
    });
}

// Xóa bảng posts khi rollback
public function down(): void
{
    Schema::dropIfExists('posts');
}
};
