<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Загруженные файлы. Сам файл лежит в storage/app/uploads,
     * в таблице хранятся его метаданные.
     */
    public function up(): void
    {
        Schema::create('uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('token', 32)->unique();          // код для ссылки /files/{token}
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('original_name');                 // имя файла у пользователя
            $table->string('path');                          // путь в хранилище
            $table->string('mime_type', 150)->nullable();
            $table->string('extension', 20)->nullable();
            $table->unsignedBigInteger('size');              // размер в байтах
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->string('moderation_comment')->nullable(); // причина отклонения
            $table->boolean('is_public')->default(true);     // показывать в каталоге
            $table->unsignedInteger('downloads_count')->default(0);
            $table->timestamps();

            $table->index(['status', 'is_public']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uploads');
    }
};
