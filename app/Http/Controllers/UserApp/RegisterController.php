<?php

namespace App\Http\Controllers\UserApp;

use App\Models\User;
use App\Models\Point;
use App\Models\BSU;
use App\Models\Kecamatan;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function index()
    {
        $data_kecamatan = Kecamatan::orderBy('nama_kecamatan', 'asc')->get();
        $data_bsu = BSU::whereNotIn('id', [1, 10])
                       ->where('status', 'Active')
                       ->orderBy('name', 'asc')
                       ->get();

        return view('user-app.register', compact('data_bsu', 'data_kecamatan'));
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'kecamatan_id' => 'required|exists:kecamatans,id',
            'cms_user_id' => 'required|exists:cms_users,id',
            'username' => 'required|max:255|unique:users',
            'email' => 'required|email|unique:users',
            'password' => 'required|confirmed|min:6|max:255',
        ]);

        $validatedData['password'] = Hash::make($validatedData['password']);
        
        $selectedBsuId = $request->input('cms_user_id');

        // Remove kecamatan_id since it belongs to BSU (cms_users), not the users table directly
        unset($validatedData['kecamatan_id']);

        $user = User::create($validatedData);

        Point::create([
            'user_id' => $user->id,
            'total_points' => 0,
        ]);

        $selectedBsu = BSU::find($selectedBsuId);

        return redirect('/login')->with('success', 'Registrasi Berhasil! Silahkan Login.');
    }
}
