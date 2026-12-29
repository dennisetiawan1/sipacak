<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('kegiatan', 'jenis_pengaturan')) {
            Schema::table('kegiatan', function (Blueprint $table) {
                $table->string('jenis_pengaturan', 20)
                    ->default('honor-translok')
                    ->after('has_sub_kegiatan');
            });
        }

        if (! Schema::hasColumn('pengaturan_honor', 'kegiatan_id')) {
            Schema::table('pengaturan_honor', function (Blueprint $table) {
                $table->foreignId('kegiatan_id')
                    ->nullable()
                    ->unique()
                    ->after('id')
                    ->constrained('kegiatan')
                    ->cascadeOnDelete();
            });
        } elseif (! $this->hasUniqueIndex('pengaturan_honor', 'kegiatan_id')) {
            Schema::table('pengaturan_honor', function (Blueprint $table) {
                $table->unique('kegiatan_id');
            });
        }

        $subKegiatanId = collect(Schema::getColumns('pengaturan_honor'))
            ->firstWhere('name', 'sub_kegiatan_id');
        if ($subKegiatanId && ! $subKegiatanId['nullable']) {
            Schema::table('pengaturan_honor', function (Blueprint $table) {
                $table->unsignedBigInteger('sub_kegiatan_id')->nullable()->change();
            });
        }

        if (!$this->hasUniqueIndex('pengaturan_honor', 'sub_kegiatan_id')) {
            Schema::table('pengaturan_honor', function (Blueprint $table) {
                $table->unique('sub_kegiatan_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pengaturan_honor', 'kegiatan_id')) {
            DB::table('pengaturan_honor')->whereNotNull('kegiatan_id')->delete();

            if ($this->hasUniqueIndex('pengaturan_honor', 'kegiatan_id')) {
                Schema::table('pengaturan_honor', function (Blueprint $table) {
                    $table->dropUnique('pengaturan_honor_kegiatan_id_unique');
                });
            }

            $hasKegiatanForeignKey = collect(Schema::getForeignKeys('pengaturan_honor'))
                ->contains(fn (array $foreignKey) => in_array('kegiatan_id', $foreignKey['columns'], true));
            Schema::table('pengaturan_honor', function (Blueprint $table) use ($hasKegiatanForeignKey) {
                if ($hasKegiatanForeignKey) {
                    $table->dropConstrainedForeignId('kegiatan_id');
                } else {
                    $table->dropColumn('kegiatan_id');
                }
            });
        }

        if (! $this->hasUniqueIndex('pengaturan_honor', 'sub_kegiatan_id')) {
            Schema::table('pengaturan_honor', function (Blueprint $table) {
                $table->unique('sub_kegiatan_id');
            });
        }

        $subKegiatanId = collect(Schema::getColumns('pengaturan_honor'))
            ->firstWhere('name', 'sub_kegiatan_id');
        if ($subKegiatanId && $subKegiatanId['nullable']) {
            Schema::table('pengaturan_honor', function (Blueprint $table) {
                $table->unsignedBigInteger('sub_kegiatan_id')->nullable(false)->change();
            });
        }

        if (Schema::hasColumn('kegiatan', 'jenis_pengaturan')) {
            Schema::table('kegiatan', function (Blueprint $table) {
                $table->dropColumn('jenis_pengaturan');
            });
        }
    }

    private function hasUniqueIndex(string $table, string $column): bool
    {
        return collect(Schema::getIndexes($table))
            ->contains(fn (array $index) => $index['unique'] && $index['columns'] === [$column]);
    }
};
