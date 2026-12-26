<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instagram_account_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 255);
            $table->enum('format', ['foto', 'carousel', 'reels'])->default('foto');
            $table->enum('status', ['ide', 'draf', 'siap', 'tayang', 'batal'])->default('ide');
            $table->text('brief')->nullable();
            $table->text('caption')->nullable();
            $table->json('hashtags')->nullable();
            $table->string('pic', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('scheduled_for')->nullable();
            $table->timestamps();

            $table->index('scheduled_for');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_plans');
    }
};
