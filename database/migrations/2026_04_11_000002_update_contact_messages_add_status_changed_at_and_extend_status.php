<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add status_changed_at and extend status enum on the contact_messages table.
     */
    public function up(): void
    {
        $this->allowStatuses(['new', 'read', 'replied', 'ignored', 'actioned', 'archived']);

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->timestamp('status_changed_at')->nullable()->after('metadata');
        });
    }

    public function down(): void
    {
        $this->allowStatuses(['new', 'read', 'replied', 'archived']);

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropColumn('status_changed_at');
        });
    }

    /**
     * Postgres can't change an enum column with ->change() (Laravel writes a check constraint
     * into ALTER COLUMN, which Postgres rejects), so there the constraint is swapped by hand.
     * Every other database (MySQL on Forge, SQLite locally) keeps the original ->change().
     *
     * @param  list<string>  $statuses
     */
    private function allowStatuses(array $statuses): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $allowed = collect($statuses)->map(fn (string $status) => "'{$status}'")->implode(', ');

            DB::statement('alter table contact_messages drop constraint if exists contact_messages_status_check');
            DB::statement("alter table contact_messages add constraint contact_messages_status_check check (status in ({$allowed}))");

            return;
        }

        Schema::table('contact_messages', function (Blueprint $table) use ($statuses) {
            $table->enum('status', $statuses)->default('new')->change();
        });
    }
};
