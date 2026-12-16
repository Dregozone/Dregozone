<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->timestamp('live_notified_at')->nullable()->after('published_at');
        });

        // Posts already live went live before these emails existed: mark them so the first run
        // doesn't send one for every old post.
        DB::table('blog_posts')
            ->where('status', 'published')
            ->where('published_at', '<=', now())
            ->update(['live_notified_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropColumn('live_notified_at');
        });
    }
};
