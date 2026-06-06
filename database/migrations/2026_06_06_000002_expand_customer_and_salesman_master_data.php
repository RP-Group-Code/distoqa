<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salesman', function (Blueprint $table) {
            if (! Schema::hasColumn('salesman', 'nik')) {
                $table->string('nik', 32)->nullable()->after('nama');
            }

            if (! Schema::hasColumn('salesman', 'npwp')) {
                $table->string('npwp', 32)->nullable()->after('nik');
            }

            if (! Schema::hasColumn('salesman', 'tempat_lahir')) {
                $table->string('tempat_lahir')->nullable()->after('npwp');
            }

            if (! Schema::hasColumn('salesman', 'tanggal_lahir')) {
                $table->date('tanggal_lahir')->nullable()->after('tempat_lahir');
            }

            if (! Schema::hasColumn('salesman', 'jenis_kelamin')) {
                $table->string('jenis_kelamin', 20)->nullable()->after('tanggal_lahir');
            }

            if (! Schema::hasColumn('salesman', 'alamat')) {
                $table->text('alamat')->nullable()->after('jenis_kelamin');
            }

            if (! Schema::hasColumn('salesman', 'kontak')) {
                $table->string('kontak', 50)->nullable()->after('alamat');
            }

            if (! Schema::hasColumn('salesman', 'email')) {
                $table->string('email')->nullable()->after('kontak');
            }

            if (! Schema::hasColumn('salesman', 'foto_ktp')) {
                $table->string('foto_ktp')->nullable()->after('email');
            }

            if (! Schema::hasColumn('salesman', 'foto_profile')) {
                $table->string('foto_profile')->nullable()->after('foto_ktp');
            }

            if (! Schema::hasColumn('salesman', 'area')) {
                $table->string('area')->nullable()->after('foto_profile');
            }

            if (! Schema::hasColumn('salesman', 'status')) {
                $table->string('status', 30)->default('active')->after('area');
            }
        });

        Schema::table('customer', function (Blueprint $table) {
            if (! Schema::hasColumn('customer', 'salesman_id')) {
                $table->foreignId('salesman_id')
                    ->nullable()
                    ->after('group_customer_id')
                    ->constrained('salesman')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('customer', 'owner_name')) {
                $table->string('owner_name')->nullable()->after('nama');
            }

            if (! Schema::hasColumn('customer', 'alamat')) {
                $table->text('alamat')->nullable()->after('owner_name');
            }

            if (! Schema::hasColumn('customer', 'nik')) {
                $table->string('nik', 32)->nullable()->after('alamat');
            }

            if (! Schema::hasColumn('customer', 'npwp')) {
                $table->string('npwp', 32)->nullable()->after('nik');
            }

            if (! Schema::hasColumn('customer', 'kontak')) {
                $table->string('kontak', 50)->nullable()->after('npwp');
            }

            if (! Schema::hasColumn('customer', 'email')) {
                $table->string('email')->nullable()->after('kontak');
            }

            if (! Schema::hasColumn('customer', 'foto_ktp')) {
                $table->string('foto_ktp')->nullable()->after('email');
            }

            if (! Schema::hasColumn('customer', 'foto_tempat')) {
                $table->string('foto_tempat')->nullable()->after('foto_ktp');
            }

            if (! Schema::hasColumn('customer', 'status')) {
                $table->string('status', 30)->default('active')->after('foto_tempat');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer', function (Blueprint $table) {
            if (Schema::hasColumn('customer', 'salesman_id')) {
                $table->dropConstrainedForeignId('salesman_id');
            }

            $this->dropColumnsIfExist($table, 'customer', [
                'owner_name',
                'alamat',
                'nik',
                'npwp',
                'kontak',
                'email',
                'foto_ktp',
                'foto_tempat',
                'status',
            ]);
        });

        Schema::table('salesman', function (Blueprint $table) {
            $this->dropColumnsIfExist($table, 'salesman', [
                'nik',
                'npwp',
                'tempat_lahir',
                'tanggal_lahir',
                'jenis_kelamin',
                'alamat',
                'kontak',
                'email',
                'foto_ktp',
                'foto_profile',
                'area',
                'status',
            ]);
        });
    }

    /**
     * @param array<int, string> $columns
     */
    private function dropColumnsIfExist(Blueprint $table, string $tableName, array $columns): void
    {
        $existingColumns = array_values(array_filter(
            $columns,
            fn (string $column) => Schema::hasColumn($tableName, $column)
        ));

        if ($existingColumns !== []) {
            $table->dropColumn($existingColumns);
        }
    }
};
