<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('classes')->select('classeID')->orderBy('classeID')->lockForUpdate()->get();

            DB::table('classes')->update([
                'nbrStud' => DB::raw("(SELECT COUNT(*) FROM users WHERE users.classeID = classes.classeID AND users.role = 'student')"),
            ]);
        }, 5);
    }

    public function down(): void
    {
        // Keep the corrected counts rather than restoring stale values.
    }
};
