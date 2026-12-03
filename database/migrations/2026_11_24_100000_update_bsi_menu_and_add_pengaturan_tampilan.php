<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. Menghapus menu & hak akses "Akun BSU" dari role BSI (tetap tersedia untuk Super Admin & Admin).
 * 2. Mendaftarkan modul & menu "Pengaturan Tampilan" untuk Super Admin (1), Admin (2), BSU (4), dan BSI.
 * Idempotent.
 */
class UpdateBsiMenuAndAddPengaturanTampilan extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('cms_moduls') || !Schema::hasTable('cms_privileges')) {
            return;
        }

        $now = now();
        $bsiId = (int) DB::table('cms_privileges')->where('name', 'BSI')->value('id');

        // ---- 1. Hapus menu & hak akses "Akun BSU" dari role BSI ----
        if ($bsiId > 0) {
            $akunBsuModulId = DB::table('cms_moduls')->where('path', 'akun_bsu')->value('id');
            if ($akunBsuModulId && Schema::hasTable('cms_privileges_roles')) {
                DB::table('cms_privileges_roles')
                    ->where('id_cms_moduls', $akunBsuModulId)
                    ->where('id_cms_privileges', $bsiId)
                    ->delete();
            }

            if (Schema::hasTable('cms_menus') && Schema::hasTable('cms_menus_privileges')) {
                $akunBsuMenuId = DB::table('cms_menus')->where('path', 'AdminAkunBsuControllerGetIndex')->value('id');
                if ($akunBsuMenuId) {
                    DB::table('cms_menus_privileges')
                        ->where('id_cms_menus', $akunBsuMenuId)
                        ->where('id_cms_privileges', $bsiId)
                        ->delete();
                }
            }

            // Perbarui link kartu "BSU Binaan" di Dashboard BSI agar tidak mengarah ke /admin/akun_bsu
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
                            $cfg['link'] = '/' . trim(config('crudbooster.ADMIN_PATH', 'admin'), '/') . '/bsi_pengumuman/kirim';
                            DB::table('cms_statistic_components')
                                ->where('id', $comp->id)
                                ->update(['config' => json_encode($cfg)]);
                        }
                    }
                }
            }
        }

        // ---- 2. Daftarkan modul & menu "Pengaturan Tampilan" untuk Super Admin (1), Admin (2), BSU (4), dan BSI ----
        $privs = [1, 2, 4];
        if ($bsiId > 0) {
            $privs[] = $bsiId;
        }

        $moduleId = DB::table('cms_moduls')->where('path', 'pengaturan_tampilan')->value('id');
        if (!$moduleId) {
            $moduleId = DB::table('cms_moduls')->insertGetId([
                'name' => 'Pengaturan Tampilan',
                'icon' => 'fa fa-sliders',
                'path' => 'pengaturan_tampilan',
                'table_name' => 'cms_users',
                'controller' => 'AdminPengaturanTampilanController',
                'is_protected' => 0,
                'is_active' => 0,
                'created_at' => $now,
            ]);
        }

        if (Schema::hasTable('cms_privileges_roles')) {
            foreach ($privs as $privId) {
                $exists = DB::table('cms_privileges_roles')
                    ->where('id_cms_moduls', $moduleId)
                    ->where('id_cms_privileges', $privId)
                    ->exists();
                if (!$exists) {
                    DB::table('cms_privileges_roles')->insert([
                        'is_visible' => 1,
                        'is_create' => 0,
                        'is_read' => 1,
                        'is_edit' => 0,
                        'is_delete' => 0,
                        'id_cms_privileges' => $privId,
                        'id_cms_moduls' => $moduleId,
                        'created_at' => $now,
                    ]);
                }
            }
        }

        if (Schema::hasTable('cms_menus') && Schema::hasTable('cms_menus_privileges')) {
            $menuPath = 'AdminPengaturanTampilanControllerGetIndex';
            $menuId = DB::table('cms_menus')->where('path', $menuPath)->value('id');
            if (!$menuId) {
                $menuId = DB::table('cms_menus')->insertGetId([
                    'name' => 'Pengaturan Tampilan',
                    'type' => 'Route',
                    'path' => $menuPath,
                    'color' => 'normal',
                    'icon' => 'fa fa-sliders',
                    'parent_id' => 0,
                    'is_active' => 1,
                    'is_dashboard' => 0,
                    'id_cms_privileges' => 1,
                    'sorting' => (int) DB::table('cms_menus')->max('sorting') + 1,
                    'created_at' => $now,
                ]);
            }

            foreach ($privs as $privId) {
                $has = DB::table('cms_menus_privileges')
                    ->where('id_cms_menus', $menuId)
                    ->where('id_cms_privileges', $privId)
                    ->exists();
                if (!$has) {
                    DB::table('cms_menus_privileges')->insert([
                        'id_cms_menus' => $menuId,
                        'id_cms_privileges' => $privId,
                    ]);
                }
            }
        }

        foreach ($privs as $p) {
            Cache::forget('sidebarDashboard' . $p);
        }
    }

    public function down()
    {
        if (Schema::hasTable('cms_menus')) {
            $menuIds = DB::table('cms_menus')->where('path', 'AdminPengaturanTampilanControllerGetIndex')->pluck('id')->all();
            if ($menuIds) {
                if (Schema::hasTable('cms_menus_privileges')) {
                    DB::table('cms_menus_privileges')->whereIn('id_cms_menus', $menuIds)->delete();
                }
                DB::table('cms_menus')->whereIn('id', $menuIds)->delete();
            }
        }

        if (Schema::hasTable('cms_moduls')) {
            $modulIds = DB::table('cms_moduls')->where('path', 'pengaturan_tampilan')->pluck('id')->all();
            if ($modulIds) {
                if (Schema::hasTable('cms_privileges_roles')) {
                    DB::table('cms_privileges_roles')->whereIn('id_cms_moduls', $modulIds)->delete();
                }
                DB::table('cms_moduls')->whereIn('id', $modulIds)->delete();
            }
        }
    }
}

