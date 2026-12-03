@extends('layout.main')
@section('title', 'Tentang Kami | EcoBuana')

@section('content')
@php
    $backUrl = auth()->check() ? url('settings') : url('/');
@endphp

{{-- ======================== HEADER TENTANG KAMI ======================== --}}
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
            <p class="m-0 text-white" style="font-size:11px; opacity:0.85;">Mengenal EcoBuana</p>
            <h5 class="m-0 text-white fw-bold" style="font-size:17px; letter-spacing:0.3px;">Tentang Kami</h5>
        </div>
        <div style="width:38px; height:38px; background:rgba(255,255,255,0.15); border-radius:12px; display:flex; align-items:center; justify-content:center;">
            <i class="bi bi-recycle text-white" style="font-size:18px;"></i>
        </div>
    </div>

    <svg viewBox="0 0 428 35" xmlns="http://www.w3.org/2000/svg" style="position:absolute; bottom:-1px; left:0; width:100%;">
        <path d="M0,18 C100,35 328,0 428,18 L428,35 L0,35 Z" fill="#f4f6f8"/>
    </svg>
</header>

{{-- ======================== MAIN CONTENT ======================== --}}
<main class="main-container" style="background:#f4f6f8; min-height: calc(100vh - 120px); padding-bottom: 95px;">
    <div class="container-body px-3 pt-2">

        {{-- Hero Card --}}
        <div class="bg-white rounded-4 p-4 mb-3 text-center" style="box-shadow: 0 4px 18px rgba(0,0,0,0.05); border: 1px solid #eef2f6;">
            <div style="width:64px; height:64px; background:#e6f7ef; border-radius:20px; display:flex; align-items:center; justify-content:center; margin:0 auto 12px;">
                <i class="bi bi-recycle" style="font-size:30px; color:#00a056;"></i>
            </div>
            <h5 class="fw-bold mb-1" style="font-size:18px; color:#1a1a2e;">EcoBuana</h5>
            <p class="mb-3" style="font-size:12px; color:#00a056; font-weight:600;">Setor sampah, tabung rupiah</p>
            <p class="mb-0" style="font-size:13px; color:#4b5563; line-height:1.7;">
                EcoBuana adalah aplikasi bank sampah digital yang membantu nasabah mencatat setoran sampah,
                memantau saldo dan poin, menukar saldo tabungan, serta menukarkan poin dengan reward menarik.
                Semua tercatat rapi, transparan, dan bisa dipantau kapan saja dari ponselmu.
            </p>
        </div>

        {{-- Tujuan Kami --}}
        <div class="bg-white rounded-4 p-3 mb-3" style="box-shadow: 0 4px 18px rgba(0,0,0,0.05); border: 1px solid #eef2f6;">
            <div class="d-flex align-items-center gap-2 mb-2">
                <div style="width:28px; height:28px; background:#e6f7ef; color:#00a056; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:13px;">
                    <i class="bi bi-bullseye"></i>
                </div>
                <h6 class="fw-bold m-0" style="font-size:14px; color:#1a1a2e;">Tujuan Kami</h6>
            </div>
            <p class="mb-0" style="font-size:13px; color:#4b5563; line-height:1.7;">
                Mengajak masyarakat memilah dan menyetor sampah secara rutin, sehingga lingkungan lebih bersih
                dan setiap sampah punya nilai ekonomi bagi nasabah.
            </p>
        </div>

        {{-- Cara Kerja --}}
        <div class="bg-white rounded-4 p-3 mb-3" style="box-shadow: 0 4px 18px rgba(0,0,0,0.05); border: 1px solid #eef2f6;">
            <div class="d-flex align-items-center gap-2 mb-3">
                <div style="width:28px; height:28px; background:#fef3c7; color:#d97706; border-radius:8px; display:flex; align-items:center; justify-content:center; font-size:13px;">
                    <i class="bi bi-stars"></i>
                </div>
                <h6 class="fw-bold m-0" style="font-size:14px; color:#1a1a2e;">Cara Kerja</h6>
            </div>

            <div class="d-flex flex-column gap-2">
                <div class="d-flex align-items-start gap-2 p-2 rounded-3" style="background:#f8fafc;">
                    <div style="width:22px; height:22px; background:#e0f2fe; color:#0284c7; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:700; flex-shrink:0; margin-top:2px;">1</div>
                    <div>
                        <span class="fw-bold" style="font-size:12px; color:#1e293b;">Pilah dan setor sampah</span>
                        <p class="m-0" style="font-size:11px; color:#64748b;">Pilah sampah sesuai kategori, lalu setorkan ke petugas Bank Sampah Unit.</p>
                    </div>
                </div>
                <div class="d-flex align-items-start gap-2 p-2 rounded-3" style="background:#f8fafc;">
                    <div style="width:22px; height:22px; background:#dcfce7; color:#16a34a; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:700; flex-shrink:0; margin-top:2px;">2</div>
                    <div>
                        <span class="fw-bold" style="font-size:12px; color:#1e293b;">Ditimbang dan dicatat</span>
                        <p class="m-0" style="font-size:11px; color:#64748b;">Petugas menimbang dan mencatat setoranmu. Saldo dan poin bertambah otomatis.</p>
                    </div>
                </div>
                <div class="d-flex align-items-start gap-2 p-2 rounded-3" style="background:#f8fafc;">
                    <div style="width:22px; height:22px; background:#fef3c7; color:#d97706; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:700; flex-shrink:0; margin-top:2px;">3</div>
                    <div>
                        <span class="fw-bold" style="font-size:12px; color:#1e293b;">Tukar saldo atau poin</span>
                        <p class="m-0" style="font-size:11px; color:#64748b;">Tukar saldo tabunganmu atau tukarkan poin dengan reward yang tersedia.</p>
                    </div>
                </div>
            </div>
        </div>

        <p class="text-center mt-2 mb-3" style="font-size:11px; color:#9ca3af;">&copy; {{ date('Y') }} EcoBuana. Semua hak dilindungi.</p>

        <div class="mb-3">
            <a href="{{ $backUrl }}" class="btn btn-primary-custom w-100 py-3 rounded-pill fw-bold text-center text-decoration-none"
               style="font-size:14px; box-shadow:0 6px 18px rgba(0,160,86,0.22);">
                <i class="bi bi-arrow-left me-1"></i> {{ auth()->check() ? 'Kembali ke Profil' : 'Kembali ke Beranda' }}
            </a>
        </div>
    </div>
</main>
@endsection

