@extends('crudbooster::admin_template')
@section('content')
<p><a href="{{ CRUDBooster::mainpath() }}" class="btn btn-sm btn-default"><i class="fa fa-arrow-left"></i> Kembali ke Akun BSU</a></p>

<form method="post" action="{{ CRUDBooster::mainpath('atur-bsi') }}" id="f-atur-bsi">{{ csrf_field() }}
<div class="box box-primary">
 <div class="box-header with-border">
  <h3 class="box-title"><i class="fa fa-link"></i> Hubungkan BSU ke BSI Induk secara Massal</h3>
 </div>
 <div class="box-body">
  <div class="row" style="margin-bottom:14px">
   <div class="col-md-5">
    <div class="form-group">
     <label for="bsi_id">Pilih BSI Induk tujuan</label>
     <select name="bsi_id" id="bsi_id" class="form-control">
      <option value="">— Lepas BSI Induk (kosongkan) —</option>
      @foreach($bsiList as $b)
       <option value="{{ $b->id }}">{{ $b->name }}{{ $b->status === 'Inactive' ? ' (Nonaktif)' : '' }}</option>
      @endforeach
     </select>
    </div>
   </div>
   <div class="col-md-3">
    <div class="form-group">
     <label for="cari-bsu">Cari BSU</label>
     <input type="search" id="cari-bsu" class="form-control" placeholder="Ketik nama BSU…">
    </div>
   </div>
   <div class="col-md-2">
    <div class="form-group">
     <label for="filter-kel">Kelurahan</label>
     <select id="filter-kel" class="form-control">
      <option value="">Semua</option>
      @foreach($kelurahan as $k)
       <option value="{{ $k }}">{{ $k }}</option>
      @endforeach
     </select>
    </div>
   </div>
   <div class="col-md-2">
    <div class="form-group">
     <label for="filter-status-bsi">Status BSI</label>
     <select id="filter-status-bsi" class="form-control">
      <option value="">Semua</option>
      <option value="belum">Belum punya BSI</option>
      <option value="sudah">Sudah punya BSI</option>
     </select>
    </div>
   </div>
  </div>

  <p>
   <button type="button" class="btn btn-xs btn-default" id="btn-semua">Pilih semua yang tampil</button>
   <button type="button" class="btn btn-xs btn-default" id="btn-kosong">Kosongkan pilihan</button>
   <span class="label label-primary" id="lbl-hitung" style="margin-left:8px">0 BSU dipilih</span>
  </p>

  <div class="table-responsive">
   <table class="table table-bordered table-striped" id="tbl-bsu">
    <thead>
     <tr>
      <th style="width:40px" class="text-center">#</th>
      <th>Nama BSU</th>
      <th>Kelurahan</th>
      <th>BSI Induk Saat Ini</th>
      <th>Status Akun</th>
     </tr>
    </thead>
    <tbody>
    @forelse($bsuList as $u)
     <tr class="baris-bsu" data-nama="{{ mb_strtolower($u->name) }}" data-kel="{{ $u->kelurahan ?? '' }}" data-bsi="{{ $u->bsi_id ? 'sudah' : 'belum' }}">
      <td class="text-center">
       <input type="checkbox" class="cb-bsu" name="bsu_ids[]" value="{{ $u->id }}">
      </td>
      <td><b>{{ $u->name }}</b></td>
      <td>{{ $u->kelurahan ?: '-' }}</td>
      <td>
       @if($u->nama_bsi)
        <span class="label label-info">{{ $u->nama_bsi }}</span>
       @else
        <span class="label label-default">Belum diatur</span>
       @endif
      </td>
      <td>
       @if($u->status === 'Inactive')
        <span class="label label-danger">Inactive</span>
       @else
        <span class="label label-success">{{ $u->status ?: 'Active' }}</span>
       @endif
      </td>
     </tr>
    @empty
     <tr><td colspan="5" class="text-center text-muted">Belum ada akun BSU.</td></tr>
    @endforelse
    </tbody>
   </table>
  </div>
 </div>
 <div class="box-footer">
  <button type="submit" class="btn btn-sm btn-primary" id="btn-simpan"><i class="fa fa-save"></i> Terapkan BSI Induk</button>
  <span class="text-muted" style="margin-left:8px">Jika BSU berpindah BSI Induk, sambungan harga ke BSI lama akan otomatis dilepas.</span>
 </div>
</div>
</form>
@endsection

@push('bottom')
<script>
(function(){
  var rows = [].slice.call(document.querySelectorAll('#tbl-bsu tr.baris-bsu'));
  var lbl = document.getElementById('lbl-hitung');

  function updateHitung() {
    var n = rows.filter(function(r){ return r.querySelector('.cb-bsu').checked; }).length;
    lbl.textContent = n + ' BSU dipilih';
    return n;
  }

  function saring() {
    var q = document.getElementById('cari-bsu').value.trim().toLowerCase();
    var kel = document.getElementById('filter-kel').value;
    var st = document.getElementById('filter-status-bsi').value;
    rows.forEach(function(r){
      var ok = (!q || r.dataset.nama.indexOf(q) > -1)
        && (!kel || r.dataset.kel === kel)
        && (!st || r.dataset.bsi === st);
      r.style.display = ok ? '' : 'none';
    });
  }

  document.getElementById('cari-bsu').addEventListener('input', saring);
  document.getElementById('filter-kel').addEventListener('change', saring);
  document.getElementById('filter-status-bsi').addEventListener('change', saring);

  document.getElementById('btn-semua').onclick = function() {
    rows.forEach(function(r){ if (r.style.display !== 'none') r.querySelector('.cb-bsu').checked = true; });
    updateHitung();
  };
  document.getElementById('btn-kosong').onclick = function() {
    rows.forEach(function(r){ r.querySelector('.cb-bsu').checked = false; });
    updateHitung();
  };
  document.getElementById('tbl-bsu').addEventListener('change', updateHitung);

  document.getElementById('f-atur-bsi').addEventListener('submit', function(e) {
    var n = updateHitung();
    if (n < 1) { e.preventDefault(); alert('Pilih minimal satu BSU terlebih dahulu.'); return; }
    var sel = document.getElementById('bsi_id');
    var labelBsi = sel.options[sel.selectedIndex].text;
    if (!confirm('Terapkan "' + labelBsi + '" ke ' + n + ' BSU terpilih?')) { e.preventDefault(); return; }
    document.getElementById('btn-simpan').disabled = true;
  });

  updateHitung();
})();
</script>
@endpush

