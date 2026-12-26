<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zoom_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kelas', 30)->default('PWEB-01')->comment('Kode Kelas Mata Kuliah');
            $table->string('title', 150)->comment('Nama Mata Kuliah');
            $table->integer('pertemuan_ke')->default(1)->comment('Nomor Pertemuan Perkuliahan (1-16)');
            $table->string('materi', 255)->comment('Nama Materi / Pokok Bahasan Saat Itu');
            $table->string('meeting_id', 50)->comment('ID Meeting Zoom (Auto-Generated)');
            $table->text('join_url')->nullable()->comment('Link Zoom Otomatis untuk Mahasiswa');
            $table->string('passcode', 50)->nullable();
            $table->foreignId('dosen_id')->constrained('users')->onDelete('cascade');
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zoom_sessions');
    }
};
