@extends('crudbooster::admin_template')
@section('content')
<p><a href="{{ $kembali }}" class="btn btn-sm btn-default"><i class="fa fa-arrow-left"></i> Kembali</a></p>
@if(!empty($adalahPusat) && empty($itemId) && count($bsiList))
<div class="box box-primary"><div class="box-body">
 <form method="get" action="{{ CRUDBooster::mainpath('riwayat') }}" class="form-inline">
  <label for="filter-bsi" style="margin-right:8px"><i class="fa fa-building"></i> Saring BSI:</label>
  <select name="bsi_id" id="filter-bsi" class="form-control" onchange="this.form.submit()">
   <option value="">Semua BSI</option>
   @foreach($bsiList as $b)
    <option value="{{ $b->id }}" {{ (int)$b->id === (int)$filterBsiId ? 'selected' : '' }}>{{ $b->name }}</option>
   @endforeach
  </select>
 </form>
</div></div>
@endif
<div class="box box-default"><div class="box-header"><h3 class="box-title">Riwayat harga acuan BSI{{ $judul ? ': '.$judul : '' }}</h3></div>
<div class="box-body table-responsive">
<table class="table table-striped table-bordered">
<thead><tr><th>Tanggal</th>@if(!empty($adalahPusat))<th>BSI</th>@endif<th>Jenis Sampah</th><th class="text-right">Harga Lama</th><th class="text-right">Harga Baru</th><th>Perubahan</th><th>Oleh</th></tr></thead>
<tbody>
@forelse($rows as $r)
<tr><td>{{ date('d/m/Y', strtotime($r->tanggal)) }}</td>@if(!empty($adalahPusat))<td>{{ $r->nama_bsi ?: '-' }}</td>@endif<td>{{ $r->nama }}</td>
<td class="text-right">{{ $r->harga_lama === null ? '-' : 'Rp '.number_format($r->harga_lama,0,',','.') }}</td>
<td class="text-right">Rp {{ number_format($r->harga_baru,0,',','.') }}</td>
<td>@if($r->harga_lama === null)<span class="label label-default">Harga awal</span>
@elseif($r->harga_baru > $r->harga_lama)<span class="label label-success">▲ naik Rp {{ number_format($r->harga_baru-$r->harga_lama,0,',','.') }}</span>
@else<span class="label label-danger">▼ turun Rp {{ number_format($r->harga_lama-$r->harga_baru,0,',','.') }}</span>@endif</td>
<td>{{ $r->pengubah ?: '-' }}</td></tr>
@empty
<tr><td colspan="{{ !empty($adalahPusat) ? 7 : 6 }}" class="text-center text-muted">Belum ada riwayat.</td></tr>
@endforelse
</tbody></table></div></div>
@endsection
