<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Double opt-in: subscribers confirm by email. Everyone already on the list is treated as
 * confirmed (from when they subscribed), so nobody is dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->timestamp('confirmed_at')->nullable()->after('subscribed_at');
            $table->string('consent_ip_hash', 64)->nullable()->after('confirmed_at');
        });

        DB::table('newsletter_subscribers')
            ->whereNull('confirmed_at')
            ->update(['confirmed_at' => DB::raw('subscribed_at')]);
    }

    public function down(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->dropColumn(['confirmed_at', 'consent_ip_hash']);
        });
    }
};
