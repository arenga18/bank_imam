<?php namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\CekPeran;
use CRUDBooster;
use DB;
use Illuminate\Support\Facades\Session;

/**
 * Manajemen akun BSU (Bank Sampah Unit).
 * - Super Admin & Admin: tambah, edit, nonaktifkan, dan atur BSI Induk (termasuk massal).
 * - BSI: lihat daftar & detail BSU binaannya sendiri (read-only).
 */
class AdminAkunBsuController extends \crocodicstudio\crudbooster\controllers\CBController
{
    use CekPeran;

    public function cbInit()
    {
        $isPusat = $this->adalahPusat();

        $this->title_field = "name";
        $this->limit = "20";
        $this->orderby = "name,asc";
        $this->global_privilege = false;
        $this->button_table_action = true;
        $this->button_bulk_action = false;
        $this->button_action_style = "button_icon";
        $this->button_add = $isPusat;
        $this->button_edit = $isPusat;
        $this->button_delete = false; // nonaktifkan lewat status, jangan hapus agar riwayat transaksi utuh
        $this->button_detail = true;
        $this->button_show = true;
        $this->button_filter = true;
        $this->button_import = false;
        $this->button_export = true;
        $this->table = "cms_users";

        $this->col = [];
        $this->col[] = ["label" => "No", "callback_php" => '($row->index_number = (++$GLOBALS["index_number"]))'];
        $this->col[] = ["label" => "Nama BSU", "name" => "name"];
        $this->col[] = ["label" => "Email (login)", "name" => "email"];
        $this->col[] = ["label" => "Kelurahan", "name" => "kelurahan_id", "join" => "kelurahans,nama_kelurahan"];
        if ($isPusat) {
            $this->col[] = [
                "label" => "BSI Induk",
                "name" => "(select bsi_u.name from cms_users bsi_u where bsi_u.id = cms_users.bsi_id) as bsi_induk",
                "callback_php" => '$row->bsi_induk ?: "<span class=\"text-muted\">Belum diatur</span>"',
            ];
        }
        $this->col[] = ["label" => "No. WhatsApp", "name" => "no_whatsapp"];
        $this->col[] = [
            "label" => "Total Transaksi (Rp)",
            "name" => "(select coalesce(sum(total_income),0) from transactions where transactions.admin_id = cms_users.id) as total_transaksi",
            "callback_php" => '"Rp " . number_format(($row->total_transaksi ?: 0), 0, ",", ".")',
        ];
        $this->col[] = [
            "label" => "Total Berat (kg)",
            "name" => "(select coalesce(sum(total_weight),0) from transactions where transactions.admin_id = cms_users.id) as total_berat",
            "callback_php" => 'number_format(($row->total_berat ?: 0), 2, ",", ".") . " kg"',
        ];
        $this->col[] = [
            "label" => "Aktivitas",
            "name" => "(select max(created_at) from transactions where transactions.admin_id = cms_users.id) as aktivitas_terakhir",
            "callback_php" => '\App\Http\Controllers\AdminCmsUsersController::formatAktivitas($row->aktivitas_terakhir)',
        ];
        $this->col[] = ["label" => "Status", "name" => "status"];

        $bsiPrivId = $this->idBsi();
        $this->form = [];
        $this->form[] = [
            'label' => 'Nama BSU',
            'name' => 'name',
            'type' => 'text',
            'validation' => 'required|string|min:3|max:150',
            'width' => 'col-sm-8',
            'help' => 'Contoh: BSU Melati RW 02',
        ];
        $this->form[] = [
            'label' => 'Email (untuk login)',
            'name' => 'email',
            'type' => 'email',
            'validation' => 'required|email|unique:cms_users,email',
            'width' => 'col-sm-8',
        ];
        $this->form[] = [
            'label' => 'No. WhatsApp',
            'name' => 'no_whatsapp',
            'type' => 'text',
            'validation' => 'nullable|string|max:30',
            'width' => 'col-sm-4',
        ];
        $this->form[] = [
            'label' => 'Kelurahan',
            'name' => 'kelurahan_id',
            'type' => 'select2',
            'datatable' => 'kelurahans,nama_kelurahan',
            'validation' => 'required|integer',
            'required' => true,
            'width' => 'col-sm-6',
        ];
        $this->form[] = [
            'label' => 'BSI Induk',
            'name' => 'bsi_id',
            'type' => 'select2',
            'datatable' => 'cms_users,name',
            'datatable_where' => $bsiPrivId > 0 ? 'id_cms_privileges = ' . $bsiPrivId : '1 = 0',
            'validation' => 'nullable|integer',
            'required' => false,
            'width' => 'col-sm-6',
            'help' => 'BSI induk yang menaungi BSU ini (menentukan harga acuan & pengumuman BSI).',
        ];
        $this->form[] = [
            'label' => 'Foto Profil',
            'name' => 'photo',
            'type' => 'upload',
            'validation' => 'nullable|image|max:2000',
            'resize_width' => 90,
            'resize_height' => 90,
            'width' => 'col-sm-6',
            'help' => 'Opsional. Resolusi disarankan 200x200px.',
        ];
        $this->form[] = [
            'label' => 'Password',
            'name' => 'password',
            'type' => 'password',
            'validation' => 'nullable|min:8|max:100',
            'width' => 'col-sm-8',
            'help' => 'Wajib saat membuat akun (min. 8 karakter). Saat edit, kosongkan jika tidak ingin mengganti password.',
        ];
        $this->form[] = [
            'label' => 'Status',
            'name' => 'status',
            'type' => 'select',
            'dataenum' => 'Active;Inactive',
            'validation' => 'required|in:Active,Inactive',
            'width' => 'col-sm-3',
            'help' => 'Akun nonaktif otomatis dikeluarkan dan tidak bisa masuk ke CMS.',
        ];

        $this->addaction = [];
        $this->index_button = [];
        if ($isPusat) {
            $this->index_button[] = [
                'label' => 'Atur BSI Induk Massal',
                'url' => CRUDBooster::mainpath('atur-bsi'),
                'icon' => 'fa fa-link',
                'color' => 'primary',
            ];
        }

        $this->button_selected = [];
        $this->alert = [];
        $this->table_row_color = [];
        $this->index_statistic = [];
        $this->script_js = null;
        $this->pre_index_html = null;
        $this->post_index_html = null;
        $this->load_js = [];
        $this->style_css = null;
        $this->load_css = [];
    }

    public function getIndex()
    {
        $this->wajibPeran([1, 2]);
        return parent::getIndex();
    }

    public function getAdd()
    {
        $this->wajibPeran([1, 2]);
        return parent::getAdd();
    }

    public function getEdit($id)
    {
        $this->wajibPeran([1, 2]);
        $this->pastikanBsu($id);
        return parent::getEdit($id);
    }

    public function getDetail($id)
    {
        $this->wajibPeran([1, 2]);
        $this->pastikanBsu($id);
        return parent::getDetail($id);
    }

    public function hook_query_index(&$query)
    {
        $GLOBALS['index_number'] = 0;
        $query->where('cms_users.id_cms_privileges', 4);
    }

    public function hook_before_add(&$postdata)
    {
        $this->wajibPeran([1, 2]);
        if (empty($postdata['password'])) {
            $res = redirect()->back()->with([
                'message' => 'Password wajib diisi untuk akun BSU baru (minimal 8 karakter).',
                'message_type' => 'warning',
            ])->withInput(request()->except('password'));
            Session::driver()->save();
            $res->send();
            exit;
        }
        $postdata['id_cms_privileges'] = 4; // dipaksa BSU
        $postdata['bsi_id'] = $this->validasiBsiInduk($postdata['bsi_id'] ?? null);
        $postdata['no_whatsapp'] = ($postdata['no_whatsapp'] ?? '') !== '' ? $postdata['no_whatsapp'] : '0';
    }

    public function hook_before_edit(&$postdata, $id)
    {
        $this->wajibPeran([1, 2]);
        $this->pastikanBsu($id);
        unset($postdata['id_cms_privileges']);

        $baruBsiId = $this->validasiBsiInduk($postdata['bsi_id'] ?? null);
        $postdata['bsi_id'] = $baruBsiId;

        $lamaBsiId = (int) DB::table('cms_users')->where('id', $id)->value('bsi_id');
        if ($lamaBsiId !== (int) $baruBsiId) {
            $this->putuskanHargaBsiLain((int) $id, (int) $baruBsiId);
        }
    }

    public function hook_after_add($id)
    {
        CRUDBooster::insertLog('Membuat akun BSU #' . $id);
    }

    public function hook_after_edit($id)
    {
        CRUDBooster::insertLog('Memperbarui akun BSU #' . $id);
    }

    /** Halaman pemetaan massal BSU -> BSI Induk (khusus Super Admin & Admin). */
    public function getAturBsi()
    {
        $this->wajibPeran([1, 2]);
        $this->cbLoader();

        $bsiList = $this->idBsi() > 0
            ? DB::table('cms_users')->where('id_cms_privileges', $this->idBsi())->orderBy('name')->get(['id', 'name', 'status'])
            : collect();

        $bsuList = DB::table('cms_users as u')
            ->leftJoin('kelurahans as k', 'k.id', '=', 'u.kelurahan_id')
            ->leftJoin('cms_users as bsi_u', 'bsi_u.id', '=', 'u.bsi_id')
            ->where('u.id_cms_privileges', 4)
            ->orderBy('u.name')
            ->get(['u.id', 'u.name', 'u.status', 'k.nama_kelurahan as kelurahan', 'u.bsi_id', 'bsi_u.name as nama_bsi']);

        return view('admin.akun_bsu_atur_bsi', [
            'page_title' => 'Atur BSI Induk Massal',
            'bsiList' => $bsiList,
            'bsuList' => $bsuList,
            'kelurahan' => $bsuList->pluck('kelurahan')->filter()->unique()->sort()->values(),
        ]);
    }

    public function postAturBsi()
    {
        $this->wajibPeran([1, 2]);

        $bsuIds = array_values(array_unique(array_filter(array_map('intval', (array) request('bsu_ids', [])))));
        if (empty($bsuIds)) {
            CRUDBooster::redirect(CRUDBooster::mainpath('atur-bsi'), 'Pilih minimal satu BSU terlebih dahulu.', 'warning');
        }

        $targetBsiRaw = request('bsi_id');
        $targetBsiId = null;
        $namaBsi = 'Tidak terhubung (dilepas)';

        if ($targetBsiRaw !== null && $targetBsiRaw !== '' && (int) $targetBsiRaw > 0) {
            $bsi = DB::table('cms_users')
                ->where('id', (int) $targetBsiRaw)
                ->where('id_cms_privileges', $this->idBsi())
                ->first(['id', 'name']);
            if (!$bsi) {
                CRUDBooster::redirect(CRUDBooster::mainpath('atur-bsi'), 'Akun BSI Induk yang dipilih tidak valid.', 'warning');
            }
            $targetBsiId = (int) $bsi->id;
            $namaBsi = $bsi->name;
        }

        $validBsuIds = DB::table('cms_users')
            ->whereIn('id', $bsuIds)
            ->where('id_cms_privileges', 4)
            ->pluck('id')
            ->all();

        if (empty($validBsuIds)) {
            CRUDBooster::redirect(CRUDBooster::mainpath('atur-bsi'), 'Tidak ada akun BSU yang valid.', 'warning');
        }

        DB::transaction(function () use ($validBsuIds, $targetBsiId) {
            DB::table('cms_users')
                ->whereIn('id', $validBsuIds)
                ->where('id_cms_privileges', 4)
                ->update(['bsi_id' => $targetBsiId, 'updated_at' => now()]);

            foreach ($validBsuIds as $uid) {
                $this->putuskanHargaBsiLain((int) $uid, (int) $targetBsiId);
            }
        });

        CRUDBooster::insertLog('Atur BSI Induk massal: ' . count($validBsuIds) . ' BSU -> ' . $namaBsi);
        CRUDBooster::redirect(
            CRUDBooster::mainpath('atur-bsi'),
            count($validBsuIds) . ' BSU berhasil dihubungkan ke: ' . $namaBsi . '.',
            'success'
        );
    }

    private function pastikanBsu($id)
    {
        $q = DB::table('cms_users')->where('id', (int) $id)->where('id_cms_privileges', 4);
        if ($this->adalahBsi()) {
            $q->where('bsi_id', (int) CRUDBooster::myId());
        }
        if (!$q->exists()) {
            CRUDBooster::redirect(CRUDBooster::mainpath(), 'Akun BSU tidak ditemukan.', 'warning');
        }
    }

    private function validasiBsiInduk($bsiId)
    {
        $bsiId = (int) $bsiId;
        if ($bsiId < 1 || $this->idBsi() < 1) {
            return null;
        }
        $valid = DB::table('cms_users')
            ->where('id', $bsiId)
            ->where('id_cms_privileges', $this->idBsi())
            ->exists();
        return $valid ? $bsiId : null;
    }

    /** Putuskan sambungan sampah BSU yang mengacu ke harga BSI lain saat BSU pindah/lepas BSI Induk. */
    private function putuskanHargaBsiLain($bsuId, $baruBsiId)
    {
        $q = DB::table('sampah')
            ->where('admin_id', $bsuId)
            ->whereNotNull('bsi_harga_id');

        if ($baruBsiId > 0) {
            $q->whereIn('bsi_harga_id', function ($sub) use ($baruBsiId) {
                $sub->select('id')->from('bsi_harga')->where('bsi_id', '!=', $baruBsiId);
            });
        }

        $q->update([
            'bsi_harga_id' => null,
            'margin_value' => 0,
            'margin_type' => 'nominal',
            'updated_at' => now(),
        ]);
    }
}

