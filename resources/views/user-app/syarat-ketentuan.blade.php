@extends('layout.main')
@section('title', 'Syarat dan Ketentuan | EcoBuana')

@section('content')
@php
    $backUrl = auth()->check() ? url('settings') : url('/');
    $sections = [
        ['1. Ketentuan Umum', 'Dengan membuat akun dan menggunakan aplikasi ini, kamu menyatakan telah membaca dan menyetujui seluruh syarat dan ketentuan di halaman ini. Aplikasi digunakan untuk mencatat setoran sampah, tabungan, poin, dan penarikan saldo nasabah Bank Sampah Unit (BSU).'],
        ['2. Akun Nasabah', 'Kamu wajib memberikan data yang benar dan lengkap saat mendaftar, serta menjaga kerahasiaan kata sandi. Segera hubungi pengelola BSU jika akunmu digunakan tanpa izin.'],
        ['3. Setoran Sampah', 'Setoran dicatat oleh petugas BSU berdasarkan jenis dan berat sampah yang ditimbang. Sampah harus sesuai kategori yang berlaku. Petugas berhak menolak sampah yang tidak sesuai atau terlalu kotor.'],
        ['4. Harga, Saldo, dan Poin', 'Nilai setoran dihitung dari harga sampah per kilogram yang ditetapkan BSU dan masuk ke saldo tabunganmu. Harga sampah, jumlah poin, dan daftar reward dapat berubah sesuai kebijakan BSU.'],
        ['5. Penarikan Saldo', 'Penarikan saldo dilakukan melalui menu Tukar Saldo dan diproses oleh pengelola BSU. Jumlah yang ditarik tidak boleh melebihi saldo yang tersedia. Waktu proses dan batas minimum mengikuti kebijakan BSU.'],
        ['6. Penukaran Poin', 'Poin yang sudah ditukarkan dengan reward tidak dapat dikembalikan atau diuangkan. Ketersediaan reward bergantung pada stok di BSU.'],
        ['7. Privasi Data', 'Data pribadimu, seperti nama, email, dan foto profil, hanya digunakan untuk keperluan layanan bank sampah dan tidak dijual kepada pihak ketiga.'],
        ['8. Larangan', 'Kamu dilarang memberikan data palsu, menyalahgunakan akun orang lain, atau mencoba mengubah data transaksi. Pelanggaran dapat berakibat pada pembekuan atau penghapusan akun.'],
        ['9. Perubahan Ketentuan', 'Syarat dan ketentuan dapat diperbarui sewaktu-waktu. Penggunaan aplikasi setelah perubahan berarti kamu menyetujui ketentuan yang baru.'],
        ['10. Bantuan', 'Jika ada pertanyaan atau kendala, silakan hubungi pengelola BSU tempat kamu terdaftar.'],
    ];
@endphp

{{-- ======================== HEADER SYARAT & KETENTUAN ======================== --}}
<header style="background: linear-gradient(150deg, #00c96e 0%, #005c2e 100%); position:relative; overflow:hidden; padding-bottom: 30px;">
    <div style="position:absolute; top:-35px; right:-35px; width:140px; height:140px; background:rgba(255,255,255,0.08); border-radius:50%;"></div>
    <div style="position:absolute; bottom:0; left:-25px; width:110px; height:110px; background:rgba(255,255,255,0.05); border-radius:50%;"></div>

    <div class="px-4 pt-4 pb-2 d-flex align-items-center gap-3" style="position:relative; z-index:1;">
        <a href="{{ $backUrl }}" class="text-white text-decoration-none" aria-label="Kembali">
            <div style="width:38px; height:38px; background:rgba(255,255,255,0.2); border-radius:12px; display:flex; align-items:center; justify-content:center; backdrop-filter:blur(6px); transition:transform 0.2s ease;"
                 onmouseover="this.style.transform='scale(1.08)'"
                 onmouseout="this.style.transform='scale(1)'">
                <i class="bi bi-arrow-left" style="font-size:18px;"></i>
            </div>
        </a>
        <div class="flex-grow-1">
            <p class="m-0 text-white" style="font-size:11px; opacity:0.85;">Informasi Layanan</p>
            <h5 class="m-0 text-white fw-bold" style="font-size:17px; letter-spacing:0.3px;">Syarat dan Ketentuan</h5>
        </div>
        <div style="width:38px; height:38px; background:rgba(255,255,255,0.15); border-radius:12px; display:flex; align-items:center; justify-content:center;">
            <i class="bi bi-file-earmark-check text-white" style="font-size:18px;"></i>
        </div>
    </div>

    <svg viewBox="0 0 428 35" xmlns="http://www.w3.org/2000/svg" style="position:absolute; bottom:-1px; left:0; width:100%;">
        <path d="M0,18 C100,35 328,0 428,18 L428,35 L0,35 Z" fill="#f4f6f8"/>
    </svg>
</header>

{{-- ======================== MAIN CONTENT ======================== --}}
<main class="main-container" style="background:#f4f6f8; min-height: calc(100vh - 120px); padding-bottom: 95px;">
    <div class="container-body px-3 pt-2">
        @foreach ($sections as $s)
            <div class="bg-white rounded-4 p-3 mb-2" style="box-shadow: 0 4px 18px rgba(0,0,0,0.04); border: 1px solid #eef2f6;">
                <p class="fw-bold mb-1" style="font-size:14px; color:#00a056;">{{ $s[0] }}</p>
                <p class="mb-0" style="font-size:13px; color:#4b5563; line-height:1.6;">{{ $s[1] }}</p>
            </div>
        @endforeach

        <p class="text-center mt-3 mb-3" style="font-size:11px; color:#9ca3af;">Terakhir diperbarui: 8 November 2026</p>

        <div class="mb-3">
            <a href="{{ $backUrl }}" class="btn btn-primary-custom w-100 py-3 rounded-pill fw-bold text-center text-decoration-none"
               style="font-size:14px; box-shadow:0 6px 18px rgba(0,160,86,0.22);">
                <i class="bi bi-arrow-left me-1"></i> {{ auth()->check() ? 'Kembali ke Profil' : 'Kembali ke Beranda' }}
            </a>
        </div>
    </div>
</main>
@endsection

