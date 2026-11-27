@extends('layout.main')
@section('title', 'Tampilan | EcoBuana')

@section('style')
<style>
    .tampilan-panel-wrap .a11y-kartu {
        background: #ffffff;
        border: 1px solid #eef2f6;
        border-radius: 16px;
        padding: 14px 16px;
        margin-bottom: 12px;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.05);
    }
    .tampilan-panel-wrap .a11y-kartu > b {
        font-size: 14px;
        color: #1a1a2e;
    }
    .tampilan-panel-wrap .a11y-opt {
        border: 1.5px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        border-radius: 10px;
        padding: 7px 12px;
        font-size: 13px;
        font-weight: 600;
        transition: all 0.2s ease;
    }
    .tampilan-panel-wrap .a11y-opt.on {
        background: #00a056;
        border-color: #00a056;
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(0, 160, 86, 0.22);
    }
    .tampilan-panel-wrap .a11y-mini {
        border: 1.5px solid #00a056;
        color: #00a056;
        background: #f0fdf4;
        border-radius: 8px;
        font-weight: 600;
    }
    .tampilan-panel-wrap .a11y-reset {
        width: 100%;
        border-radius: 12px;
        border: 1.5px solid #fecaca;
        background: #fff1f2;
        color: #dc2626;
        font-size: 13px;
    }
</style>
@endsection

@section('content')
{{-- ======================== HEADER TAMPILAN ======================== --}}
<header style="background: linear-gradient(150deg, #00c96e 0%, #005c2e 100%); position:relative; overflow:hidden; padding-bottom: 30px;">
    <div style="position:absolute; top:-35px; right:-35px; width:140px; height:140px; background:rgba(255,255,255,0.08); border-radius:50%;"></div>
    <div style="position:absolute; bottom:0; left:-25px; width:110px; height:110px; background:rgba(255,255,255,0.05); border-radius:50%;"></div>

    <div class="px-4 pt-4 pb-2 d-flex align-items-center gap-3" style="position:relative; z-index:1;">
        <a href="{{ url('settings') }}" class="text-white text-decoration-none" aria-label="Kembali">
            <div style="width:38px; height:38px; background:rgba(255,255,255,0.2); border-radius:12px; display:flex; align-items:center; justify-content:center; backdrop-filter:blur(6px); transition:transform 0.2s ease;"
                 onmouseover="this.style.transform='scale(1.08)'"
                 onmouseout="this.style.transform='scale(1)'">
                <i class="bi bi-arrow-left" style="font-size:18px;"></i>
            </div>
        </a>
        <div class="flex-grow-1">
            <p class="m-0 text-white" style="font-size:11px; opacity:0.85;">Pengaturan</p>
            <h5 class="m-0 text-white fw-bold" style="font-size:17px; letter-spacing:0.3px;">Tampilan &amp; Aksesibilitas</h5>
        </div>
        <div style="width:38px; height:38px; background:rgba(255,255,255,0.15); border-radius:12px; display:flex; align-items:center; justify-content:center;">
            <i class="bi bi-sliders text-white" style="font-size:18px;"></i>
        </div>
    </div>

    <svg viewBox="0 0 428 35" xmlns="http://www.w3.org/2000/svg" style="position:absolute; bottom:-1px; left:0; width:100%;">
        <path d="M0,18 C100,35 328,0 428,18 L428,35 L0,35 Z" fill="#f4f6f8"/>
    </svg>
</header>

{{-- ======================== MAIN CONTENT ======================== --}}
<main class="main-container" style="background:#f4f6f8; min-height: calc(100vh - 120px); padding-bottom: 95px;">
    <div class="container-body px-3 pt-2">
        <div class="bg-white rounded-4 p-3 mb-3 d-flex align-items-start gap-2" style="box-shadow: 0 4px 18px rgba(0,0,0,0.05); border: 1px solid #eef2f6;">
            <div style="width:30px; height:30px; background:#e0f2fe; color:#0284c7; border-radius:8px; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                <i class="bi bi-info-circle-fill" style="font-size:14px;"></i>
            </div>
            <p class="m-0" style="font-size:12px; color:#4b5563; line-height:1.55;">
                Atur <b>ukuran huruf</b>, <b>ukuran ikon</b> (kecil, sedang, besar), dan <b>kontras warna</b> agar nyaman dibaca. Perubahan langsung berlaku.
            </p>
        </div>

        <div id="a11y-full" class="tampilan-panel-wrap"></div>

        <div class="mt-3">
            <a href="{{ url('settings') }}" class="btn btn-primary-custom w-100 py-3 rounded-pill fw-bold text-center text-decoration-none"
               style="font-size:14px; box-shadow:0 6px 18px rgba(0,160,86,0.22);">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Profil
            </a>
        </div>
    </div>
</main>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.A11Y && document.getElementById('a11y-full')) {
            window.A11Y.panel(document.getElementById('a11y-full'));
        }
    });
</script>
@endsection

