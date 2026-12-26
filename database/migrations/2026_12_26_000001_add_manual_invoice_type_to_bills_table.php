<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->enum('service_type', ['domain', 'hosting', 'ssl_certificate', 'eims_fee', 'manual_invoice'])->change();
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->string('invoice_type', 50)->nullable()->after('service_type');
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn('invoice_type');
        });

        Schema::table('bills', function (Blueprint $table) {
            $table->enum('service_type', ['domain', 'hosting', 'ssl_certificate', 'eims_fee'])->change();
        });
    }
};
