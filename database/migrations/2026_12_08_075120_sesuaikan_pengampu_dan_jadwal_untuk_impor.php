<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guru', function (Blueprint $table) {
            $table->string('kode', 10)->nullable()->unique()->after('user_id');
        });

        Schema::table('pengampu', function (Blueprint $table) {
            $table->index('mapel_id', 'pengampu_mapel_id_idx');
            $table->unique(['guru_id', 'mapel_id', 'kelas_id', 'tahun_ajaran_id'], 'pengampu_guru_mapel_kelas_tahun_unique');
            $table->dropUnique(['mapel_id', 'kelas_id', 'tahun_ajaran_id']);
        });

        Schema::table('jadwal', function (Blueprint $table) {
            $table->foreignId('pengampu_id')->nullable()->change();
            $table->foreignId('kelas_id')->nullable()->after('pengampu_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('guru_id')->nullable()->after('kelas_id')->constrained('guru')->nullOnDelete();
            $table->string('kegiatan')->nullable()->after('guru_id');
            $table->time('jam_mulai')->nullable()->change();
            $table->time('jam_selesai')->nullable()->change();
            $table->unsignedTinyInteger('slot_mulai')->nullable()->after('jam_selesai');
            $table->unsignedTinyInteger('slot_selesai')->nullable()->after('slot_mulai');
        });
    }

    public function down(): void
    {
        Schema::table('jadwal', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kelas_id');
            $table->dropConstrainedForeignId('guru_id');
            $table->dropColumn(['kegiatan', 'slot_mulai', 'slot_selesai']);
            $table->time('jam_mulai')->nullable(false)->change();
            $table->time('jam_selesai')->nullable(false)->change();
            $table->foreignId('pengampu_id')->nullable(false)->change();
        });

        Schema::table('pengampu', function (Blueprint $table) {
            $table->unique(['mapel_id', 'kelas_id', 'tahun_ajaran_id']);
            $table->dropUnique('pengampu_guru_mapel_kelas_tahun_unique');
            $table->dropIndex('pengampu_mapel_id_idx');
        });

        Schema::table('guru', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->dropColumn('kode');
        });
    }
};
