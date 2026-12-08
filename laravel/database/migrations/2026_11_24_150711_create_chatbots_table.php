<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Menyimpan potongan teks PDF Kemenkes + vektor embedding
        Schema::create('knowledge_chunks', function (Blueprint $table) {
            $table->id();
            $table->string('source_document'); // 'Buku KIA 2024' | 'PGS Bumil Busui 2021'
            $table->string('category')->index(); // 'mpasi', 'kehamilan', 'menyusui', 'gizi_seimbang', 'tanda_bahaya'
            $table->string('page_reference')->nullable(); // Contoh: 'Hal. 42-43'
            $table->longText('content');
            $table->json('embedding'); // Array float 768 dimensi dari Gemini text-embedding-004
            $table->timestamps();
        });

        // 2. Sesi obrolan pengguna
        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_user')->constrained('users')->cascadeOnDelete();
            $table->foreignId('id_anak')->nullable()->constrained('data_anak')->nullOnDelete();
            $table->string('title')->default('Konsultasi Gizi & Tumbuh Kembang');
            $table->timestamps();
        });

        // 3. Pesan dalam sesi obrolan
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_session_id')->constrained('chat_sessions')->cascadeOnDelete();
            $table->enum('role', ['user', 'model']);
            $table->longText('message');
            $table->json('sources')->nullable(); // Menyimpan referensi halaman PDF yang dipakai
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_sessions');
        Schema::dropIfExists('knowledge_chunks');
    }
};