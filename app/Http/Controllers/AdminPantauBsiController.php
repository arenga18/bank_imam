<?php namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\CekPeran;
use App\Services\PantauBsiService;
use CRUDBooster;

/**
 * Pantau BSI (khusus Super Admin):
 * Memantau seluruh akun BSI, jumlah BSU binaan, daftar harga acuan, kondisi tiap BSU
 * (kelurahan, BSI induk, sumber harga aktual), serta alat salin daftar harga antar-BSI.
 */
class AdminPantauBsiController extends \crocodicstudio\crudbooster\controllers\CBController
{
    use CekPeran;

    public function cbInit()
    {
        $this->title_field = "name";
        $this->global_privilege = false;
        $this->button_add = false;
        $this->button_edit = false;
        $this->button_delete = false;
        $this->button_detail = false;
        $this->button_show = false;
        $this->button_filter = false;
        $this->button_import = false;
        $this->button_export = false;
        $this->table = "cms_users";
        $this->col = [];
        $this->form = [];
        $this->load_css = [];
    }

    public function getIndex()
    {
        $this->wajibPeran([1]);
        $this->cbLoader();

        $d = app(PantauBsiService::class)->pantau();

        $q = trim((string) request('q'));
        $bsiF = (string) request('bsi', '');
        $kondF = (string) request('kondisi', '');

        $bsu = array_values(array_filter($d['bsu'], function ($u) use ($q, $bsiF, $kondF) {
            if ($q !== '') {
                $teks = implode(' ', [$u->name, $u->kelurahan, $u->bsi_nama]);
                if (mb_stripos($teks, $q) === false) {
                    return false;
                }
            }
            if ($bsiF === 'none' && $u->bsi_id !== null) {
                return false;
            }
            if ($bsiF !== '' && $bsiF !== 'none' && (int) $bsiF !== (int) $u->bsi_id) {
                return false;
            }
            return $kondF === '' || $u->kondisi === $kondF;
        }));

        return view('admin.pantau_bsi', [
            'page_title' => 'Pantau BSI',
            'bsi' => $d['bsi'],
            'bsu' => $bsu,
            'ringkas' => $d['ringkas'],
            'hargaTanpaBsi' => $d['hargaTanpaBsi'],
            'q' => $q,
            'bsiF' => $bsiF,
            'kondF' => $kondF,
            'totalBsu' => count($d['bsu']),
        ]);
    }

    /** Menyalin daftar harga acuan dari satu BSI ke BSI lain. */
    public function postSalin()
    {
        $this->wajibPeran([1]);
        $dari = (int) request('dari');
        $ke = (int) request('bsi_id');

        try {
            $r = app(PantauBsiService::class)->salinHarga($dari, $ke, (int) CRUDBooster::myId());
        } catch (\InvalidArgumentException $e) {
            CRUDBooster::redirect(CRUDBooster::mainpath(), $e->getMessage(), 'warning');
        }

        CRUDBooster::insertLog('Salin daftar harga BSI #' . $dari . ' ke BSI #' . $ke . ': ' . json_encode($r));
        CRUDBooster::redirect(
            CRUDBooster::mainpath(),
            $r['disalin'] . ' jenis harga berhasil disalin, ' . $r['dilewati'] . ' dilewati (nama sudah ada).',
            'success'
        );
    }
}

