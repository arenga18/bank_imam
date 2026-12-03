<?php namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\CekPeran;
use App\Http\Controllers\Concerns\UnduhLampiran;
use App\Services\PengumumanBsiService;
use CRUDBooster;
use DB;

/** BSI/Admin mengirim pengumuman (mis. harga sampah terbaru) ke satu atau beberapa BSU. */
class AdminBsiPengumumanController extends \crocodicstudio\crudbooster\controllers\CBController
{
    use CekPeran, UnduhLampiran;

    public function cbInit()
    {
        $this->title_field = "judul";
        $this->global_privilege = false;
        $this->button_add = false;
        $this->button_edit = false;
        $this->button_delete = false;
        $this->button_detail = false;
        $this->button_show = false;
        $this->button_filter = false;
        $this->button_import = false;
        $this->button_export = false;
        $this->table = "bsi_pengumuman";
        $this->col = [];
        $this->form = [];
        $this->load_css = [];
    }

    private function aman()
    {
        $this->wajibPeran([1, 2, 'bsi']);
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
            ->get(['id', 'name']);
    }

    public function getIndex()
    {
        $this->aman();
        $this->cbLoader();

        $q = DB::table('bsi_pengumuman as p')
            ->leftJoin('cms_users as u', 'u.id', '=', 'p.created_by')
            ->selectRaw('p.id, p.judul, p.created_at, u.name as pengirim,
                (SELECT COUNT(*) FROM bsi_pengumuman_tujuan t WHERE t.pengumuman_id = p.id) AS tujuan,
                (SELECT COUNT(*) FROM bsi_pengumuman_tujuan t WHERE t.pengumuman_id = p.id AND t.dibaca_at IS NOT NULL) AS dibaca,
                (SELECT COUNT(*) FROM bsi_pengumuman_file f WHERE f.pengumuman_id = p.id) AS lampiran')
            ->orderByDesc('p.id');

        if ($this->adalahBsi()) {
            $q->where('p.created_by', (int) CRUDBooster::myId());
        }

        return view('admin.bsi_pengumuman_index', [
            'page_title' => 'Pengumuman ke BSU',
            'rows' => $q->paginate(20),
        ]);
    }

    public function getKirim()
    {
        $this->aman();
        $this->cbLoader();

        $bsiList = $this->adalahPusat() ? $this->daftarAkunBsi() : collect();
        $bsiId = null;
        if ($this->adalahBsi()) {
            $bsiId = (int) CRUDBooster::myId();
        } else {
            $reqBsi = (int) request('bsi_id');
            if ($reqBsi > 0 && $bsiList->contains('id', $reqBsi)) {
                $bsiId = $reqBsi;
            }
        }

        $svc = app(PengumumanBsiService::class);
        $bsu = $svc->daftarBsu($bsiId);

        $batasUpload = $this->keByte(ini_get('upload_max_filesize'));
        $batasPost = $this->keByte(ini_get('post_max_size'));
        $batasKandidat = array_filter([$batasUpload, $batasPost], function ($v) {
            return $v > 0;
        });
        $batasUnggah = $batasKandidat ? min($batasKandidat) : 0;

        $jmlHarga = $bsiId
            ? DB::table('bsi_harga')->where('bsi_id', $bsiId)->where('is_active', 1)->count()
            : 0;

        return view('admin.bsi_pengumuman_kirim', [
            'page_title' => 'Kirim Pengumuman ke BSU',
            'bsu' => $bsu,
            'kelurahan' => $bsu->pluck('kelurahan')->filter()->unique()->sort()->values(),
            'jmlHarga' => $jmlHarga,
            'batasUnggah' => $batasUnggah,
            'adalahPusat' => $this->adalahPusat(),
            'bsiList' => $bsiList,
            'bsiId' => $bsiId,
        ]);
    }

    public function postKirim()
    {
        $this->aman();
        $bsiId = null;
        if ($this->adalahBsi()) {
            $bsiId = (int) CRUDBooster::myId();
        } else {
            $reqBsi = (int) request('bsi_id');
            if ($reqBsi > 0 && DB::table('cms_users')->where('id', $reqBsi)->where('id_cms_privileges', $this->idBsi())->exists()) {
                $bsiId = $reqBsi;
            }
        }

        try {
            $r = app(PengumumanBsiService::class)->kirim(
                (int) CRUDBooster::myId(),
                request('judul'),
                request('isi'),
                (array) request('bsu', []),
                (bool) request('sertakan_harga'),
                $this->berkas(),
                (bool) request('lampirkan_excel'),
                $bsiId
            );
        } catch (\InvalidArgumentException $e) {
            $kembali = CRUDBooster::mainpath('kirim' . ($bsiId && $this->adalahPusat() ? '?bsi_id=' . $bsiId : ''));
            return redirect($kembali)
                ->withInput()
                ->with(['message' => $e->getMessage(), 'message_type' => 'warning']);
        }
        CRUDBooster::insertLog('Mengirim pengumuman BSI #' . $r['id'] . ' ke ' . $r['jumlah'] . ' BSU');
        CRUDBooster::redirect(
            CRUDBooster::mainpath('rincian/' . $r['id']),
            'Pengumuman terkirim ke ' . $r['jumlah'] . ' BSU' . ($r['lampiran'] ? ' dengan ' . $r['lampiran'] . ' lampiran' : '') . '.',
            'success'
        );
    }

    public function getRincian($id)
    {
        $this->aman();
        $this->cbLoader();
        $p = DB::table('bsi_pengumuman')->where('id', (int) $id)->first();
        if (!$p || ($this->adalahBsi() && (int) $p->created_by !== (int) CRUDBooster::myId())) {
            CRUDBooster::redirect(CRUDBooster::mainpath(), 'Pengumuman tidak ditemukan.', 'warning');
        }
        $tujuan = DB::table('bsi_pengumuman_tujuan as t')
            ->join('cms_users as u', 'u.id', '=', 't.bsu_id')
            ->leftJoin('kelurahans as k', 'k.id', '=', 'u.kelurahan_id')
            ->where('t.pengumuman_id', $p->id)
            ->orderBy('u.name')
            ->get(['u.name', 'k.nama_kelurahan as kelurahan', 't.dibaca_at']);

        return view('admin.bsi_pengumuman_rincian', [
            'page_title' => 'Rincian Pengumuman',
            'p' => $p,
            'tujuan' => $tujuan,
            'harga' => $p->lampiran_harga ? json_decode($p->lampiran_harga, true) : [],
            'berkas' => DB::table('bsi_pengumuman_file')->where('pengumuman_id', $p->id)->orderBy('id')->get(),
        ]);
    }

    /** Unduh lampiran (BSI hanya pengumumannya sendiri; Admin/Super Admin bebas). */
    public function getUnduh($id)
    {
        $this->aman();
        $q = DB::table('bsi_pengumuman_file as f')
            ->join('bsi_pengumuman as p', 'p.id', '=', 'f.pengumuman_id')
            ->where('f.id', (int) $id);
        if ($this->adalahBsi()) {
            $q->where('p.created_by', (int) CRUDBooster::myId());
        }
        return $this->kirimLampiran($q->first(['f.*']));
    }

    private function berkas()
    {
        $f = request()->file('lampiran');
        return $f ? array_values(is_array($f) ? $f : [$f]) : [];
    }

    private function keByte($v)
    {
        $v = trim((string) $v);
        $n = (float) $v;
        if ($n <= 0) {
            return 0;
        }
        switch (strtolower(substr($v, -1))) {
            case 'g':
                $n *= 1024;
                // no break
            case 'm':
                $n *= 1024;
                // no break
            case 'k':
                $n *= 1024;
        }
        return (int) $n;
    }
}
