@extends('crudbooster::admin_template')
@section('content')
<style>
  #tbl-riwayat-bsu thead tr th:first-child,
  #tbl-riwayat-bsu tbody tr td:first-child,
  #tbl-riwayat-bsu tfoot tr th:first-child { display: table-cell !important; }
  #tbl-riwayat-bsu tbody tr td:nth-child(2) { text-align: left !important; }
</style>
<p>
 <a href="{{ CRUDBooster::mainpath() }}" class="btn btn-sm btn-default"><i class="fa fa-arrow-left"></i> Kembali ke Master Sampah</a>
 <a href="{{ CRUDBooster::mainpath('harga') }}{{ !empty($adalahPusat) ? '?bsu_id='.$bsuId : '' }}" class="btn btn-sm btn-success"><i class="fa fa-tags"></i> Harga & Margin</a>
</p>
<div class="box box-default">
 <div class="box-header with-border">
  <h3 class="box-title">Riwayat Perubahan Harga{{ !empty($bsuAktif) ? ' — '.$bsuAktif->name : '' }}</h3>
 </div>
 <div class="box-body">
  <form method="get" class="form-inline" style="margin-bottom:12px">
   @if(!empty($adalahPusat) && count($bsuList))
    <label for="bsu_id">BSU</label>
    <select name="bsu_id" id="bsu_id" class="form-control" onchange="this.form.submit()" style="margin-right:8px">
     @foreach($bsuList as $u)
      <option value="{{ $u->id }}" {{ (int)$u->id === (int)$bsuId ? 'selected' : '' }}>{{ $u->name }}</option>
     @endforeach
    </select>
   @endif
   <label>Dari</label> <input type="date" name="dari" value="{{ $dari }}" class="form-control">
   <label>sampai</label> <input type="date" name="sampai" value="{{ $sampai }}" class="form-control">
   <button class="btn btn-sm btn-primary">Tampilkan</button>
  </form>
  <div class="table-responsive">
   <table class="table table-striped table-bordered" id="tbl-riwayat-bsu">
    <thead><tr><th>Tanggal</th><th>Jenis Sampah</th><th class="text-right">Harga Lama</th><th class="text-right">Harga Baru</th><th>Sumber</th><th>Catatan</th><th>Oleh</th></tr></thead>
    <tbody>
    @forelse($rows as $r)
     <tr>
      <td>{{ date('d/m/Y', strtotime($r->tanggal)) }}</td>
      <td>{{ $r->nama }}</td>
      <td class="text-right">{{ $r->harga_lama === null ? '-' : 'Rp '.number_format($r->harga_lama,0,',','.') }}</td>
      <td class="text-right">Rp {{ number_format($r->harga_baru,0,',','.') }}</td>
      <td>
       @if($r->sumber === 'dihapus')
        <span class="label label-danger">DIHAPUS</span> Harga acuan dihapus
       @elseif($r->sumber === 'putus')
        <span class="label label-warning">DIPUTUS</span> Sambungan ke BSI diputus
       @else
        {{ ['awal'=>'Aktivasi','bsi'=>'Perubahan harga BSI','margin'=>'Atur margin','manual'=>'Manual'][$r->sumber] ?? $r->sumber }}
       @endif
      </td>
      <td>{{ $r->catatan }}</td>
      <td>{{ $r->pengubah ?: '-' }}</td>
     </tr>
    @empty
     <tr><td colspan="7" class="text-center text-muted">Belum ada perubahan.</td></tr>
    @endforelse
    </tbody>
   </table>
  </div>
 </div>
</div>
@endsection
