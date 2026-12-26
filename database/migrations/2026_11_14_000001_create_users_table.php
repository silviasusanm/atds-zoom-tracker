<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_induk', 25)->unique()->comment('NIM untuk Mahasiswa / NIDN untuk Dosen');
            $table->string('name', 100);
            $table->enum('role', ['mahasiswa', 'dosen'])->default('mahasiswa');
            $table->string('password');
            $table->text('face_descriptor')->nullable()->comment('Vektor 128-dimensi AI Face Recognition (JSON)');
            $table->dateTime('face_registered_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
