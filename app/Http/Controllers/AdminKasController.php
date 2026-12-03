<?php

namespace App\Http\Controllers;

use App\Exports\LaporanKasExport;
use App\Http\Controllers\Concerns\CekPeran;
use App\Services\KasService;
use CRUDBooster;
use DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;

/** Buku Kas Umum BSU: catatan, saldo otomatis, laporan, ekspor PDF/Excel. */
class AdminKasController extends \crocodicstudio\crudbooster\controllers\CBController
{
    use CekPeran;

    public function cbInit()
    {
        $isPusat = $this->adalahPusat();
        $isBsu = $this->adalahBsu();
        $uid = (int) CRUDBooster::myId();

        # START CONFIGURATION DO NOT REMOVE THIS LINE
        $this->title_field = "uraian";
        $this->limit = "25";
        $this->orderby = "tanggal,desc";
        $this->global_privilege = false;
        $this->button_table_action = true;
        $this->button_bulk_action = false;
        $this->button_action_style = "button_icon";
        $this->button_add = $isBsu;
        $this->button_edit = $isBsu;
        $this->button_delete = $isBsu;
        $this->button_detail = true;
        $this->button_show = true;
        $this->button_filter = true;
        $this->button_import = false;
        $this->button_export = false; // ekspor memakai halaman Laporan Kas
        $this->table = "kas_umum";
        # END CONFIGURATION DO NOT REMOVE THIS LINE

        # START COLUMNS DO NOT REMOVE THIS LINE
        $this->col = [];
        $this->col[] = ["label" => "No", "callback_php" => '($row->index_number = (++$GLOBALS["index_number"]))'];
        if ($isPusat) {
            $this->col[] = ["label" => "Nama BSU", "name" => "admin_id", "join" => "cms_users,name"];
        }
        $this->col[] = ["label" => "Tanggal", "name" => "tanggal", 'callback_php' => 'date("d/m/Y", strtotime($row->tanggal))'];
        $this->col[] = ["label" => "Jenis", "name" => "tipe", 'callback_php' => '$row->tipe=="masuk" ? "<span class=\"label label-success\">Pemasukan</span>" : "<span class=\"label label-danger\">Pengeluaran</span>"'];
        $this->col[] = ["label" => "Kategori", "name" => "kategori_id", "join" => "kas_kategori,nama"];
        $this->col[] = ["label" => "Uraian", "name" => "uraian"];
        $this->col[] = ["label" => "Jumlah", "name" => "jumlah", 'callback_php' => '($row->tipe=="masuk" ? "+ " : "- ")."Rp ".number_format($row->jumlah,0,",",".")'];
        $this->col[] = ["label" => "Bukti", "name" => "bukti", "image" => true];
        # END COLUMNS DO NOT REMOVE THIS LINE

        # START FORM DO NOT REMOVE THIS LINE
        $this->form = [];
        $this->form[] = ['label' => 'Tanggal', 'name' => 'tanggal', 'type' => 'date', 'validation' => 'required|date|before_or_equal:today', 'width' => 'col-sm-4', 'value' => date('Y-m-d')];
        $this->form[] = ['label' => 'Jenis', 'name' => 'tipe', 'type' => 'radio', 'dataenum' => 'masuk|Pemasukan;keluar|Pengeluaran', 'validation' => 'required|in:masuk,keluar', 'width' => 'col-sm-8', 'value' => 'masuk'];
        $this->form[] = [
            'label' => 'Kategori',
            'name' => 'kategori_id',
            'type' => 'select2',
            'validation' => 'required|integer',
            'width' => 'col-sm-8',
            'datatable' => 'kas_kategori,nama',
            'datatable_where' => "is_active = 1 and (admin_id is null or admin_id = $uid)",
            'help' => 'Daftar kategori menyesuaikan jenis transaksi (Pemasukan/Pengeluaran). Kategori kustom dibuat di menu Kategori Kas.',
        ];
        $this->form[] = ['label' => 'Uraian', 'name' => 'uraian', 'type' => 'text', 'validation' => 'required|string|min:3|max:255', 'width' => 'col-sm-8'];
        $this->form[] = ['label' => 'Jumlah (Rp)', 'name' => 'jumlah', 'type' => 'number', 'validation' => 'required|integer|min:1|max:100000000000', 'width' => 'col-sm-4'];
        $this->form[] = ['label' => 'Foto Nota / Struk', 'name' => 'bukti', 'type' => 'upload', 'validation' => 'nullable|image|max:5000', 'width' => 'col-sm-8', 'help' => 'Opsional. Foto langsung dari HP diperbolehkan (JPG/PNG maks 5 MB).'];
        # END FORM DO NOT REMOVE THIS LINE

        $this->index_button = [];
        $this->index_button[] = ['label' => 'Laporan & Ekspor', 'url' => CRUDBooster::mainpath('laporan'), 'icon' => 'fa fa-file-text-o', 'color' => 'info'];

        $this->sub_module = [];
        $this->addaction = [];
        $this->button_selected = [];
        $this->alert = [];
        $this->table_row_color = [];
        $this->index_statistic = [];
        $this->post_index_html = null;
        $this->pre_index_html = null;
        $this->load_js = [];
        $this->style_css = null;
        $this->load_css = [];

        // Sinkronisasi dropdown Kategori sesuai radio Jenis (Pemasukan / Pengeluaran) di form tambah/edit.
        $petaKategori = [];
        if (Schema::hasTable('kas_kategori')) {
            $petaKategori = DB::table('kas_kategori')
                ->where('is_active', 1)
                ->where(function ($w) use ($uid) {
                    $w->whereNull('admin_id')->orWhere('admin_id', $uid);
                })
                ->pluck('tipe', 'id')
                ->toArray();
        }
        $jsonPeta = json_encode($petaKategori);
        $this->script_js = "
            $(function() {
                var petaTipe = {$jsonPeta};
                var \$select = $('#kategori_id');
                if (!\$select.length) return;
                var semuaOpsi = \$select.find('option').map(function() {
                    return { value: $(this).attr('value') || '', text: $(this).text() };
                }).get();

                function saringKategori() {
                    var tipe = $('input[name=\"tipe\"]:checked').val();
                    var terpilih = \$select.val() || '';
                    \$select.empty();
                    $.each(semuaOpsi, function(_, o) {
                        if (o.value === '' || !tipe || petaTipe[o.value] === tipe) {
                            \$select.append($('<option>', { value: o.value, text: o.text }));
                        }
                    });
                    if (terpilih && (!tipe || petaTipe[terpilih] === tipe)) {
                        \$select.val(terpilih);
                    } else {
                        \$select.val('');
                    }
                    \$select.trigger('change.select2');
                }

                $('input[name=\"tipe\"]').on('change', saringKategori);
                saringKategori();
            });
        ";
    }

    private function daftarAkunBsu()
    {
        return DB::table('cms_users as u')
            ->where('u.id_cms_privileges', 4)
            ->orderBy('u.name')
            ->get(['u.id', 'u.name', 'u.status']);
    }

    private function resolveKasBsuId($bsuList = null)
    {
        $this->wajibPeran([1, 2, 4]);
        if ($this->adalahBsu()) {
            return (int) CRUDBooster::myId();
        }

        $reqId = (int) request('bsu_id');
        if ($reqId > 0 && DB::table('cms_users')->where('id', $reqId)->where('id_cms_privileges', 4)->exists()) {
            return $reqId;
        }

        $bsuList = $bsuList !== null ? $bsuList : $this->daftarAkunBsu();
        if ($bsuList->count() > 0) {
            return (int) $bsuList->first()->id;
        }

        CRUDBooster::redirect(CRUDBooster::mainpath(), 'Belum ada akun BSU terdaftar.', 'warning');
    }

    public function getIndex()
    {
        $this->wajibPeran([1, 2, 4]);
        if ($this->adalahBsu()) {
            $svc = app(KasService::class);
            $id = (int) CRUDBooster::myId();
            $saldo = $svc->saldo($id);
            $bulan = $svc->laporan($id, 'bulanan', date('Y-m'));
            $this->pre_index_html = '<div class="row">'
                . '<div class="col-sm-4"><div class="info-box bg-green"><span class="info-box-icon"><i class="fa fa-money"></i></span><div class="info-box-content"><span class="info-box-text">Saldo kas sekarang</span><span class="info-box-number" style="font-size:20px">' . e($this->rupiah($saldo)) . '</span></div></div></div>'
                . '<div class="col-sm-4"><div class="info-box"><span class="info-box-icon bg-aqua"><i class="fa fa-arrow-down"></i></span><div class="info-box-content"><span class="info-box-text">Pemasukan bulan ini</span><span class="info-box-number">' . e($this->rupiah($bulan['masuk'])) . '</span></div></div></div>'
                . '<div class="col-sm-4"><div class="info-box"><span class="info-box-icon bg-red"><i class="fa fa-arrow-up"></i></span><div class="info-box-content"><span class="info-box-text">Pengeluaran bulan ini</span><span class="info-box-number">' . e($this->rupiah($bulan['keluar'])) . '</span></div></div></div>'
                . '</div>';
        }
        return parent::getIndex();
    }

    public function hook_query_index(&$query)
    {
        $GLOBALS['index_number'] = 0;
        if (!$this->adalahPusat()) {
            $query->where('kas_umum.admin_id', (int) CRUDBooster::myId());
        }
        $query->whereNull('kas_umum.deleted_at');
    }

    public function getAdd()
    {
        $this->wajibPeran([4]);
        return parent::getAdd();
    }

    public function postAddSave()
    {
        $this->wajibPeran([4]);
        return parent::postAddSave();
    }

    public function hook_before_add(&$postdata)
    {
        $this->wajibPeran([4]);
        $postdata['admin_id'] = (int) CRUDBooster::myId();
        $postdata['created_by'] = (int) CRUDBooster::myId();
        $this->cekKategori($postdata);
    }

    public function getEdit($id)
    {
        $this->wajibPeran([4]);
        $this->wajibMilikAktif($id);
        return parent::getEdit($id);
    }

    public function postEditSave($id)
    {
        $this->wajibPeran([4]);
        $this->wajibMilikAktif($id);
        return parent::postEditSave($id);
    }

    public function hook_before_edit(&$postdata, $id)
    {
        $this->wajibPeran([4]);
        $this->wajibMilikAktif($id);
        unset($postdata['admin_id'], $postdata['ref_type'], $postdata['ref_id']);
        $this->cekKategori($postdata);
    }

    public function getDetail($id)
    {
        $this->wajibPeran([1, 2, 4]);
        $this->wajibMilikAktif($id);
        return parent::getDetail($id);
    }

    public function getDelete($id)
    {
        $this->wajibPeran([4]);
        $this->wajibMilikAktif($id);
        return parent::getDelete($id);
    }

    private function wajibMilikAktif($id)
    {
        $this->wajibMilik('kas_umum', $id);
        $ada = DB::table('kas_umum')->where('id', $id)->whereNull('deleted_at')->exists();
        if (!$ada) {
            CRUDBooster::redirect(CRUDBooster::mainpath(), 'Data catatan kas tidak ditemukan.', 'warning');
        }
    }

    /** Kategori harus bawaan atau milik BSU ini dan sesuai jenis transaksi. */
    private function cekKategori($postdata)
    {
        $k = DB::table('kas_kategori')
            ->where('id', (int) ($postdata['kategori_id'] ?? 0))
            ->where('is_active', 1)
            ->first();

        $ok = $k
            && (is_null($k->admin_id) || (int) $k->admin_id === (int) CRUDBooster::myId())
            && $k->tipe === ($postdata['tipe'] ?? '');

        if (!$ok) {
            CRUDBooster::redirect(CRUDBooster::mainpath(), 'Kategori tidak sesuai dengan jenis transaksi.', 'warning');
        }
    }

    // ---------- Laporan & Ekspor ----------

    private function paramLaporan()
    {
        $periode = in_array(request('periode'), ['harian', 'bulanan', 'tahunan'], true) ? request('periode') : 'bulanan';
        $nilai = request('nilai');
        if ($periode === 'harian') {
            $nilai = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $nilai) ? $nilai : date('Y-m-d');
        } elseif ($periode === 'bulanan') {
            $nilai = preg_match('/^\d{4}-\d{2}$/', (string) $nilai) ? $nilai : date('Y-m');
        } else {
            $nilai = preg_match('/^\d{4}$/', (string) $nilai) ? $nilai : date('Y');
        }
        return [$periode, $nilai];
    }

    public function getLaporan()
    {
        $bsuList = $this->adalahPusat() ? $this->daftarAkunBsu() : collect();
        $id = $this->resolveKasBsuId($bsuList);
        $this->cbLoader();

        $bsuAktif = $this->adalahPusat()
            ? $bsuList->firstWhere('id', $id)
            : (object) ['id' => $id, 'name' => CRUDBooster::myName()];

        [$periode, $nilai] = $this->paramLaporan();
        $lap = app(KasService::class)->laporan($id, $periode, $nilai);

        return view('admin.kas_laporan', [
            'page_title' => 'Laporan Kas',
            'adalahPusat' => $this->adalahPusat(),
            'bsuList' => $bsuList,
            'bsuId' => $id,
            'bsuAktif' => $bsuAktif,
            'lap' => $lap,
            'periode' => $periode,
            'nilai' => $nilai,
        ]);
    }

    public function getExportExcel()
    {
        $id = $this->resolveKasBsuId();
        [$periode, $nilai] = $this->paramLaporan();
        $lap = app(KasService::class)->laporan($id, $periode, $nilai);
        $nama = DB::table('cms_users')->where('id', $id)->value('name') ?: 'BSU';

        return Excel::download(new LaporanKasExport($lap, $nama), 'laporan-kas-' . $periode . '-' . $nilai . '.xlsx');
    }

    public function getExportPdf()
    {
        $id = $this->resolveKasBsuId();
        [$periode, $nilai] = $this->paramLaporan();
        $lap = app(KasService::class)->laporan($id, $periode, $nilai);
        $nama = DB::table('cms_users')->where('id', $id)->value('name') ?: 'BSU';

        $pdf = app('dompdf.wrapper')
            ->loadView('admin.kas_laporan_pdf', ['lap' => $lap, 'nama' => $nama])
            ->setPaper('a4', 'portrait');

        return $pdf->download('laporan-kas-' . $periode . '-' . $nilai . '.pdf');
    }

    /** Catat penjualan ke BSI (transactions_bsi) sebagai pemasukan kas. */
    public function postImporBsi()
    {
        $this->wajibPeran([4]);
        $id = (int) CRUDBooster::myId();
        $n = app(KasService::class)->imporPenjualanBsi($id, $id, request('mulai'));

        CRUDBooster::redirect(
            CRUDBooster::mainpath('laporan'),
            $n > 0 ? "$n penjualan ke BSI dicatat sebagai pemasukan kas." : 'Tidak ada penjualan ke BSI baru untuk dicatat.',
            $n > 0 ? 'success' : 'info'
        );
    }
}

