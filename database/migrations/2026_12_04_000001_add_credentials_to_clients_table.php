<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('username')->nullable()->after('eims_monthly');
            // Encrypted with APP_KEY, so it needs more room than the plain value.
            $table->text('password')->nullable()->after('username');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['username', 'password']);
        });
    }
};
