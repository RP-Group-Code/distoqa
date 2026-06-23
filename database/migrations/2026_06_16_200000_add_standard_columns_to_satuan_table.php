<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('satuan', function (Blueprint $table) {
            if (! Schema::hasColumn('satuan', 'jenis_penggunaan')) {
                $table->string('jenis_penggunaan')->nullable()->after('nama');
            }

            if (! Schema::hasColumn('satuan', 'keterangan_standar')) {
                $table->text('keterangan_standar')->nullable()->after('jenis_penggunaan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('satuan', function (Blueprint $table) {
            $dropColumns = array_filter([
                Schema::hasColumn('satuan', 'keterangan_standar') ? 'keterangan_standar' : null,
                Schema::hasColumn('satuan', 'jenis_penggunaan') ? 'jenis_penggunaan' : null,
            ]);

            if (! empty($dropColumns)) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
