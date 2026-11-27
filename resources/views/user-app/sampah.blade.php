@extends('layout.main')
@section('title', 'Katalog Sampah | EcoBuana')
@section('content')

{{-- ======================== HEADER KATALOG ======================== --}}
<header style="background: linear-gradient(150deg, #00c96e 0%, #005c2e 100%); position:relative; overflow:hidden; padding-bottom: 32px;">
    {{-- Decorative blobs --}}
    <div style="position:absolute; top:-30px; right:-30px; width:150px; height:150px; background:rgba(255,255,255,0.08); border-radius:50%;"></div>
    <div style="position:absolute; bottom:0; left:-20px; width:100px; height:100px; background:rgba(255,255,255,0.05); border-radius:50%;"></div>

    <div class="px-4 pt-4 pb-1 d-flex align-items-center gap-3" style="position:relative; z-index:1;">
        <a href="{{ url('dashboard') }}" class="text-white text-decoration-none">
            <div style="width:36px; height:36px; background:rgba(255,255,255,0.2); border-radius:10px; display:flex; align-items:center; justify-content:center;">
                <i class="bi bi-arrow-left" style="font-size:18px;"></i>
            </div>
        </a>
        <div>
            <p class="m-0 text-white" style="font-size:11px; opacity:0.8;">Temukan jenis sampah</p>
            <h5 class="m-0 text-white fw-bold" style="font-size:18px; letter-spacing:0.3px;">Katalog Sampah ♻️</h5>
        </div>
    </div>

    {{-- Wave --}}
    <svg viewBox="0 0 428 40" xmlns="http://www.w3.org/2000/svg" style="position:absolute; bottom:-1px; left:0; width:100%;">
        <path d="M0,20 C100,40 328,0 428,20 L428,40 L0,40 Z" fill="#f4f6f8"/>
    </svg>
</header>

<main class="main-container" style="background:#f4f6f8;">
    <div class="container-body px-3 pt-3 pb-5">

    @php
        $totalJenis = collect($sampahByCategory ?? [])->flatten(1)->count();
    @endphp

    @if ($totalJenis > 0)
        {{-- Pencarian jenis sampah --}}
        <style>
            #cari-sampah::-webkit-search-cancel-button { -webkit-appearance: none; appearance: none; }
        </style>
        <div class="mb-3 position-relative">
            <input type="search" id="cari-sampah" class="form-control"
                   placeholder="🔍 Cari jenis sampah atau istilah (mis. botol, kardus, bodong)…"
                   style="border-radius:12px; padding:11px 38px 11px 14px; font-size:14px; border:1.5px solid #cbd5e1; background:#ffffff;"
                   autocomplete="off">
            <button type="button" id="cari-sampah-clear" aria-label="Bersihkan pencarian"
                    style="display:none; position:absolute; right:10px; top:50%; transform:translateY(-50%); border:0; background:#e2e8f0; color:#334155; width:22px; height:22px; border-radius:50%; padding:0; font-size:12px; line-height:22px; cursor:pointer;">✕</button>
        </div>

        {{-- Filter Tags --}}
        <div class="mb-3">
            <div class="filter-tags-wrapper">
                <div class="filter-tag active" data-filter="all">✨ Semua</div>
                @foreach ($sampahByCategory as $categoryId => $sampah)
                    @if(count($sampah) > 0)
                        <div class="filter-tag" data-filter="{{ $categoryId }}">{{ $categoryId }}</div>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- Category Groups --}}
        @foreach ($sampahByCategory as $categoryId => $sampah)
            @if(count($sampah) > 0)
                <div class="category-group mb-4" data-category="{{ $categoryId }}" style="display:block !important; width:100% !important;">
                    {{-- Section Title --}}
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div style="width:4px; height:18px; background:#00a056; border-radius:4px;"></div>
                        <h6 class="fw-bold m-0" style="font-size:15px; color:#1a1a2e;">{{ $categoryId }}</h6>
                    </div>

                    {{-- Items Grid --}}
                    <div class="row g-3">
                        @foreach ($sampah as $item)
                        @php
                            $imgUrl = filter_var($item->image, FILTER_VALIDATE_URL) ? $item->image : asset($item->image);
                            $deskripsiInfo = trim((string) ($item->deskripsi ?? '')) !== ''
                                ? trim((string) $item->deskripsi)
                                : trim((string) ($item->bsi_deskripsi ?? ''));
                            $detailUrl = url('/sampah/'.$item->id.'/detail');
                        @endphp
                        <div class="col-6 item-card" data-category="{{ $categoryId }}" data-cari="{{ mb_strtolower(trim($item->name.' '.$deskripsiInfo.' '.$categoryId)) }}">
                            <div class="position-relative h-100">
                                {{-- Tombol info penjelasan jenis sampah (terpisah dari link kartu) --}}
                                <button type="button" class="info-sampah" aria-label="Penjelasan {{ $item->name }}"
                                        data-nama="{{ $item->name }}"
                                        data-kategori="{{ $categoryId }}"
                                        data-desk="{{ $deskripsiInfo }}"
                                        data-detail-url="{{ $detailUrl }}"
                                        style="position:absolute; top:6px; right:6px; z-index:3; width:30px; height:30px; padding:0; line-height:30px; border-radius:50%; border:0; background:#ffffff; color:#0d47a1; font-weight:700; font-size:14px; box-shadow:0 1px 4px rgba(0,0,0,.25); cursor:pointer;">ⓘ</button>

                                <a href="{{ $detailUrl }}" class="text-decoration-none d-block h-100">
                                    <div class="rounded-3 overflow-hidden h-100 d-flex flex-column"
                                         style="background:#ffffff; box-shadow: 0 2px 10px rgba(0,0,0,0.07); border: 1px solid #f0f0f0; transition: all 0.22s ease;"
                                         onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 8px 24px rgba(0,0,0,0.12)'"
                                         onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 10px rgba(0,0,0,0.07)'">
                                        {{-- Image --}}
                                        <div style="position:relative; overflow:hidden; background:#eef2f6; height:130px; display:flex; align-items:center; justify-content:center;">
                                            <img src="{{ $imgUrl }}" alt="{{ $item->name }}"
                                                 onerror="this.onerror=null; this.src='{{ asset('images/logo.png') }}'; this.style.objectFit='contain'; this.style.padding='16px';"
                                                 style="width:100%; height:130px; object-fit:cover; display:block;">
                                            {{-- Category badge --}}
                                            <span style="position:absolute; top:8px; left:8px; z-index:2; background:rgba(0,160,86,0.92); backdrop-filter:blur(4px); color:#fff; font-size:10px; font-weight:700; padding: 2px 8px; border-radius:20px; box-shadow:0 2px 6px rgba(0,0,0,0.15);">
                                                {{ $categoryId }}
                                            </span>
                                        </div>
                                        {{-- Info --}}
                                        <div class="p-2 d-flex flex-column justify-content-between flex-grow-1">
                                            <div>
                                                <h6 class="fw-bold m-0 mb-1" style="font-size:13px; color:#1a1a2e; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                    {{ $item->name }}
                                                </h6>
                                                @if($deskripsiInfo !== '')
                                                    <p style="font-size:11px; color:#9ca3af; margin:0 0 6px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                        {{ $deskripsiInfo }}
                                                    </p>
                                                @endif
                                            </div>
                                            <div class="d-flex align-items-center justify-content-between mt-auto pt-1">
                                                <span style="font-size:13px; font-weight:700; color:#1e4d8c;">
                                                    Rp{{ number_format($item->price_per_kg, 0, ',', '.') }}<span style="font-weight:400; color:#9ca3af; font-size:11px;">/kg</span>
                                                </span>
                                                <span style="font-size:12px; font-weight:700; color:#d97706; display:inline-flex; align-items:center; gap:3px;">
                                                    <i class="bi bi-star-fill" style="color:#f59e0b; font-size:11px;"></i>+{{ $item->poin_per_kg }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach

        {{-- Empty state hasil pencarian / filter --}}
        <div id="pencarian-kosong" class="text-center py-4 mt-2" style="display:none;">
            <p style="font-size:32px; margin-bottom:6px;">🔍</p>
            <h6 class="fw-bold mb-1" style="color:#1a1a2e; font-size:14px;">Jenis Sampah Tidak Ditemukan</h6>
            <p class="m-0" style="font-size:12px; color:#64748b;">Coba kata kunci lain atau pilih kategori <b>Semua</b>.</p>
        </div>
    @else
        <div class="text-center py-5 mt-4">
            <p style="font-size:40px; margin-bottom:8px;">♻️</p>
            <h6 class="fw-bold" style="color:#1a1a2e;">Katalog Belum Tersedia</h6>
            <p style="font-size:13px; color:#9ca3af;">Tunggu update selanjutnya ya!</p>
        </div>
    @endif

    </div>

    {{-- Popup penjelasan jenis sampah (ikon ⓘ) --}}
    <div id="popup-apaitu-latar" style="display:none; position:fixed; inset:0; z-index:9998; background:rgba(0,0,0,.3);"></div>
    <div id="popup-apaitu" role="dialog" aria-modal="true" aria-labelledby="popup-apaitu-nama"
         style="display:none; position:fixed; left:50%; transform:translateX(-50%); bottom:84px; width:calc(100% - 32px); max-width:360px; max-height:48vh; overflow-y:auto; z-index:9999; background:#fffbeb; border:1px solid #fde68a; border-radius:16px; padding:14px 16px 16px; box-shadow:0 8px 28px rgba(0,0,0,.22);">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <h6 id="popup-apaitu-nama" style="font-weight:700; font-size:15px; line-height:1.3; margin:0; color:#1a1a2e;"></h6>
            <button type="button" id="popup-apaitu-tutup" aria-label="Tutup" style="flex:none; border:0; background:#fef3c7; color:#92400e; border-radius:50%; width:28px; height:28px; padding:0; font-size:13px; line-height:28px; cursor:pointer;">✕</button>
        </div>
        <span id="popup-apaitu-kat" style="display:none; margin-top:8px; background:#fde68a; color:#92400e; border-radius:999px; padding:2px 10px; font-size:12px; font-weight:600;"></span>
        <div style="margin-top:12px; font-size:11px; font-weight:700; letter-spacing:.04em; color:#92400e;">APA ITU?</div>
        <p id="popup-apaitu-isi" style="font-size:13px; line-height:1.5; color:#374151; margin:4px 0 0; white-space:pre-line;"></p>
        <div class="mt-3 pt-2" style="border-top:1px dashed #fde68a;">
            <a id="popup-apaitu-detail" href="#" class="text-decoration-none fw-semibold" style="font-size:12px; color:#008a4b;">
                Lihat detail & kalkulator <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    </div>

    {{-- Sticky Cart (tersembunyi) --}}
    <div id="cart" class="p-4 d-none">
        <div id="cart-summary" class="d-flex justify-content-between align-items-center w-100 px-2">
            <p id="cart-weight" class="m-0"><b>Jual</b> · 0 kg | 0 jenis</p>
            <b id="cart-total" class="m-0">Rp. 0</b>
        </div>
        <form action="{{ route('sales.store') }}" method="POST" id="sales-form">
            @csrf
            <input type="hidden" name="items" id="cart-items-input">
            <input type="hidden" name="total_weight" id="total-weight-input">
            <input type="hidden" name="total_price" id="total-price-input">
            <button type="submit" class="btn btn-primary d-inline"> > </button>
        </form>
    </div>
</main>

<script src="{{ asset('js/sampah.js') }}?v={{ filemtime(public_path('js/sampah.js')) }}"></script>
@endsection
