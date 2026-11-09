<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pegawai', function (Blueprint $table) {
            $table->foreignId('cabang_id')->nullable()->after('jabatan_id')->constrained('cabang')->restrictOnDelete();
        });

        // Link exact existing names only; other legacy labels are preserved.
        foreach (DB::table('cabang')->whereNull('deleted_at')->get(['id', 'nama']) as $branch) {
            DB::table('pegawai')->whereNull('cabang_id')
                ->whereRaw('LOWER(TRIM(branch)) = ?', [mb_strtolower(trim($branch->nama))])
                ->update(['cabang_id' => $branch->id]);
        }
    }

    public function down(): void
    {
        Schema::table('pegawai', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cabang_id');
        });
    }
};
