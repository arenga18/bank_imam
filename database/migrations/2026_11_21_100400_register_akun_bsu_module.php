<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mendaftarkan modul & menu "Akun BSU" (path: akun_bsu, AdminAkunBsuController):
 * - Super Admin (1) & Admin (2): kelola seluruh akun BSU (tambah, edit, nonaktifkan, atur BSI induk massal).
 * - BSI: lihat daftar & detail BSU binaan miliknya sendiri (read-only).
 * Idempotent.
 */
class RegisterAkunBsuModule extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('cms_moduls') || !Schema::hasTable('cms_privileges')) {
            return;
        }

        $now = now();
        $bsiId = (int) DB::table('cms_privileges')->where('name', 'BSI')->value('id');

        $moduleId = DB::table('cms_moduls')->where('path', 'akun_bsu')->value('id');
        if (!$moduleId) {
            $moduleId = DB::table('cms_moduls')->insertGetId([
                'name' => 'Akun BSU',
                'icon' => 'fa fa-building-o',
                'path' => 'akun_bsu',
                'table_name' => 'cms_users',
                'controller' => 'AdminAkunBsuController',
                'is_protected' => 0,
                'is_active' => 0,
                'created_at' => $now,
            ]);
        }

        $roles = [
            1 => [1, 1, 1, 0], // Super Admin: create, read, edit (nonaktifkan via status)
            2 => [1, 1, 1, 0], // Admin: create, read, edit
        ];
        if ($bsiId > 0) {
            $roles[$bsiId] = [0, 1, 0, 0]; // BSI: read-only BSU binaannya
        }

        if (Schema::hasTable('cms_privileges_roles')) {
            foreach ($roles as $privId => $f) {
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
            $menuPath = 'AdminAkunBsuControllerGetIndex';
            $menuId = DB::table('cms_menus')->where('path', $menuPath)->value('id');
            if (!$menuId) {
                // Letakkan tepat di bawah "Akun BSI"
                $akunBsiSort = DB::table('cms_menus')
                    ->where('path', 'AdminAkunBsiControllerGetIndex')
                    ->value('sorting');

                if ($akunBsiSort !== null) {
                    DB::table('cms_menus')
                        ->where('parent_id', 0)
                        ->where('sorting', '>', (int) $akunBsiSort)
                        ->increment('sorting');
                    $sorting = (int) $akunBsiSort + 1;
                } else {
                    $sorting = (int) DB::table('cms_menus')->max('sorting') + 1;
                }

                $menuId = DB::table('cms_menus')->insertGetId([
                    'name' => 'Akun BSU',
                    'type' => 'Route',
                    'path' => $menuPath,
                    'color' => 'normal',
                    'icon' => 'fa fa-building-o',
                    'parent_id' => 0,
                    'is_active' => 1,
                    'is_dashboard' => 0,
                    'id_cms_privileges' => 1,
                    'sorting' => $sorting,
                    'created_at' => $now,
                ]);
            }

            $menuPrivs = array_keys($roles);
            foreach ($menuPrivs as $p) {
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

        // Arahkan kotak "BSU Binaan" di Dashboard BSI ke /admin/akun_bsu
        if (Schema::hasTable('cms_statistics') && Schema::hasTable('cms_statistic_components')) {
            $statId = DB::table('cms_statistics')->where('slug', 'dashboard-bsi')->value('id');
            if ($statId) {
                $comp = DB::table('cms_statistic_components')
                    ->where('id_cms_statistics', $statId)
                    ->where('area_name', 'area2')
                    ->first();
                if ($comp && $comp->config) {
                    $cfg = json_decode($comp->config, true);
                    if (is_array($cfg)) {
                        $cfg['link'] = '/' . trim(config('crudbooster.ADMIN_PATH', 'admin'), '/') . '/akun_bsu';
                        DB::table('cms_statistic_components')
                            ->where('id', $comp->id)
                            ->update(['config' => json_encode($cfg)]);
                    }
                }
            }
        }

        foreach (array_filter([1, 2, 4, $bsiId]) as $p) {
            Cache::forget('sidebarDashboard' . $p);
        }
    }

    public function down()
    {
        if (Schema::hasTable('cms_menus')) {
            $menuIds = DB::table('cms_menus')->where('path', 'AdminAkunBsuControllerGetIndex')->pluck('id')->all();
            if ($menuIds) {
                if (Schema::hasTable('cms_menus_privileges')) {
                    DB::table('cms_menus_privileges')->whereIn('id_cms_menus', $menuIds)->delete();
                }
                DB::table('cms_menus')->whereIn('id', $menuIds)->delete();
            }
        }

        if (Schema::hasTable('cms_moduls')) {
            $modulIds = DB::table('cms_moduls')->where('path', 'akun_bsu')->pluck('id')->all();
            if ($modulIds) {
                if (Schema::hasTable('cms_privileges_roles')) {
                    DB::table('cms_privileges_roles')->whereIn('id_cms_moduls', $modulIds)->delete();
                }
                DB::table('cms_moduls')->whereIn('id', $modulIds)->delete();
            }
        }
    }
}

