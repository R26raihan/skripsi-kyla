<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->text('thumbnail_url')->nullable()->change();
        });

        Schema::table('instagram_accounts', function (Blueprint $table) {
            $table->text('profile_picture_url')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('thumbnail_url', 500)->nullable()->change();
        });

        Schema::table('instagram_accounts', function (Blueprint $table) {
            $table->string('profile_picture_url', 500)->nullable()->change();
        });
    }
};
