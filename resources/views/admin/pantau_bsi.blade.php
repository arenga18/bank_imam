@extends('crudbooster::admin_template')
@section('content')
@php
    $kondisi = [
        'ok'              => ['success', 'Sesuai'],
        'tanpa_bsi'       => ['danger',  'Belum punya BSI Induk'],
        'bsi_nonaktif'    => ['warning', 'BSI Induk nonaktif'],
        'sumber_beda'     => ['warning', 'Harga dari BSI lain'],
        'tanpa_kelurahan' => ['warning', 'Kelurahan belum diisi'],
    ];
    $perhatian = $ringkas['tanpa_bsi'] + $ringkas['bsi_nonaktif'] + $ringkas['sumber_beda'] + $ringkas['tanpa_kelurahan'];
    $bsiPunyaHarga = array_values(array_filter($bsi, function ($b) { return $b->jml_harga > 0; }));
@endphp

<div class="callout callout-info">
  <b>Aturan Multi-BSI:</b> setiap akun <b>BSU</b> terikat ke satu <b>BSI Induk</b> (diatur di menu <i>Akun BSU</i>). BSU hanya melihat harga acuan dan menerima pengumuman dari BSI Induknya.
</div>

@if($hargaTanpaBsi > 0)
<div class="alert alert-warning">
  <i class="fa fa-warning"></i> Ditemukan <b>{{ $hargaTanpaBsi }}</b> jenis harga acuan di tabel <code>bsi_harga</code> yang belum memiliki BSI pemilik. Periksa di menu <a href="{{ CRUDBooster::adminPath('bsi_harga') }}"><b>Harga Acuan BSI</b></a>.
</div>
@endif

<div class="row">
  <div class="col-sm-3"><div class="info-box"><span class="info-box-icon bg-green"><i class="fa fa-sitemap"></i></span><div class="info-box-content"><span class="info-box-text">Akun BSI</span><span class="info-box-number">{{ $ringkas['bsi_total'] }} <small style="font-weight:normal;font-size:13px">({{ $ringkas['bsi_aktif'] }} aktif)</small></span></div></div></div>
  <div class="col-sm-3"><div class="info-box"><span class="info-box-icon bg-aqua"><i class="fa fa-building-o"></i></span><div class="info-box-content"><span class="info-box-text">Total BSU</span><span class="info-box-number">{{ $ringkas['bsu'] }}</span></div></div></div>
  <div class="col-sm-3"><div class="info-box"><span class="info-box-icon bg-green"><i class="fa fa-check"></i></span><div class="info-box-content"><span class="info-box-text">BSU Sesuai</span><span class="info-box-number">{{ $ringkas['ok'] }}</span></div></div></div>
  <div class="col-sm-3"><div class="info-box"><span class="info-box-icon bg-yellow"><i class="fa fa-warning"></i></span><div class="info-box-content"><span class="info-box-text">Perlu Perhatian</span><span class="info-box-number">{{ $perhatian }}</span></div></div></div>
</div>

{{-- 1. Ringkasan Akun BSI & Cakupannya --}}
<div class="box box-success">
  <div class="box-header with-border">
    <h3 class="box-title"><i class="fa fa-sitemap"></i> Daftar Akun BSI &amp; Cakupannya</h3>
    <div class="box-tools">
      <a href="{{ CRUDBooster::adminPath('akun_bsu/atur-bsi') }}" class="btn btn-primary btn-sm"><i class="fa fa-link"></i> Atur BSI Induk Massal</a>
      <a href="{{ CRUDBooster::adminPath('akun_bsi/add') }}" class="btn btn-success btn-sm"><i class="fa fa-plus"></i> Tambah Akun BSI</a>
    </div>
  </div>
  <div class="box-body table-responsive">
    <table class="table table-striped table-bordered">
      <thead>
        <tr>
          <th>BSI</th>
          <th class="text-right">BSU Binaan</th>
          <th class="text-right">BSU Pakai Harga</th>
          <th class="text-right">Jenis Harga (Aktif / Total)</th>
          <th>Harga Diperbarui</th>
          <th>Status</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      @forelse($bsi as $b)
        <tr>
          <td><b>{{ $b->name }}</b><br><small class="text-muted">{{ $b->email }}</small></td>
          <td class="text-right">{{ $b->jml_bsu }}</td>
          <td class="text-right">{{ $b->jml_bsu_pakai }}</td>
          <td class="text-right">{{ $b->jml_harga_aktif }} / {{ $b->jml_harga }}</td>
          <td>{{ $b->harga_terakhir ? date('d/m/Y H:i', strtotime($b->harga_terakhir)) : '-' }}</td>
          <td>@if($b->aktif)<span class="label label-success">Active</span>@else<span class="label label-danger">Inactive</span>@endif</td>
          <td class="text-right" style="white-space:nowrap">
            <a class="btn btn-xs btn-info" href="{{ CRUDBooster::adminPath('bsi_harga/isi-cepat') }}?bsi_id={{ $b->id }}" title="Isi Harga Cepat"><i class="fa fa-table"></i> Harga</a>
            <a class="btn btn-xs btn-default" href="{{ CRUDBooster::adminPath('bsi_harga/riwayat') }}?bsi_id={{ $b->id }}" title="Riwayat Harga"><i class="fa fa-history"></i> Riwayat</a>
            <a class="btn btn-xs btn-primary" href="{{ CRUDBooster::adminPath('akun_bsi/edit/'.$b->id) }}"><i class="fa fa-pencil"></i> Ubah</a>
            <a class="btn btn-xs btn-default" href="{{ CRUDBooster::mainpath() }}?bsi={{ $b->id }}#bsu"><i class="fa fa-search"></i> BSU</a>
          </td>
        </tr>
      @empty
        <tr><td colspan="7" class="text-center text-muted">Belum ada akun BSI. Buat lewat tombol "Tambah Akun BSI".</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>

{{-- 2. Pemantauan BSU: Kelurahan, BSI Induk, dan Sumber Harga Aktual --}}
<div class="box box-default" id="bsu">
  <div class="box-header with-border">
    <h3 class="box-title"><i class="fa fa-search"></i> Pemantauan BSU: Kelurahan, BSI Induk &amp; Sumber Harga</h3>
  </div>
  <div class="box-body">
    <form method="get" class="form-inline" style="margin-bottom:12px">
      <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama BSU / kelurahan / BSI…" style="min-width:240px">
      <select name="bsi" class="form-control" onchange="this.form.submit()">
        <option value="">Semua BSI Induk</option>
        <option value="none" {{ $bsiF === 'none' ? 'selected' : '' }}>(Belum punya BSI Induk)</option>
        @foreach($bsi as $b)
          <option value="{{ $b->id }}" {{ (string) $bsiF === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
        @endforeach
      </select>
      <select name="kondisi" class="form-control" onchange="this.form.submit()">
        <option value="">Semua kondisi</option>
        @foreach($kondisi as $k => $v)
          <option value="{{ $k }}" {{ $kondF === $k ? 'selected' : '' }}>{{ $v[1] }}</option>
        @endforeach
      </select>
      <button class="btn btn-sm btn-primary">Cari</button>
      <a href="{{ CRUDBooster::mainpath() }}" class="btn btn-sm btn-default">Reset</a>
      <span class="text-muted" style="margin-left:8px">{{ count($bsu) }} dari {{ $totalBsu }} BSU</span>
    </form>
    <div class="table-responsive">
      <table class="table table-striped table-bordered table-condensed">
        <thead>
          <tr>
            <th>BSU</th>
            <th>Kelurahan</th>
            <th>BSI Induk</th>
            <th>Sumber Harga yang Dipakai</th>
            <th>Kondisi</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
        @forelse($bsu as $u)
          <tr>
            <td><b>{{ $u->name }}</b>@if(!$u->aktif) <span class="label label-danger">Inactive</span>@endif</td>
            <td>@if($u->kelurahan)Kel. {{ $u->kelurahan }}@else<span class="text-danger">Belum diisi</span>@endif</td>
            <td>
              @if($u->bsi_nama)
                {{ $u->bsi_nama }}
                @if($u->bsi_aktif === false) <span class="label label-warning">nonaktif</span>@endif
              @else
                <span class="text-danger">Belum diatur</span>
              @endif
            </td>
            <td>
              @forelse($u->sumber as $s)
                <div>{{ $s['nama'] }} <small class="text-muted">({{ $s['n'] }} jenis)</small></div>
              @empty
                <span class="text-muted">Belum menghubungkan jenis sampah</span>
              @endforelse
            </td>
            <td><span class="label label-{{ $kondisi[$u->kondisi][0] }}">{{ $kondisi[$u->kondisi][1] }}</span></td>
            <td class="text-right" style="white-space:nowrap">
              <a class="btn btn-xs btn-primary" href="{{ CRUDBooster::adminPath('akun_bsu/edit/'.$u->id) }}"><i class="fa fa-pencil"></i> Edit BSU</a>
              <a class="btn btn-xs btn-success" href="{{ CRUDBooster::adminPath('sampah/harga') }}?bsu_id={{ $u->id }}"><i class="fa fa-tags"></i> Harga &amp; Margin</a>
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center text-muted">Tidak ada BSU yang cocok.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

{{-- 3. Salin Daftar Harga Antar BSI --}}
<div class="box box-info">
  <div class="box-header with-border">
    <h3 class="box-title"><i class="fa fa-copy"></i> Salin Daftar Harga Acuan Antar BSI</h3>
  </div>
  <div class="box-body">
    <p class="text-muted">Gunakan alat ini sebagai titik awal saat membuat akun BSI baru. Jenis sampah yang namanya sudah ada di BSI tujuan akan otomatis dilewati.</p>
    @if(count($bsiPunyaHarga) && count($bsi) >= 2)
      <form method="post" action="{{ CRUDBooster::mainpath('salin') }}" class="form-inline" onsubmit="return confirm('Salin daftar harga dari BSI sumber ke BSI tujuan?')">
        {{ csrf_field() }}
        <select name="dari" class="form-control" required>
          <option value="">Dari BSI sumber…</option>
          @foreach($bsiPunyaHarga as $b)
            <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->jml_harga }} jenis)</option>
          @endforeach
        </select>
        <i class="fa fa-arrow-right" style="margin:0 6px"></i>
        <select name="bsi_id" class="form-control" required>
          <option value="">Ke BSI tujuan…</option>
          @foreach($bsi as $b)
            <option value="{{ $b->id }}">{{ $b->name }}</option>
          @endforeach
        </select>
        <button class="btn btn-sm btn-primary"><i class="fa fa-copy"></i> Salin Daftar Harga</button>
      </form>
    @else
      <span class="text-muted">Minimal diperlukan 2 akun BSI (dan setidaknya 1 BSI sudah memiliki daftar harga acuan) untuk menggunakan fitur salin antar-BSI.</span>
    @endif
  </div>
</div>
@endsection

