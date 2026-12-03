@extends('crudbooster::admin_template')
@section('content')
<style>#daftar-bsu{max-height:360px;overflow:auto;border:1px solid #ddd;border-radius:4px;padding:6px 10px} #daftar-bsu label{display:block;font-weight:normal;padding:4px 0;margin:0;border-bottom:1px solid #f1f1f1;cursor:pointer} #daftar-bsu input{vertical-align:middle;margin:0 6px 0 0}</style>
<p><a href="{{ CRUDBooster::mainpath() }}" class="btn btn-sm btn-default"><i class="fa fa-arrow-left"></i> Kembali</a></p>
@if(!empty($adalahPusat) && count($bsiList))
<div class="box box-info"><div class="box-body">
 <form method="get" action="{{ CRUDBooster::mainpath('kirim') }}" class="form-inline">
  <label for="filter-bsi" style="margin-right:8px"><i class="fa fa-building"></i> Sumber BSI (opsional):</label>
  <select name="bsi_id" id="filter-bsi" class="form-control" onchange="this.form.submit()">
   <option value="">Semua BSU (tanpa lampiran harga otomatis)</option>
   @foreach($bsiList as $b)
    <option value="{{ $b->id }}" {{ (int)$b->id === (int)$bsiId ? 'selected' : '' }}>{{ $b->name }}</option>
   @endforeach
  </select>
  <span class="help-inline text-muted" style="margin-left:8px">Pilih BSI untuk menyaring BSU binaan dan melampirkan daftar harga BSI tersebut.</span>
 </form>
</div></div>
@endif
<form method="post" action="{{ CRUDBooster::mainpath('kirim') }}" id="f" enctype="multipart/form-data">{{ csrf_field() }}
@if(!empty($bsiId))<input type="hidden" name="bsi_id" value="{{ $bsiId }}">@endif
<div class="row">
 <div class="col-md-6"><div class="box box-success"><div class="box-header"><h3 class="box-title">1. Isi pengumuman</h3></div><div class="box-body">
  <div class="form-group"><label>Judul</label><input name="judul" class="form-control" maxlength="150" required value="{{ old('judul', 'Pembaruan harga acuan sampah BSI') }}"></div>
  <div class="form-group"><label>Isi</label><textarea name="isi" rows="7" class="form-control" maxlength="5000" required>{{ old('isi', "Yth. Pengurus BSU,\n\nHarga acuan sampah dari BSI telah diperbarui. Mohon periksa Harga & Margin di menu Master Sampah dan sesuaikan margin unit Anda bila diperlukan.\n\nTerima kasih.") }}</textarea></div>
  <div class="checkbox"><label><input type="checkbox" name="sertakan_harga" value="1" {{ (session()->has('_old_input') ? old('sertakan_harga') : ($jmlHarga ? 1 : 0)) ? 'checked' : '' }} {{ $jmlHarga ? '' : 'disabled' }}> <b>Lampirkan daftar harga acuan terbaru</b> ({{ $jmlHarga }} jenis aktif{{ !$bsiId && !empty($adalahPusat) ? ' — pilih BSI di atas dulu' : ', dicatat apa adanya saat dikirim' }})</label></div>
  <div class="checkbox"><label><input type="checkbox" name="lampirkan_excel" value="1" {{ old('lampirkan_excel') ? 'checked' : '' }} {{ $jmlHarga ? '' : 'disabled' }}> <b>Lampirkan daftar harga sebagai file Excel</b> (dibuat otomatis, agar BSU dapat menyimpannya)</label></div>
  <div class="form-group" style="margin-top:12px"><label><i class="fa fa-paperclip"></i> Lampirkan file (opsional)</label>
   <input type="file" name="lampiran[]" id="lampiran" class="form-control" multiple accept=".pdf,.xlsx,.xls,.csv,.docx,.doc,.jpg,.jpeg,.png">
   <p class="help-block">Maks. 5 file, masing-masing 5 MB. Format: PDF, Excel, CSV, Word, JPG, PNG.@if(!empty($batasUnggah) && $batasUnggah < 26214400) Batas server saat ini {{ max(1, (int) round($batasUnggah/1048576)) }} MB per kiriman (atur <code>upload_max_filesize</code>/<code>post_max_size</code> di php.ini bila perlu).@endif</p>
   <div id="info-file" class="text-danger"></div></div>
 </div></div></div>
 <div class="col-md-6"><div class="box box-primary"><div class="box-header"><h3 class="box-title">2. Pilih BSU tujuan <span class="label label-primary" id="hitung">0 dipilih</span></h3></div><div class="box-body">
  <div class="row" style="margin-bottom:8px">
   <div class="col-sm-6"><input type="search" id="cari" class="form-control" placeholder="Cari nama BSU…"></div>
   <div class="col-sm-6"><select id="kel" class="form-control"><option value="">Semua kelurahan</option>@foreach($kelurahan as $k)<option value="{{ $k }}">{{ $k }}</option>@endforeach</select></div>
  </div>
  <p><button type="button" class="btn btn-xs btn-default" id="semua">Pilih semua yang tampil</button> <button type="button" class="btn btn-xs btn-default" id="kosong">Kosongkan pilihan</button></p>
  <div id="daftar-bsu">
   @forelse($bsu as $b)
   <label class="item" data-n="{{ mb_strtolower($b->name) }}" data-k="{{ $b->kelurahan ?? '' }}"><input type="checkbox" name="bsu[]" value="{{ $b->id }}" {{ in_array($b->id, (array) old('bsu', [])) ? 'checked' : '' }}>{{ $b->name }}
     @if($b->kelurahan || (!empty($adalahPusat) && $b->nama_bsi))<small class="text-muted"> — {{ implode(' · ', array_filter([$b->kelurahan ? 'Kel. '.$b->kelurahan : null, (!empty($adalahPusat) && $b->nama_bsi) ? $b->nama_bsi : null])) }}</small>@endif</label>
   @empty
   <p class="text-muted" style="margin:8px 0">{{ !empty($bsiId) ? 'Belum ada BSU aktif yang terhubung ke BSI ini. Atur kolom BSI Induk di Users Management.' : 'Belum ada akun BSU aktif.' }}</p>
   @endforelse
  </div>
 </div></div></div>
</div>
<button class="btn btn-sm btn-success" id="kirim"><i class="fa fa-paper-plane"></i> Kirim pengumuman</button>
</form>
@endsection
@push('bottom')
<script>
(function(){
 var items=[].slice.call(document.querySelectorAll('#daftar-bsu .item')), hit=document.getElementById('hitung');
 function ceklis(e){return e.querySelector('input');}
 function update(){hit.textContent=items.filter(function(e){return ceklis(e).checked;}).length+' dipilih';}
 function saring(){var t=document.getElementById('cari').value.trim().toLowerCase(),k=document.getElementById('kel').value;
   items.forEach(function(e){e.style.display=(!t||e.dataset.n.indexOf(t)>-1)&&(!k||e.dataset.k===k)?'':'none';});}
 document.getElementById('cari').addEventListener('input',saring);
 document.getElementById('kel').addEventListener('change',saring);
 document.getElementById('semua').onclick=function(){items.forEach(function(e){if(e.style.display!=='none')ceklis(e).checked=true;});update();};
 document.getElementById('kosong').onclick=function(){items.forEach(function(e){ceklis(e).checked=false;});update();};
 document.getElementById('daftar-bsu').addEventListener('change',update); update();
 document.getElementById('lampiran').addEventListener('change',function(){
   var f=[].slice.call(this.files), info=document.getElementById('info-file'), salah='';
   if(f.length>5) salah='Maksimal 5 file.';
   f.forEach(function(x){ if(!salah && x.size>5*1024*1024) salah='File "'+x.name+'" melebihi 5 MB.'; });
   info.textContent=salah; if(salah) this.value='';
 });
 document.getElementById('f').addEventListener('submit',function(e){
   var n=items.filter(function(x){return ceklis(x).checked;}).length;
   if(n<1){e.preventDefault();alert('Pilih minimal satu BSU tujuan.');return;}
   if(!confirm('Kirim pengumuman ini ke '+n+' BSU?')){e.preventDefault();return;}
   document.getElementById('kirim').disabled=true;
 });
})();
</script>
@endpush

