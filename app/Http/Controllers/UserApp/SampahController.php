<?php

namespace App\Http\Controllers\UserApp;

use App\Models\Sampah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use App\Models\SampahCategory;
use Illuminate\Support\Facades\DB;

class SampahController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $cms_user_id = $user->cms_user_id;

        $categories = SampahCategory::where('admin_id', $cms_user_id)->get();

        $allSampah = Sampah::query()
            ->leftJoin('bsi_harga', 'bsi_harga.id', '=', 'sampah.bsi_harga_id')
            ->where('sampah.admin_id', $cms_user_id)
            ->whereIn('sampah.category_id', $categories->pluck('id'))
            ->select('sampah.*', 'bsi_harga.deskripsi as bsi_deskripsi')
            ->get()
            ->groupBy('category_id');

        $sampahByCategory = [];

        foreach ($categories as $category) {
            $sampahByCategory[$category->name] = $allSampah->get($category->id, collect());
        }

        return view('user-app/sampah', compact('sampahByCategory'));
    }
    
    public function detail($id)
    {
        $sampah = Sampah::findOrFail($id);

        $admin = DB::table('cms_users')->where('id', $sampah->admin_id)->first();
        $bsiDeskripsi = $sampah->bsi_harga_id
            ? DB::table('bsi_harga')->where('id', $sampah->bsi_harga_id)->value('deskripsi')
            : null;

        return view('user-app/detail-sampah')->with([
            'sampah' => $sampah,
            'bsu' => $admin,
            'bsiDeskripsi' => $bsiDeskripsi,
        ]);
    }
}
