<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mendaftarkan modul, hak akses, dan grup menu Buku Kas (Catatan Kas, Laporan Kas, Kategori Kas).
 * Idempotent.
 */
class RegisterBukuKasModulesAndMenus extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('cms_moduls') || !Schema::hasTable('cms_privileges')) {
            return;
        }

        $now = now();
        $full = [1, 1, 1, 1];
        $lihat = [0, 1, 0, 0];

        $modules = [
            [
                'name' => 'Buku Kas Umum',
                'icon' => 'fa fa-book',
                'path' => 'kas_umum',
                'table' => 'kas_umum',
                'controller' => 'AdminKasController',
                'roles' => [4 => $full, 1 => $lihat, 2 => $lihat],
            ],
            [
                'name' => 'Kategori Kas',
                'icon' => 'fa fa-folder-open-o',
                'path' => 'kas_kategori',
                'table' => 'kas_kategori',
                'controller' => 'AdminKasKategoriController',
                'roles' => [4 => $full, 1 => $lihat, 2 => $lihat],
            ],
        ];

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
        }

        if (Schema::hasTable('cms_menus') && Schema::hasTable('cms_menus_privileges')) {
            $privs = [1, 2, 4];

            $parentId = DB::table('cms_menus')
                ->where('name', 'Buku Kas')
                ->where('type', 'URL')
                ->value('id');
            if (!$parentId) {
                $parentId = DB::table('cms_menus')->insertGetId([
                    'name' => 'Buku Kas',
                    'type' => 'URL',
                    'path' => '#',
                    'color' => 'normal',
                    'icon' => 'fa fa-book',
                    'parent_id' => 0,
                    'is_active' => 1,
                    'is_dashboard' => 0,
                    'id_cms_privileges' => 4,
                    'sorting' => (int) DB::table('cms_menus')->max('sorting') + 1,
                    'created_at' => $now,
                ]);
            }
            foreach ($privs as $p) {
                $hasParentPriv = DB::table('cms_menus_privileges')
                    ->where('id_cms_menus', $parentId)
                    ->where('id_cms_privileges', $p)
                    ->exists();
                if (!$hasParentPriv) {
                    DB::table('cms_menus_privileges')->insert([
                        'id_cms_menus' => $parentId,
                        'id_cms_privileges' => $p,
                    ]);
                }
            }

            $submenus = [
                ['name' => 'Catatan Kas', 'path' => 'AdminKasControllerGetIndex', 'icon' => 'fa fa-book'],
                ['name' => 'Laporan Kas', 'path' => 'AdminKasControllerGetLaporan', 'icon' => 'fa fa-file-text-o'],
                ['name' => 'Kategori Kas', 'path' => 'AdminKasKategoriControllerGetIndex', 'icon' => 'fa fa-folder-open-o'],
            ];

            foreach ($submenus as $idx => $sm) {
                $menuId = DB::table('cms_menus')->where('path', $sm['path'])->value('id');
                if (!$menuId) {
                    $menuId = DB::table('cms_menus')->insertGetId([
                        'name' => $sm['name'],
                        'type' => 'Route',
                        'path' => $sm['path'],
                        'color' => 'normal',
                        'icon' => $sm['icon'],
                        'parent_id' => $parentId,
                        'is_active' => 1,
                        'is_dashboard' => 0,
                        'id_cms_privileges' => 4,
                        'sorting' => $idx + 1,
                        'created_at' => $now,
                    ]);
                }
                foreach ($privs as $p) {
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

        foreach ([1, 2, 4] as $p) {
            Cache::forget('sidebarDashboard' . $p);
        }
    }

    public function down()
    {
        if (Schema::hasTable('cms_menus')) {
            $paths = ['AdminKasControllerGetIndex', 'AdminKasControllerGetLaporan', 'AdminKasKategoriControllerGetIndex'];
            $menuIds = DB::table('cms_menus')->whereIn('path', $paths)->pluck('id')->all();
            $parentIds = DB::table('cms_menus')->where('name', 'Buku Kas')->where('type', 'URL')->pluck('id')->all();
            $allMenuIds = array_merge($menuIds, $parentIds);
            if ($allMenuIds) {
                if (Schema::hasTable('cms_menus_privileges')) {
                    DB::table('cms_menus_privileges')->whereIn('id_cms_menus', $allMenuIds)->delete();
                }
                DB::table('cms_menus')->whereIn('id', $allMenuIds)->delete();
            }
        }

        if (Schema::hasTable('cms_moduls')) {
            $modulIds = DB::table('cms_moduls')->whereIn('path', ['kas_umum', 'kas_kategori'])->pluck('id')->all();
            if ($modulIds) {
                if (Schema::hasTable('cms_privileges_roles')) {
                    DB::table('cms_privileges_roles')->whereIn('id_cms_moduls', $modulIds)->delete();
                }
                DB::table('cms_moduls')->whereIn('id', $modulIds)->delete();
            }
        }
    }
}

