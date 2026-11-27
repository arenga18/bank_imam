<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * CRUDBooster tidak memeriksa kolom cms_users.status saat login. Middleware ini memblokir akun CMS
 * yang berstatus "Inactive" (BSU, BSI, dll.): sesi admin dihentikan (tanpa mengganggu sesi nasabah)
 * dan pengguna diarahkan ke halaman login admin.
 */
class BlokirAkunCmsNonaktif
{
    public function handle($request, Closure $next)
    {
        $adminPath = trim((string) config('crudbooster.ADMIN_PATH', 'admin'), '/');

        if ($request->is($adminPath) || $request->is($adminPath . '/*')) {
            $id = $request->session()->get('admin_id');
            if ($id) {
                $status = DB::table('cms_users')->where('id', $id)->value('status');
                if ($status !== null && strcasecmp(trim((string) $status), 'Inactive') === 0) {
                    $request->session()->forget([
                        'admin_id',
                        'admin_is_superadmin',
                        'admin_name',
                        'admin_photo',
                        'admin_privileges_roles',
                        'admin_privileges',
                        'admin_privileges_name',
                        'admin_lock',
                        'theme_color',
                        'appname',
                    ]);

                    return redirect(url($adminPath . '/login'))
                        ->with([
                            'message' => 'Akun Anda dinonaktifkan. Silakan hubungi administrator.',
                            'message_type' => 'danger',
                        ]);
                }
            }
        }

        return $next($request);
    }
}

