<?php namespace App\Http\Controllers;

use App\Exports\DaftarHargaExport;
use App\Http\Controllers\Concerns\CekPeran;
use App\Services\HargaService;
use App\Services\KatalogHargaService;
use CRUDBooster;
use DB;
use Illuminate\Support\Facades\Session;
use Maatwebsite\Excel\Facades\Excel;

/** Harga acuan Bank Sampah Induk (BSI) per akun BSI. Hanya BSI, Admin, Super Admin. */
class AdminBsiHargaController extends \crocodicstudio\crudbooster\controllers\CBController
{
    use CekPeran;

    private $hargaBaru = null;

    public function cbInit()
    {
        $this->title_field = "nama";
        $this->limit = "20";
        $this->orderby = "nama,asc";
        $this->global_privilege = false;
        $this->button_table_action = true;
        $this->button_bulk_action = false;
        $this->button_action_style = "button_icon";
        $this->button_add = true;
        $this->button_edit = true;
        $this->button_delete = false; // nonaktifkan lewat status, jangan hapus (riwayat harus utuh)
        $this->button_detail = true;
        $this->button_show = true;
        $this->button_filter = true;
        $this->button_import = false;
        $this->button_export = true;
        $this->table = "bsi_harga";

        $this->col = [];
        $this->col[] = ["label" => "No", "callback_php" => '($row->index_number = (++$GLOBALS["index_number"]))'];
        if ($this->adalahPusat()) {
            $this->col[] = ["label" => "BSI", "name" => "bsi_id", "join" => "cms_users,name"];
        }
        $this->col[] = ["label" => "Jenis Sampah", "name" => "nama"];
        $this->col[] = ["label" => "Kategori", "name" => "kategori"];
        $this->col[] = [
            "label" => "Harga BSI / kg",
            "name" => "harga",
            "callback_php" => '"Rp. ".number_format($row->harga,0,",",".")',
        ];
        $this->col[] = ["label" => "Poin / kg", "name" => "poin_per_kg"];
        $this->col[] = [
            "label" => "Status",
            "name" => "is_active",
            "callback_php" => '$row->is_active ? "Aktif" : "Nonaktif"',
        ];
        $this->col[] = [
            "label" => "Diperbarui",
            "name" => "updated_at",
            "callback_php" => '$row->updated_at ? date("d/m/Y H:i", strtotime($row->updated_at)) : "-"',
        ];

        $this->form = [];
        if ($this->adalahPusat()) {
            $bsiPrivId = $this->idBsi();
            $this->form[] = [
                'label' => 'Bank Sampah Induk (BSI)',
                'name' => 'bsi_id',
                'type' => 'select2',
                'datatable' => 'cms_users,name',
                'datatable_where' => $bsiPrivId > 0 ? 'id_cms_privileges = ' . $bsiPrivId : '1 = 0',
                'validation' => 'required|integer',
                'required' => true,
                'width' => 'col-sm-8',
                'help' => 'Pilih akun BSI pemilik harga acuan ini.',
            ];
        }
        $this->form[] = [
            'label' => 'Nama Jenis Sampah',
            'name' => 'nama',
            'type' => 'text',
            'validation' => 'required|string|min:2|max:120',
            'width' => 'col-sm-8',
        ];
        $this->form[] = [
            'label' => 'Kategori',
            'name' => 'kategori',
            'type' => 'text',
            'validation' => 'nullable|string|max:80',
            'width' => 'col-sm-8',
            'help' => 'Contoh: Plastik, Kertas, Logam, Kaca',
        ];
        $this->form[] = [
            'label' => 'Penjelasan',
            'name' => 'deskripsi',
            'type' => 'textarea',
            'validation' => 'nullable|string|max:1000',
            'width' => 'col-sm-8',
            'help' => 'Deskripsi singkat jenis sampah.',
        ];
        $this->form[] = [
            'label' => 'Foto Contoh',
            'name' => 'image',
            'type' => 'upload',
            'validation' => 'nullable|image|max:5000',
            'width' => 'col-sm-8',
            'help' => 'JPG/PNG, maks 5 MB (opsional).',
        ];
        $this->form[] = [
            'label' => 'Harga Acuan BSI per kg (Rp)',
            'name' => 'harga',
            'type' => 'number',
            'validation' => 'required|integer|min:0|max:100000000',
            'width' => 'col-sm-8',
            'help' => 'Saat harga diubah, harga beli semua BSU binaan yang terhubung ikut dihitung ulang dan BSU diberi notifikasi.',
        ];
        $this->form[] = [
            'label' => 'Poin per kg (bawaan)',
            'name' => 'poin_per_kg',
            'type' => 'number',
            'validation' => 'required|integer|min:0|max:100000',
            'width' => 'col-sm-8',
        ];
        $this->form[] = [
            'label' => 'Status',
            'name' => 'is_active',
            'type' => 'select',
            'dataenum' => '1|Aktif;0|Nonaktif',
            'validation' => 'required|in:0,1',
            'width' => 'col-sm-4',
        ];

        $this->addaction = [];
        $this->addaction[] = [
            'label' => 'Riwayat',
            'url' => CRUDBooster::mainpath('riwayat/[id]'),
            'icon' => 'fa fa-history',
            'color' => 'info',
        ];

        $this->index_button = [];
        $this->index_button[] = [
            'label' => 'Isi Harga Cepat',
            'url' => CRUDBooster::mainpath('isi-cepat'),
            'icon' => 'fa fa-table',
            'color' => 'primary',
        ];
        $this->index_button[] = [
            'label' => 'Impor dari File',
            'url' => CRUDBooster::mainpath('impor'),
            'icon' => 'fa fa-upload',
            'color' => 'warning',
        ];
        $this->index_button[] = [
            'label' => 'Kirim Pengumuman ke BSU',
            'url' => CRUDBooster::adminPath('bsi_pengumuman/kirim'),
            'icon' => 'fa fa-bullhorn',
            'color' => 'success',
        ];
        $this->index_button[] = [
            'label' => 'Riwayat Semua Perubahan',
            'url' => CRUDBooster::mainpath('riwayat'),
            'icon' => 'fa fa-history',
            'color' => 'info',
        ];

        $this->button_selected = [];
        $this->alert = [];
        $this->table_row_color = [];
        $this->index_statistic = [];
        $this->script_js = $this->skripSaran();
        $this->pre_index_html = null;
        $this->post_index_html = null;
        $this->load_js = [];
        $this->style_css = null;
        $this->load_css = [];
    }

    public function getIndex()
    {
        $this->wajibPeran([1, 2, 'bsi']);
        return parent::getIndex();
    }

    public function getAdd()
    {
        $this->wajibPeran([1, 2, 'bsi']);
        return parent::getAdd();
    }

    public function getEdit($id)
    {
        $this->wajibPeran([1, 2, 'bsi']);
        if ($this->adalahBsi()) {
            $this->wajibMilik('bsi_harga', $id, 'bsi_id');
        }
        return parent::getEdit($id);
    }

    public function getDetail($id)
    {
        $this->wajibPeran([1, 2, 'bsi']);
        if ($this->adalahBsi()) {
            $this->wajibMilik('bsi_harga', $id, 'bsi_id');
        }
        return parent::getDetail($id);
    }

    public function hook_query_index(&$query)
    {
        $limit = max(1, (int) request('limit', $this->limit));
        $page = max(1, (int) request('page', 1));
        $GLOBALS['index_number'] = ($page - 1) * $limit;
        if ($this->adalahBsi()) {
            $query->where('bsi_harga.bsi_id', (int) CRUDBooster::myId());
        }
    }

    public function hook_before_add(&$postdata)
    {
        $this->wajibPeran([1, 2, 'bsi']);
        $bsiId = $this->adalahBsi()
            ? (int) CRUDBooster::myId()
            : $this->validasiAkunBsi($postdata['bsi_id'] ?? 0);

        $postdata['bsi_id'] = $bsiId;
        $postdata['nama'] = KatalogHargaService::rapikan($postdata['nama'] ?? '');
        $postdata['kategori'] = KatalogHargaService::rapikan($postdata['kategori'] ?? '') ?: null;
        $this->pastikanNamaUnik($bsiId, $postdata['nama']);
        $postdata['updated_by'] = CRUDBooster::myId();
    }

    public function hook_after_add($id)
    {
        $harga = (int) DB::table('bsi_harga')->where('id', $id)->value('harga');
        app(HargaService::class)->catatHargaAwalBsi($id, $harga, CRUDBooster::myId());
    }

    public function hook_before_edit(&$postdata, $id)
    {
        $this->wajibPeran([1, 2, 'bsi']);
        if ($this->adalahBsi()) {
            $this->wajibMilik('bsi_harga', $id, 'bsi_id');
            $bsiId = (int) CRUDBooster::myId();
        } else {
            $bsiId = $this->validasiAkunBsi($postdata['bsi_id'] ?? 0);
        }

        $postdata['bsi_id'] = $bsiId;
        $postdata['nama'] = KatalogHargaService::rapikan($postdata['nama'] ?? '');
        $postdata['kategori'] = KatalogHargaService::rapikan($postdata['kategori'] ?? '') ?: null;
        $this->pastikanNamaUnik($bsiId, $postdata['nama'], (int) $id);

        // Harga TIDAK ditulis oleh CRUDBooster; diproses HargaService agar riwayat, sinkron BSU, dan notifikasi jalan.
        $this->hargaBaru = array_key_exists('harga', $postdata) ? (int) $postdata['harga'] : null;
        unset($postdata['harga']);
        $postdata['updated_by'] = CRUDBooster::myId();
    }

    public function hook_after_edit($id)
    {
        if ($this->hargaBaru !== null) {
            $n = app(HargaService::class)->ubahHargaBsi($id, $this->hargaBaru, CRUDBooster::myId());
            if ($n > 0) {
                Session::flash('message', "Data berhasil diperbarui. $n BSU terdampak dan diberi notifikasi.");
                Session::flash('message_type', 'success');
            }
        }
    }

    private function daftarAkunBsi()
    {
        $privId = $this->idBsi();
        if ($privId < 1) {
            return collect();
        }
        return DB::table('cms_users')
            ->where('id_cms_privileges', $privId)
            ->orderBy('name')
            ->get(['id', 'name', 'status']);
    }

    private function validasiAkunBsi($bsiId)
    {
        $bsiId = (int) $bsiId;
        $ok = $bsiId > 0 && DB::table('cms_users')
            ->where('id', $bsiId)
            ->where('id_cms_privileges', $this->idBsi())
            ->exists();
        if (!$ok) {
            $res = redirect()->back()->with([
                'message' => 'Pilih akun BSI yang valid terlebih dahulu.',
                'message_type' => 'warning',
            ])->withInput();
            Session::driver()->save();
            $res->send();
            exit;
        }
        return $bsiId;
    }

    /** Tentukan bsi_id aktif untuk halaman kustom (BSI = diri sendiri; Super Admin/Admin = pilihan dropdown). */
    private function resolveTargetBsiId($bsiList, $wajib = true)
    {
        if ($this->adalahBsi()) {
            return (int) CRUDBooster::myId();
        }
        $reqId = (int) request('bsi_id');
        if ($reqId > 0 && $bsiList->contains('id', $reqId)) {
            return $reqId;
        }
        if ($bsiList->count() > 0) {
            return (int) $bsiList->first()->id;
        }
        if ($wajib) {
            CRUDBooster::redirect(CRUDBooster::mainpath(), 'Belum ada akun BSI. Buat akun BSI terlebih dahulu melalui menu Akun BSI.', 'warning');
        }
        return 0;
    }

    /** Cegah duplikasi nama case-insensitive per BSI agar KatalogHargaService tetap konsisten. */
    private function pastikanNamaUnik($bsiId, $nama, $ignoreId = null)
    {
        $kunci = KatalogHargaService::kunci($nama);
        $q = DB::table('bsi_harga')
            ->where('bsi_id', (int) $bsiId)
            ->whereRaw('LOWER(TRIM(nama)) = ?', [$kunci]);
        if ($ignoreId) {
            $q->where('id', '!=', $ignoreId);
        }
        if ($q->exists()) {
            $res = redirect()->back()->with([
                'message' => 'Nama jenis sampah "' . $nama . '" sudah ada pada BSI tersebut.',
                'message_type' => 'warning',
            ])->withInput();
            Session::driver()->save();
            $res->send();
            exit;
        }
    }

    /** Riwayat perubahan harga acuan (semua atau satu jenis; terfilter per BSI). */
    public function getRiwayat($id = null)
    {
        $this->wajibPeran([1, 2, 'bsi']);
        $this->cbLoader();

        $bsiList = $this->adalahPusat() ? $this->daftarAkunBsi() : collect();
        $filterBsiId = null;

        if ($id) {
            if ($this->adalahBsi()) {
                $this->wajibMilik('bsi_harga', (int) $id, 'bsi_id');
            }
        } elseif ($this->adalahBsi()) {
            $filterBsiId = (int) CRUDBooster::myId();
        } else {
            $reqBsi = (int) request('bsi_id');
            if ($reqBsi > 0 && $bsiList->contains('id', $reqBsi)) {
                $filterBsiId = $reqBsi;
            }
        }

        $item = $id ? DB::table('bsi_harga')->where('id', (int) $id)->first(['nama', 'bsi_id']) : null;
        $data = [
            'page_title' => 'Riwayat Perubahan Harga BSI',
            'rows' => app(HargaService::class)->riwayatBsi($id ? (int) $id : null, 300, $filterBsiId),
            'judul' => $item ? $item->nama : null,
            'kembali' => CRUDBooster::mainpath(),
            'adalahPusat' => $this->adalahPusat(),
            'bsiList' => $bsiList,
            'filterBsiId' => $filterBsiId,
            'itemId' => $id ? (int) $id : null,
        ];
        return view('admin.bsi_riwayat', $data);
    }

    // ------------------------------------------------------------ isi harga cepat & impor file

    /** Daftar kategori & jenis (gabungan master BSI + yang sudah dipakai BSU) untuk saran di form. */
    public function getKatalog()
    {
        $this->wajibPeran([1, 2, 'bsi']);
        $bsiList = $this->adalahPusat() ? $this->daftarAkunBsi() : collect();
        $bsiId = $this->resolveTargetBsiId($bsiList, false);
        $svc = app(KatalogHargaService::class);
        $k = $bsiId > 0 ? $svc->katalog($bsiId) : [];
        return response()->json([
            'kategori' => $svc->daftarKategori($k, $bsiId),
            'item' => array_map(function ($i) {
                return ['nama' => $i['nama'], 'kategori' => $i['kategori'], 'ref' => $i['ref']];
            }, $k),
        ]);
    }

    public function getIsiCepat()
    {
        $this->wajibPeran([1, 2, 'bsi']);
        $this->cbLoader();
        $bsiList = $this->adalahPusat() ? $this->daftarAkunBsi() : collect();
        $bsiId = $this->resolveTargetBsiId($bsiList, true);
        $bsiAktif = $this->adalahPusat()
            ? $bsiList->firstWhere('id', $bsiId)
            : (object) ['id' => $bsiId, 'name' => CRUDBooster::myName()];

        $svc = app(KatalogHargaService::class);
        $katalog = $svc->katalog($bsiId);
        $kelompok = [];
        foreach ($katalog as $i) {
            $kelompok[$i['kategori'] !== '' ? $i['kategori'] : 'Tanpa kategori'][] = $i;
        }
        return view('admin.bsi_isi_cepat', [
            'page_title' => 'Isi Harga Cepat',
            'kelompok' => $kelompok,
            'kategori' => $svc->daftarKategori($katalog, $bsiId),
            'total' => count($katalog),
            'belum' => count(array_filter($katalog, function ($i) {
                return $i['harga'] === null;
            })),
            'adalahPusat' => $this->adalahPusat(),
            'bsiList' => $bsiList,
            'bsiId' => $bsiId,
            'bsiNama' => $bsiAktif ? $bsiAktif->name : '',
        ]);
    }

    public function postIsiCepat()
    {
        $this->wajibPeran([1, 2, 'bsi']);
        $bsiId = $this->adalahBsi()
            ? (int) CRUDBooster::myId()
            : $this->validasiAkunBsi(request('bsi_id', 0));

        $rowsJson = request('rows_json');
        if (is_string($rowsJson) && trim($rowsJson) !== '') {
            $rows = json_decode($rowsJson, true);
            if (!is_array($rows)) {
                CRUDBooster::redirect(CRUDBooster::mainpath('isi-cepat?bsi_id=' . $bsiId), 'Format data tidak valid. Muat ulang halaman dan coba lagi.', 'warning');
            }
        } else {
            $rows = (array) request('row', []);
        }

        try {
            $r = app(KatalogHargaService::class)->simpanCepat($rows, (int) CRUDBooster::myId(), $bsiId);
        } catch (\InvalidArgumentException $e) {
            CRUDBooster::redirect(CRUDBooster::mainpath('isi-cepat?bsi_id=' . $bsiId), $e->getMessage(), 'warning');
        }
        CRUDBooster::insertLog('Isi harga cepat (BSI #' . $bsiId . '): ' . json_encode($r));
        CRUDBooster::redirect(CRUDBooster::mainpath(), $this->ringkasanHasil($r), 'success');
    }

    public function getImpor()
    {
        $this->wajibPeran([1, 2, 'bsi']);
        $this->cbLoader();
        $bsiList = $this->adalahPusat() ? $this->daftarAkunBsi() : collect();
        $bsiId = $this->resolveTargetBsiId($bsiList, true);
        $bsiAktif = $this->adalahPusat()
            ? $bsiList->firstWhere('id', $bsiId)
            : (object) ['id' => $bsiId, 'name' => CRUDBooster::myName()];

        return view('admin.bsi_impor', [
            'page_title' => 'Impor Harga Acuan dari File',
            'pratinjau' => null,
            'token' => null,
            'adalahPusat' => $this->adalahPusat(),
            'bsiList' => $bsiList,
            'bsiId' => $bsiId,
            'bsiNama' => $bsiAktif ? $bsiAktif->name : '',
        ]);
    }

    public function getTemplate()
    {
        $this->wajibPeran([1, 2, 'bsi']);
        $bsiList = $this->adalahPusat() ? $this->daftarAkunBsi() : collect();
        $bsiId = $this->resolveTargetBsiId($bsiList, true);
        $svc = app(KatalogHargaService::class);
        return Excel::download(
            new DaftarHargaExport('Harga BSI', KatalogHargaService::judulTemplate(), $svc->barisTemplate($bsiId)),
            'template-harga-acuan-bsi.xlsx'
        );
    }

    /** Langkah 1: unggah file -> tampilkan pratinjau (belum ada yang disimpan). */
    public function postImpor()
    {
        $this->wajibPeran([1, 2, 'bsi']);
        $this->cbLoader();
        $bsiList = $this->adalahPusat() ? $this->daftarAkunBsi() : collect();
        $bsiId = $this->adalahBsi()
            ? (int) CRUDBooster::myId()
            : $this->validasiAkunBsi(request('bsi_id', 0));
        $bsiAktif = $this->adalahPusat()
            ? $bsiList->firstWhere('id', $bsiId)
            : (object) ['id' => $bsiId, 'name' => CRUDBooster::myName()];

        $file = request()->file('berkas');
        $svc = app(KatalogHargaService::class);
        try {
            if (!$file || !$file->isValid()) {
                throw new \InvalidArgumentException('Pilih file terlebih dahulu (atau file melebihi batas unggah server).');
            }
            $pratinjau = $svc->pratinjau($svc->bacaFile($file), $bsiId);
        } catch (\InvalidArgumentException $e) {
            CRUDBooster::redirect(CRUDBooster::mainpath('impor?bsi_id=' . $bsiId), $e->getMessage(), 'warning');
        }
        $token = $svc->simpanPratinjau((int) CRUDBooster::myId(), $bsiId, $pratinjau['baris']);
        return view('admin.bsi_impor', [
            'page_title' => 'Pratinjau Impor Harga',
            'pratinjau' => $pratinjau,
            'token' => $token,
            'adalahPusat' => $this->adalahPusat(),
            'bsiList' => $bsiList,
            'bsiId' => $bsiId,
            'bsiNama' => $bsiAktif ? $bsiAktif->name : '',
        ]);
    }

    /** Langkah 2: terapkan pratinjau yang sudah diperiksa. */
    public function postImporTerapkan()
    {
        $this->wajibPeran([1, 2, 'bsi']);
        try {
            $r = app(KatalogHargaService::class)->terapkanImpor((int) CRUDBooster::myId(), request('token'));
        } catch (\InvalidArgumentException $e) {
            CRUDBooster::redirect(CRUDBooster::mainpath('impor'), $e->getMessage(), 'warning');
        }
        CRUDBooster::insertLog('Impor harga acuan (BSI #' . ($r['bsi_id'] ?? 0) . '): ' . json_encode($r));
        $tujuan = request('lanjut_kirim')
            ? CRUDBooster::adminPath('bsi_pengumuman/kirim' . (!empty($r['bsi_id']) && $this->adalahPusat() ? '?bsi_id=' . (int) $r['bsi_id'] : ''))
            : CRUDBooster::mainpath();
        CRUDBooster::redirect($tujuan, $this->ringkasanHasil($r), 'success');
    }

    private function ringkasanHasil(array $r)
    {
        $t = [];
        if (!empty($r['dibuat'])) {
            $t[] = $r['dibuat'] . ' jenis baru';
        }
        if (!empty($r['harga_berubah'])) {
            $t[] = $r['harga_berubah'] . ' harga diubah';
        }
        if (!empty($r['data_berubah'])) {
            $t[] = $r['data_berubah'] . ' data diperbarui';
        }
        $teks = $t ? implode(', ', $t) . '.' : 'Tidak ada perubahan.';
        if (!empty($r['bsu'])) {
            $teks .= ' ' . $r['bsu'] . ' BSU diberi notifikasi.';
        }
        return $teks;
    }

    /** JS saran otomatis di form tambah/ubah: kategori & jenis yang sudah ada + acuan harga di BSU. */
    private function skripSaran()
    {
        $js = <<<'JS'
(function(){
  var nama=document.getElementById('nama'), kat=document.getElementById('kategori'), harga=document.getElementById('harga'), bsiSel=document.getElementById('bsi_id');
  if(!nama||!kat) return;
  var dn=document.createElement('datalist'); dn.id='dl-nama';
  var dk=document.createElement('datalist'); dk.id='dl-kat';
  document.body.appendChild(dn); document.body.appendChild(dk);
  nama.setAttribute('list','dl-nama'); kat.setAttribute('list','dl-kat');
  var info=document.createElement('p'); info.className='help-block'; (harga?harga.parentNode:nama.parentNode).appendChild(info);
  var items=[];
  function cek(){
    var t=nama.value.trim().toLowerCase(); var i=items.filter(function(x){return x.nama.toLowerCase()===t;})[0]; info.textContent='';
    if(!i) return;
    if(!kat.value) kat.value=i.kategori||'';
    if(i.ref) info.textContent='Acuan di BSU: Rp '+i.ref.min.toLocaleString('id-ID')+' – Rp '+i.ref.maks.toLocaleString('id-ID')+' (rata-rata Rp '+i.ref.rata.toLocaleString('id-ID')+', '+i.ref.jml+' BSU).';
  }
  function muat(){
    var url=__URL_KATALOG__;
    if(bsiSel && bsiSel.value){ url += (url.indexOf('?')>-1?'&':'?') + 'bsi_id=' + encodeURIComponent(bsiSel.value); }
    fetch(url,{credentials:'same-origin',headers:{'Accept':'application/json'}}).then(function(r){return r.json();}).then(function(d){
      items=d.item||[];
      dn.innerHTML=''; items.forEach(function(i){var o=document.createElement('option'); o.value=i.nama; dn.appendChild(o);});
      dk.innerHTML=''; (d.kategori||[]).forEach(function(k){var o=document.createElement('option'); o.value=k; dk.appendChild(o);});
      cek();
    });
  }
  nama.addEventListener('input',cek); nama.addEventListener('change',cek);
  if(bsiSel){ bsiSel.addEventListener('change',muat); if(window.jQuery){ window.jQuery(bsiSel).on('select2:select change',muat); } }
  muat();
})();
JS;
        return str_replace('__URL_KATALOG__', json_encode(CRUDBooster::mainpath('katalog')), $js);
    }
}
