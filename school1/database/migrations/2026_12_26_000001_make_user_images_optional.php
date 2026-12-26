<?php

use App\Support\AcademicIntegrityCheck;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        (new AcademicIntegrityCheck)->ensureCanMigrate();

        Schema::table('users', function (Blueprint $table) {
            $table->string('image')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNull('image')->exists()) {
            throw new RuntimeException('Cannot restore the required image column while users have no image. Keep the nullable column or resolve those rows explicitly before retrying.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('image')->nullable(false)->change();
        });
    }
};
