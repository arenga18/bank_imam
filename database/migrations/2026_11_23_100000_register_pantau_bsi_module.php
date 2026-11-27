<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mendaftarkan modul & menu "Pantau BSI" (path: pantau_bsi, AdminPantauBsiController)
 * khusus untuk Super Admin (privilege 1). Idempotent.
 */
class RegisterPantauBsiModule extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('cms_moduls') || !Schema::hasTable('cms_privileges')) {
            return;
        }

        $now = now();
        $moduleId = DB::table('cms_moduls')->where('path', 'pantau_bsi')->value('id');
        if (!$moduleId) {
            $moduleId = DB::table('cms_moduls')->insertGetId([
                'name' => 'Pantau BSI',
                'icon' => 'fa fa-sitemap',
                'path' => 'pantau_bsi',
                'table_name' => 'cms_users',
                'controller' => 'AdminPantauBsiController',
                'is_protected' => 0,
                'is_active' => 0,
                'created_at' => $now,
            ]);
        }

        if (Schema::hasTable('cms_privileges_roles')) {
            $exists = DB::table('cms_privileges_roles')
                ->where('id_cms_moduls', $moduleId)
                ->where('id_cms_privileges', 1)
                ->exists();
            if (!$exists) {
                DB::table('cms_privileges_roles')->insert([
                    'is_visible' => 1,
                    'is_create' => 0,
                    'is_read' => 1,
                    'is_edit' => 0,
                    'is_delete' => 0,
                    'id_cms_privileges' => 1,
                    'id_cms_moduls' => $moduleId,
                    'created_at' => $now,
                ]);
            }
        }

        if (Schema::hasTable('cms_menus') && Schema::hasTable('cms_menus_privileges')) {
            $menuPath = 'AdminPantauBsiControllerGetIndex';
            $menuId = DB::table('cms_menus')->where('path', $menuPath)->value('id');
            if (!$menuId) {
                // Letakkan tepat di atas "Akun BSI" sebagai pembuka grup menu BSI
                $akunBsiSort = DB::table('cms_menus')
                    ->where('path', 'AdminAkunBsiControllerGetIndex')
                    ->value('sorting');

                if ($akunBsiSort !== null) {
                    DB::table('cms_menus')
                        ->where('parent_id', 0)
                        ->where('sorting', '>=', (int) $akunBsiSort)
                        ->increment('sorting');
                    $sorting = (int) $akunBsiSort;
                } else {
                    $sorting = (int) DB::table('cms_menus')->max('sorting') + 1;
                }

                $menuId = DB::table('cms_menus')->insertGetId([
                    'name' => 'Pantau BSI',
                    'type' => 'Route',
                    'path' => $menuPath,
                    'color' => 'normal',
                    'icon' => 'fa fa-sitemap',
                    'parent_id' => 0,
                    'is_active' => 1,
                    'is_dashboard' => 0,
                    'id_cms_privileges' => 1,
                    'sorting' => $sorting,
                    'created_at' => $now,
                ]);
            }

            if (!DB::table('cms_menus_privileges')->where('id_cms_menus', $menuId)->where('id_cms_privileges', 1)->exists()) {
                DB::table('cms_menus_privileges')->insert([
                    'id_cms_menus' => $menuId,
                    'id_cms_privileges' => 1,
                ]);
            }
        }

        Cache::forget('sidebarDashboard1');
    }

    public function down()
    {
        if (Schema::hasTable('cms_menus')) {
            $menuIds = DB::table('cms_menus')->where('path', 'AdminPantauBsiControllerGetIndex')->pluck('id')->all();
            if ($menuIds) {
                if (Schema::hasTable('cms_menus_privileges')) {
                    DB::table('cms_menus_privileges')->whereIn('id_cms_menus', $menuIds)->delete();
                }
                DB::table('cms_menus')->whereIn('id', $menuIds)->delete();
            }
        }

        if (Schema::hasTable('cms_moduls')) {
            $modulIds = DB::table('cms_moduls')->where('path', 'pantau_bsi')->pluck('id')->all();
            if ($modulIds) {
                if (Schema::hasTable('cms_privileges_roles')) {
                    DB::table('cms_privileges_roles')->whereIn('id_cms_moduls', $modulIds)->delete();
                }
                DB::table('cms_moduls')->whereIn('id', $modulIds)->delete();
            }
        }

        Cache::forget('sidebarDashboard1');
    }
}

