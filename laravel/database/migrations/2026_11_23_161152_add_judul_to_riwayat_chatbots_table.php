<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riwayat_chatbots', function (Blueprint $table) {
            $table->string('judul')->nullable()->after('session_id');
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_chatbots', function (Blueprint $table) {
            $table->dropColumn('judul');
        });
    }
};