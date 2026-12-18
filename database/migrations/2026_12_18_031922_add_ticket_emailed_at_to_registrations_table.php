<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->timestamp('ticket_emailed_at')->nullable()->after('paid_at');
        });

        // Before this column existed, a paid registration always had its e-ticket emailed.
        DB::table('registrations')->whereNotNull('paid_at')->update(['ticket_emailed_at' => DB::raw('paid_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn('ticket_emailed_at');
        });
    }
};
