@extends('crudbooster::admin_template')
@section('content')
<style>
  #tbl-harga thead tr th:first-child,
  #tbl-harga tbody tr td:first-child,
  #tbl-harga tfoot tr th:first-child { display: table-cell !important; }
  #tbl-harga tbody tr td:nth-child(2) { text-align: right !important; }
  .box-harga-header { display: flex !important; flex-direction: row !important; justify-content: space-between !important; align-items: center !important; flex-wrap: wrap; gap: 8px; }
  .box-harga-header::before, .box-harga-header::after { display: none !important; content: none !important; }
  .box-harga-header .box-tools { position: static !important; width: auto !important; margin: 0 !important; }
</style>
<p><a href="{{ CRUDBooster::mainpath() }}" class="btn btn-sm btn-default"><i class="fa fa-arrow-left"></i> Kembali ke Master Sampah</a></p>

@if(!empty($adalahPusat) && count($bsuList))
<div class="box box-primary"><div class="box-body">
 <form method="get" action="{{ CRUDBooster::mainpath('harga') }}" class="form-inline">
  <label for="pilih-bsu" style="margin-right:8px"><i class="fa fa-building-o"></i> Pilih BSU:</label>
  <select name="bsu_id" id="pilih-bsu" class="form-control" onchange="this.form.submit()">
   @foreach($bsuList as $u)
    <option value="{{ $u->id }}" {{ (int)$u->id === (int)$bsuId ? 'selected' : '' }}>{{ $u->name }}{{ $u->nama_bsi ? ' — BSI: '.$u->nama_bsi : ' — Belum ada BSI Induk' }}{{ $u->status === 'Inactive' ? ' (Nonaktif)' : '' }}</option>
   @endforeach
  </select>
  <noscript><button class="btn btn-primary btn-sm">Tampilkan</button></noscript>
 </form>
</div></div>
@endif

<div class="callout callout-info">
  <h4><i class="fa fa-info-circle"></i> Cara kerja @if(!empty($bsuAktif) && !empty($adalahPusat)) — <b>{{ $bsuAktif->name }}</b>@endif @if(!empty($bsiInduk)) <span class="label label-primary">BSI Induk: {{ $bsiInduk->name }}</span>@if($bsiInduk->status === 'Inactive') <span class="label label-warning">BSI Nonaktif</span>@endif @endif</h4>
  <p><b>Harga beli nasabah = Harga BSI − Margin BSU.</b> Margin bisa Rupiah per kg atau persen. Bila BSI induk mengubah harga, harga beli nasabah dihitung ulang otomatis (jika "Ikuti BSI" dicentang) dan BSU mendapat notifikasi.</p>
</div>

@if(empty($bsiInduk))
<div class="alert alert-warning">
  <i class="fa fa-exclamation-triangle"></i> <b>{{ !empty($adalahPusat) ? 'Akun BSU ini' : 'Akun BSU Anda' }} belum terhubung ke BSI Induk.</b>
  @if(!empty($adalahPusat))
    Atur <i>BSI Induk</i> di menu <a href="{{ CRUDBooster::adminPath('akun_bsu/atur-bsi') }}"><b>Akun BSU → Atur BSI Induk Massal</b></a> agar daftar harga acuan BSI dapat ditampilkan.
  @else
    Hubungi Super Admin untuk mengatur kolom <i>BSI Induk</i> pada akun BSU Anda agar daftar harga acuan BSI dapat ditampilkan.
  @endif
</div>
@endif

@if(!empty($sambunganLain))
<div class="alert alert-warning">
  <i class="fa fa-exchange"></i> Terdapat <b>{{ $sambunganLain }}</b> jenis sampah yang masih terhubung ke harga dari BSI lain. Putuskan lalu hubungkan ulang ke jenis dari BSI Induk saat ini agar sinkronisasi harga tetap akurat.
</div>
@endif

@if(count($perubahanBaru))
<div class="box box-warning"><div class="box-header"><h3 class="box-title"><i class="fa fa-bell"></i> Perubahan harga BSI terbaru (14 hari)</h3></div>
<div class="box-body"><ul class="list-unstyled" style="margin:0">
@foreach($perubahanBaru as $p)
<li>{{ date('d/m', strtotime($p->tanggal)) }} — <b>{{ $p->nama }}</b>: Rp {{ number_format($p->harga_lama,0,',','.') }} →
 <b class="{{ $p->harga_baru > $p->harga_lama ? 'text-green' : 'text-red' }}">Rp {{ number_format($p->harga_baru,0,',','.') }}</b></li>
@endforeach</ul></div></div>
@endif

<form method="post" action="{{ CRUDBooster::mainpath('harga-simpan') }}">
{{ csrf_field() }}
@if(!empty($adalahPusat))<input type="hidden" name="bsu_id" value="{{ $bsuId }}">@endif
<div class="box box-default"><div class="box-header with-border box-harga-header"><h3 class="box-title">Harga & margin jenis sampah</h3>
 <div class="box-tools"><a href="{{ CRUDBooster::mainpath('harga-riwayat') }}{{ !empty($adalahPusat) ? '?bsu_id='.$bsuId : '' }}" class="btn btn-sm btn-default"><i class="fa fa-history"></i> Riwayat perubahan</a></div></div>
<div class="box-body table-responsive">
<table class="table table-bordered table-striped" id="tbl-harga">
<thead><tr><th>Jenis Sampah</th><th class="text-right">Harga BSI/kg</th><th style="width:140px">Jenis margin</th><th style="width:130px">Margin</th><th class="text-right">Harga beli nasabah/kg</th><th>Ikuti BSI</th><th></th></tr></thead>
<tbody>
@foreach($baris as $b)
 @php($m=$b->master)@php($s=$b->sampah)
 <tr data-bsi="{{ $m->harga }}">
  <td><b>{{ $m->nama }}</b><br><small class="text-muted">{{ $m->kategori }}</small></td>
  <td class="text-right">Rp {{ number_format($m->harga,0,',','.') }}</td>
  @if($s)
   <td><select name="margin[{{ $s->id }}][type]" class="form-control jenis">
        <option value="nominal" {{ $s->margin_type=='nominal'?'selected':'' }}>Rp per kg</option>
        <option value="persen" {{ $s->margin_type=='persen'?'selected':'' }}>Persen (%)</option></select></td>
   <td><input type="number" step="0.01" min="0" name="margin[{{ $s->id }}][value]" value="{{ rtrim(rtrim($s->margin_value,'0'),'.') ?: 0 }}" class="form-control nilai"></td>
   <td class="text-right"><b class="hasil">Rp {{ number_format($s->price_per_kg,0,',','.') }}</b></td>
   <td class="text-center"><input type="checkbox" name="margin[{{ $s->id }}][auto]" value="1" {{ $s->auto_sync?'checked':'' }}></td>
   <td><button type="submit" form="putus-{{ $s->id }}" class="btn btn-xs btn-default" onclick="return confirm('Putuskan dari harga BSI?')">Putuskan</button></td>
  @else
   <td colspan="4" class="text-muted">Belum aktif di BSU ini</td>
   <td><button type="button" class="btn btn-xs btn-success btn-aktifkan" data-id="{{ $m->id }}" data-nama="{{ $m->nama }}">Aktifkan</button></td>
  @endif
 </tr>
@endforeach
@if(!count($baris))<tr><td colspan="7" class="text-center text-muted">{{ empty($bsiInduk) ? 'BSI Induk belum diatur.' : 'BSI Induk belum mengisi daftar harga acuan.' }}</td></tr>@endif
</tbody></table></div>
<div class="box-footer"><button class="btn btn-sm btn-primary" {{ count($baris) ? '' : 'disabled' }}><i class="fa fa-save"></i> Simpan semua margin</button></div></div>
</form>

@foreach($baris as $b)@if($b->sampah)
<form id="putus-{{ $b->sampah->id }}" method="post" action="{{ CRUDBooster::mainpath('harga-putuskan') }}">{{ csrf_field() }}@if(!empty($adalahPusat))<input type="hidden" name="bsu_id" value="{{ $bsuId }}">@endif<input type="hidden" name="sampah_id" value="{{ $b->sampah->id }}"></form>
@endif @endforeach

@if(count($belumTerhubung) && count($master))
<div class="box box-default"><div class="box-header"><h3 class="box-title">Hubungkan sampah lama ke harga BSI</h3></div>
<div class="box-body"><p class="text-muted">Harga beli nasabah saat ini tidak berubah; margin awal dihitung otomatis.</p>
<form method="post" action="{{ CRUDBooster::mainpath('harga-hubungkan') }}" class="form-inline">{{ csrf_field() }}
@if(!empty($adalahPusat))<input type="hidden" name="bsu_id" value="{{ $bsuId }}">@endif
<select name="sampah_id" class="form-control" required>@foreach($belumTerhubung as $x)<option value="{{ $x->id }}">{{ $x->name }} (Rp {{ number_format($x->price_per_kg,0,',','.') }})</option>@endforeach</select>
<i class="fa fa-arrow-right"></i>
<select name="bsi_harga_id" class="form-control" required>@foreach($master as $m)<option value="{{ $m->id }}">{{ $m->nama }} (BSI Rp {{ number_format($m->harga,0,',','.') }})</option>@endforeach</select>
<button class="btn btn-sm btn-primary">Hubungkan</button></form></div></div>
@endif

<form id="f-aktif" method="post" action="{{ CRUDBooster::mainpath('harga-aktifkan') }}">{{ csrf_field() }}
@if(!empty($adalahPusat))<input type="hidden" name="bsu_id" value="{{ $bsuId }}">@endif
<input type="hidden" name="bsi_harga_id"><input type="hidden" name="type" value="nominal"><input type="hidden" name="value"></form>
@endsection

@push('bottom')
<script>
(function(){
  function rp(n){return 'Rp '+Math.round(n).toLocaleString('id-ID');}
  function hitung(tr){
    var bsi=parseFloat(tr.getAttribute('data-bsi')), j=tr.querySelector('.jenis'), v=tr.querySelector('.nilai');
    if(!j||!v) return; var val=parseFloat(v.value)||0;
    var margin = j.value==='persen' ? bsi*val/100 : val;
    tr.querySelector('.hasil').textContent = rp(Math.max(0,bsi-margin));
  }
  document.querySelectorAll('#tbl-harga tbody tr').forEach(function(tr){
    tr.querySelectorAll('.jenis,.nilai').forEach(function(el){el.addEventListener('input',function(){hitung(tr);});});
  });
  var tbl=document.getElementById('tbl-harga');
  if(tbl){
    tbl.addEventListener('click',function(e){
      var btn=e.target.closest('.btn-aktifkan');
      if(!btn) return;
      var id=btn.getAttribute('data-id'), nama=btn.getAttribute('data-nama')||'';
      var v=prompt('Margin awal untuk "'+nama+'" (Rupiah per kg). Boleh 0, bisa diubah nanti:','0');
      if(v===null) return;
      var f=document.getElementById('f-aktif');
      f.bsi_harga_id.value=id; f.value.value=parseFloat(v)||0; f.submit();
    });
  }
})();
</script>
@endpush
