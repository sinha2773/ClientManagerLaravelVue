<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->boolean('is_manual')->default(false)->after('service_type');
            $table->string('manual_attachment_path')->nullable()->after('manual_invoice');
            $table->string('manual_attachment_name')->nullable()->after('manual_attachment_path');
        });
    }

    public function down(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->dropColumn(['is_manual', 'manual_attachment_path', 'manual_attachment_name']);
        });
    }
};
