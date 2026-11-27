<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Refactor ke Multi-BSI (Opsi B: 1 BSU terikat ke 1 BSI induk):
 * 1. Menambah kolom bsi_id ke tabel bsi_harga + ubah unique index menjadi (bsi_id, nama).
 * 2. Menambah kolom bsi_id ke tabel cms_users (untuk memetakan akun BSU -> BSI induk).
 * 3. Memperbarui query KPI Dashboard BSI agar otomatis terfilter per akun BSI yang login ([admin_id]).
 */
class AddBsiIdToBsiHargaAndCmsUsers extends Migration
{
    public function up()
    {
        // 1. Tambah bsi_id ke bsi_harga
        if (Schema::hasTable('bsi_harga')) {
            Schema::table('bsi_harga', function (Blueprint $t) {
                if (!Schema::hasColumn('bsi_harga', 'bsi_id')) {
                    $t->unsignedInteger('bsi_id')->nullable()->after('id');
                    $t->index('bsi_id', 'bsi_harga_bsi_idx');
                }
            });

            // Backfill data lama (jika ada) ke akun BSI pertama
            $bsiPrivId = Schema::hasTable('cms_privileges')
                ? DB::table('cms_privileges')->where('name', 'BSI')->value('id')
                : null;
            if ($bsiPrivId && Schema::hasTable('cms_users')) {
                $firstBsiId = DB::table('cms_users')
                    ->where('id_cms_privileges', $bsiPrivId)
                    ->orderBy('id')
                    ->value('id');
                if ($firstBsiId) {
                    DB::table('bsi_harga')->whereNull('bsi_id')->update(['bsi_id' => $firstBsiId]);
                }
            }

            // Ganti unique index lama (nama) -> (bsi_id, nama)
            try {
                Schema::table('bsi_harga', function (Blueprint $t) {
                    $t->dropUnique('bsi_harga_nama_unique');
                });
            } catch (\Throwable $e) {
                // abaikan jika index lama tidak ada
            }

            try {
                Schema::table('bsi_harga', function (Blueprint $t) {
                    $t->unique(['bsi_id', 'nama'], 'bsi_harga_bsi_nama_unique');
                });
            } catch (\Throwable $e) {
                // abaikan jika sudah ada
            }

            if (Schema::hasTable('cms_users')) {
                try {
                    Schema::table('bsi_harga', function (Blueprint $t) {
                        $t->foreign('bsi_id', 'bsi_harga_bsi_id_foreign')
                            ->references('id')->on('cms_users')
                            ->onDelete('set null');
                    });
                } catch (\Throwable $e) {
                    // abaikan jika FK sudah ada
                }
            }
        }

        // 2. Tambah bsi_id ke cms_users (untuk akun BSU -> BSI induk)
        if (Schema::hasTable('cms_users')) {
            Schema::table('cms_users', function (Blueprint $t) {
                if (!Schema::hasColumn('cms_users', 'bsi_id')) {
                    $after = Schema::hasColumn('cms_users', 'kelurahan_id') ? 'kelurahan_id' : 'id_cms_privileges';
                    $t->unsignedInteger('bsi_id')->nullable()->after($after);
                    $t->index('bsi_id', 'cms_users_bsi_idx');
                }
            });

            try {
                Schema::table('cms_users', function (Blueprint $t) {
                    $t->foreign('bsi_id', 'cms_users_bsi_id_foreign')
                        ->references('id')->on('cms_users')
                        ->onDelete('set null');
                });
            } catch (\Throwable $e) {
                // abaikan jika FK sudah ada
            }
        }

        // 3. Perbarui query KPI Dashboard BSI agar scoped per BSI ([admin_id])
        if (Schema::hasTable('cms_statistics') && Schema::hasTable('cms_statistic_components')) {
            $statId = DB::table('cms_statistics')->where('slug', 'dashboard-bsi')->value('id');
            if ($statId) {
                $adminPath = '/' . trim(config('crudbooster.ADMIN_PATH', 'admin'), '/');
                $updates = [
                    'area1' => [
                        'name' => 'Jenis Sampah Aktif',
                        'icon' => 'ion-trash-b',
                        'color' => 'bg-green',
                        'link' => $adminPath . '/bsi_harga',
                        'sql' => 'SELECT COUNT(*) AS jumlah FROM bsi_harga WHERE bsi_id = [admin_id] AND is_active = 1',
                    ],
                    'area2' => [
                        'name' => 'BSU Binaan',
                        'icon' => 'ion-home',
                        'color' => 'bg-aqua',
                        'link' => $adminPath . '/bsi_pengumuman/kirim',
                        'sql' => 'SELECT COUNT(*) AS jumlah FROM cms_users WHERE id_cms_privileges = 4 AND bsi_id = [admin_id]',
                    ],
                    'area3' => [
                        'name' => 'BSU Memakai Harga BSI',
                        'icon' => 'ion-link',
                        'color' => 'bg-yellow',
                        'link' => $adminPath . '/bsi_harga',
                        'sql' => 'SELECT COUNT(DISTINCT s.admin_id) AS jumlah FROM sampah s JOIN bsi_harga b ON b.id = s.bsi_harga_id WHERE b.bsi_id = [admin_id]',
                    ],
                    'area4' => [
                        'name' => 'Perubahan Harga 30 Hari',
                        'icon' => 'ion-arrow-graph-up-right',
                        'color' => 'bg-red',
                        'link' => $adminPath . '/bsi_harga/riwayat',
                        'sql' => 'SELECT COUNT(*) AS jumlah FROM bsi_harga_riwayat r JOIN bsi_harga b ON b.id = r.bsi_harga_id WHERE b.bsi_id = [admin_id] AND r.harga_lama IS NOT NULL AND r.tanggal >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)',
                    ],
                ];
                foreach ($updates as $area => $cfg) {
                    DB::table('cms_statistic_components')
                        ->where('id_cms_statistics', $statId)
                        ->where('area_name', $area)
                        ->update([
                            'name' => $cfg['name'],
                            'config' => json_encode($cfg),
                        ]);
                }
            }
        }
    }

    public function down()
    {
        if (Schema::hasTable('cms_users') && Schema::hasColumn('cms_users', 'bsi_id')) {
            try {
                Schema::table('cms_users', function (Blueprint $t) {
                    $t->dropForeign('cms_users_bsi_id_foreign');
                });
            } catch (\Throwable $e) {}
            Schema::table('cms_users', function (Blueprint $t) {
                $t->dropIndex('cms_users_bsi_idx');
                $t->dropColumn('bsi_id');
            });
        }

        if (Schema::hasTable('bsi_harga') && Schema::hasColumn('bsi_harga', 'bsi_id')) {
            try {
                Schema::table('bsi_harga', function (Blueprint $t) {
                    $t->dropForeign('bsi_harga_bsi_id_foreign');
                });
            } catch (\Throwable $e) {}
            try {
                Schema::table('bsi_harga', function (Blueprint $t) {
                    $t->dropUnique('bsi_harga_bsi_nama_unique');
                });
            } catch (\Throwable $e) {}
            Schema::table('bsi_harga', function (Blueprint $t) {
                $t->dropIndex('bsi_harga_bsi_idx');
                $t->dropColumn('bsi_id');
            });
        }
    }
}

