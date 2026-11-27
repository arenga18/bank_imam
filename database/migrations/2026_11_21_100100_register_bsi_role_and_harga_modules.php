<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mendaftarkan role "BSI" (Bank Sampah Induk), modul & menu CMS "Akun BSI" serta "Harga Acuan BSI",
 * beserta Dashboard statistik BSI (wajib agar sidebar & halaman awal login BSI tidak error di CRUDBooster).
 * Idempotent: aman dijalankan ulang.
 *
 * Akun BSI pertama dibuat lewat: php artisan bsi:buat-akun
 */
class RegisterBsiRoleAndHargaModules extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('cms_privileges') || !Schema::hasTable('cms_moduls')) {
            return;
        }

        $now = now();

        // 1. Role BSI
        $bsiId = DB::table('cms_privileges')->where('name', 'BSI')->value('id');
        if (!$bsiId) {
            $bsiId = DB::table('cms_privileges')->insertGetId([
                'name' => 'BSI',
                'is_superadmin' => 0,
                'theme_color' => 'skin-blue',
                'created_at' => $now,
            ]);
        }

        $full = [1, 1, 1, 1];
        $bsiCrudNoDelete = [1, 1, 1, 0];

        $modules = [
            [
                'name' => 'Akun BSI',
                'icon' => 'fa fa-user-plus',
                'path' => 'akun_bsi',
                'table' => 'cms_users',
                'controller' => 'AdminAkunBsiController',
                'roles' => [
                    1 => [1, 1, 1, 0], // khusus Super Admin (nonaktifkan via status, bukan hapus)
                ],
                'menu_label' => 'Akun BSI',
                'menu_privs' => [1],
            ],
            [
                'name' => 'Harga Acuan BSI',
                'icon' => 'fa fa-line-chart',
                'path' => 'bsi_harga',
                'table' => 'bsi_harga',
                'controller' => 'AdminBsiHargaController',
                'roles' => [
                    1 => $full,
                    2 => $full,
                    $bsiId => $bsiCrudNoDelete,
                ],
                'menu_label' => 'Harga Acuan BSI',
                'menu_privs' => [1, 2, $bsiId],
            ],
        ];

        // 2. Modul, hak akses, dan menu sidebar
        foreach ($modules as $m) {
            $moduleId = DB::table('cms_moduls')->where('path', $m['path'])->value('id');
            if (!$moduleId) {
                $moduleId = DB::table('cms_moduls')->insertGetId([
                    'name' => $m['name'],
                    'icon' => $m['icon'],
                    'path' => $m['path'],
                    'table_name' => $m['table'],
                    'controller' => $m['controller'],
                    'is_protected' => 0,
                    'is_active' => 0,
                    'created_at' => $now,
                ]);
            }

            if (Schema::hasTable('cms_privileges_roles')) {
                foreach ($m['roles'] as $privId => $f) {
                    $exists = DB::table('cms_privileges_roles')
                        ->where('id_cms_moduls', $moduleId)
                        ->where('id_cms_privileges', $privId)
                        ->exists();
                    if (!$exists) {
                        DB::table('cms_privileges_roles')->insert([
                            'is_visible' => 1,
                            'is_create' => $f[0],
                            'is_read' => $f[1],
                            'is_edit' => $f[2],
                            'is_delete' => $f[3],
                            'id_cms_privileges' => $privId,
                            'id_cms_moduls' => $moduleId,
                            'created_at' => $now,
                        ]);
                    }
                }
            }

            if (Schema::hasTable('cms_menus') && Schema::hasTable('cms_menus_privileges')) {
                $menuPath = $m['controller'] . 'GetIndex';
                $menuId = DB::table('cms_menus')->where('path', $menuPath)->value('id');
                if (!$menuId) {
                    $menuId = DB::table('cms_menus')->insertGetId([
                        'name' => $m['menu_label'],
                        'type' => 'Route',
                        'path' => $menuPath,
                        'color' => 'normal',
                        'icon' => $m['icon'],
                        'parent_id' => 0,
                        'is_active' => 1,
                        'is_dashboard' => 0,
                        'id_cms_privileges' => $m['menu_privs'][0],
                        'sorting' => (int) DB::table('cms_menus')->max('sorting') + 1,
                        'created_at' => $now,
                    ]);
                }
                foreach ($m['menu_privs'] as $p) {
                    $has = DB::table('cms_menus_privileges')
                        ->where('id_cms_menus', $menuId)
                        ->where('id_cms_privileges', $p)
                        ->exists();
                    if (!$has) {
                        DB::table('cms_menus_privileges')->insert([
                            'id_cms_menus' => $menuId,
                            'id_cms_privileges' => $p,
                        ]);
                    }
                }
            }
        }

        // 3. Dashboard Statistik BSI (semua link valid di project utama)
        $this->daftarkanDashboardBsi($bsiId, $now);

        foreach ([1, 2, 4, $bsiId] as $p) {
            Cache::forget('sidebarDashboard' . $p);
        }
    }

    private function daftarkanDashboardBsi($bsiId, $now)
    {
        if (!Schema::hasTable('cms_statistics') || !Schema::hasTable('cms_statistic_components')) {
            return;
        }

        $adminPath = '/' . trim(config('crudbooster.ADMIN_PATH', 'admin'), '/');
        $statId = DB::table('cms_statistics')->where('slug', 'dashboard-bsi')->value('id');
        if (!$statId) {
            $statId = DB::table('cms_statistics')->insertGetId([
                'name' => 'Dashboard BSI',
                'slug' => 'dashboard-bsi',
                'created_at' => $now,
            ]);

            $kotak = [
                [
                    'area1', 'Jenis Sampah Aktif', 'ion-trash-b', 'bg-green',
                    $adminPath . '/bsi_harga',
                    'SELECT COUNT(*) AS jumlah FROM bsi_harga WHERE is_active = 1',
                ],
                [
                    'area2', 'BSU Terdaftar', 'ion-home', 'bg-aqua',
                    '#',
                    'SELECT COUNT(*) AS jumlah FROM cms_users WHERE id_cms_privileges = 4',
                ],
                [
                    'area3', 'BSU Memakai Harga BSI', 'ion-link', 'bg-yellow',
                    $adminPath . '/bsi_harga',
                    'SELECT COUNT(DISTINCT admin_id) AS jumlah FROM sampah WHERE bsi_harga_id IS NOT NULL',
                ],
                [
                    'area4', 'Perubahan Harga 30 Hari', 'ion-arrow-graph-up-right', 'bg-red',
                    $adminPath . '/bsi_harga/riwayat',
                    'SELECT COUNT(*) AS jumlah FROM bsi_harga_riwayat WHERE harga_lama IS NOT NULL AND tanggal >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)',
                ],
            ];

            foreach ($kotak as $i => $k) {
                DB::table('cms_statistic_components')->insert([
                    'id_cms_statistics' => $statId,
                    'componentID' => md5('dashboard-bsi-' . $k[0]),
                    'component_name' => 'smallbox',
                    'area_name' => $k[0],
                    'sorting' => $i,
                    'name' => $k[1],
                    'config' => json_encode([
                        'name' => $k[1],
                        'icon' => $k[2],
                        'color' => $k[3],
                        'link' => $k[4],
                        'sql' => $k[5],
                    ]),
                    'created_at' => $now,
                ]);
            }
        }

        if (Schema::hasTable('cms_menus') && Schema::hasTable('cms_menus_privileges')) {
            $menuId = DB::table('cms_menus')->where('path', 'statistic_builder/show/dashboard-bsi')->value('id');
            if (!$menuId) {
                $menuId = DB::table('cms_menus')->insertGetId([
                    'name' => 'Dashboard BSI',
                    'type' => 'Statistic',
                    'path' => 'statistic_builder/show/dashboard-bsi',
                    'color' => 'normal',
                    'icon' => 'fa fa-dashboard',
                    'parent_id' => 0,
                    'is_active' => 1,
                    'is_dashboard' => 1,
                    'id_cms_privileges' => $bsiId,
                    'sorting' => 1,
                    'created_at' => $now,
                ]);
            }
            if (!DB::table('cms_menus_privileges')->where('id_cms_menus', $menuId)->where('id_cms_privileges', $bsiId)->exists()) {
                DB::table('cms_menus_privileges')->insert([
                    'id_cms_menus' => $menuId,
                    'id_cms_privileges' => $bsiId,
                ]);
            }
        }
    }

    public function down()
    {
        if (!Schema::hasTable('cms_moduls')) {
            return;
        }

        $bsiId = Schema::hasTable('cms_privileges')
            ? DB::table('cms_privileges')->where('name', 'BSI')->value('id')
            : null;

        // Hapus menu terkait
        if (Schema::hasTable('cms_menus')) {
            $menuIds = DB::table('cms_menus')->whereIn('path', [
                'AdminAkunBsiControllerGetIndex',
                'AdminBsiHargaControllerGetIndex',
                'statistic_builder/show/dashboard-bsi',
            ])->pluck('id')->all();

            if ($menuIds) {
                if (Schema::hasTable('cms_menus_privileges')) {
                    DB::table('cms_menus_privileges')->whereIn('id_cms_menus', $menuIds)->delete();
                }
                DB::table('cms_menus')->whereIn('id', $menuIds)->delete();
            }
        }

        // Hapus modul & privilege roles terkait
        $modulIds = DB::table('cms_moduls')->whereIn('path', ['akun_bsi', 'bsi_harga'])->pluck('id')->all();
        if ($modulIds) {
            if (Schema::hasTable('cms_privileges_roles')) {
                DB::table('cms_privileges_roles')->whereIn('id_cms_moduls', $modulIds)->delete();
            }
            DB::table('cms_moduls')->whereIn('id', $modulIds)->delete();
        }

        // Hapus statistik dashboard BSI
        if (Schema::hasTable('cms_statistics')) {
            $statId = DB::table('cms_statistics')->where('slug', 'dashboard-bsi')->value('id');
            if ($statId) {
                if (Schema::hasTable('cms_statistic_components')) {
                    DB::table('cms_statistic_components')->where('id_cms_statistics', $statId)->delete();
                }
                DB::table('cms_statistics')->where('id', $statId)->delete();
            }
        }

        // Hapus role BSI hanya jika tidak ada akun cms_users yang memakainya
        if ($bsiId && Schema::hasTable('cms_users')) {
            $hasUsers = DB::table('cms_users')->where('id_cms_privileges', $bsiId)->exists();
            if (!$hasUsers) {
                DB::table('cms_privileges')->where('id', $bsiId)->delete();
            }
        }

        foreach (array_filter([1, 2, 4, $bsiId]) as $p) {
            Cache::forget('sidebarDashboard' . $p);
        }
    }
}

