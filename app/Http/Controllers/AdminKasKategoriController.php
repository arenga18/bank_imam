<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\CekPeran;
use CRUDBooster;
use DB;

/** Kategori kas: bawaan (admin_id NULL, hanya lihat) + kategori kustom milik BSU. */
class AdminKasKategoriController extends \crocodicstudio\crudbooster\controllers\CBController
{
    use CekPeran;

    public function cbInit()
    {
        $isPusat = $this->adalahPusat();
        $isBsu = $this->adalahBsu();

        # START CONFIGURATION DO NOT REMOVE THIS LINE
        $this->title_field = "nama";
        $this->limit = "20";
        $this->orderby = "tipe,asc";
        $this->global_privilege = false;
        $this->button_table_action = true;
        $this->button_bulk_action = false;
        $this->button_action_style = "button_icon";
        $this->button_add = $isBsu;
        $this->button_edit = $isBsu;
        $this->button_delete = $isBsu;
        $this->button_detail = false;
        $this->button_show = false;
        $this->button_filter = false;
        $this->button_import = false;
        $this->button_export = false;
        $this->table = "kas_kategori";
        # END CONFIGURATION DO NOT REMOVE THIS LINE

        # START COLUMNS DO NOT REMOVE THIS LINE
        $this->col = [];
        $this->col[] = ["label" => "No", "callback_php" => '($row->index_number = (++$GLOBALS["index_number"]))'];
        $this->col[] = ["label" => "Nama", "name" => "nama"];
        $this->col[] = ["label" => "Jenis", "name" => "tipe", 'callback_php' => '$row->tipe=="masuk" ? "<span class=\"label label-success\">Pemasukan</span>" : "<span class=\"label label-danger\">Pengeluaran</span>"'];
        if ($isPusat) {
            $this->col[] = [
                "label" => "Pemilik",
                "name" => "(select u.name from cms_users u where u.id = kas_kategori.admin_id) as nama_pemilik",
                "callback_php" => '$row->admin_id ? ($row->nama_pemilik ?: "BSU") : "<span class=\"label label-default\">Bawaan</span>"',
            ];
        } else {
            $this->col[] = [
                "label" => "Milik",
                "name" => "admin_id",
                "callback_php" => '$row->admin_id ? "<span class=\"label label-info\">Kategori Anda</span>" : "<span class=\"label label-default\">Bawaan</span>"',
            ];
        }
        # END COLUMNS DO NOT REMOVE THIS LINE

        # START FORM DO NOT REMOVE THIS LINE
        $this->form = [];
        $this->form[] = ['label' => 'Nama Kategori', 'name' => 'nama', 'type' => 'text', 'validation' => 'required|string|min:3|max:80', 'width' => 'col-sm-8'];
        $this->form[] = ['label' => 'Jenis', 'name' => 'tipe', 'type' => 'radio', 'dataenum' => 'masuk|Pemasukan;keluar|Pengeluaran', 'validation' => 'required|in:masuk,keluar', 'width' => 'col-sm-8', 'value' => 'masuk'];
        # END FORM DO NOT REMOVE THIS LINE

        $this->addaction = [];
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
        $this->wajibPeran([1, 2, 4]);
        return parent::getIndex();
    }

    public function hook_query_index(&$query)
    {
        $GLOBALS['index_number'] = 0;
        if ($this->adalahPusat()) {
            $query->addSelect('kas_kategori.admin_id');
            return;
        }
        $uid = (int) CRUDBooster::myId();
        $query->where(function ($w) use ($uid) {
            $w->whereNull('kas_kategori.admin_id')->orWhere('kas_kategori.admin_id', $uid);
        });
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
        $postdata['is_active'] = 1;
    }

    /** Kategori bawaan tidak boleh diubah/dihapus; kategori yang sudah dipakai tidak boleh dihapus. */
    private function bolehUbah($id, $hapus = false)
    {
        $this->wajibPeran([4]);
        $k = DB::table('kas_kategori')->where('id', $id)->first();
        if (!$k || (int) $k->admin_id !== (int) CRUDBooster::myId()) {
            CRUDBooster::redirect(CRUDBooster::mainpath(), 'Kategori bawaan atau milik BSU lain tidak bisa diubah atau dihapus.', 'warning');
        }
        if ($hapus && DB::table('kas_umum')->where('kategori_id', $id)->whereNull('deleted_at')->exists()) {
            CRUDBooster::redirect(CRUDBooster::mainpath(), 'Kategori ini sudah dipakai pada catatan kas, tidak bisa dihapus.', 'warning');
        }
    }

    public function getEdit($id)
    {
        $this->bolehUbah($id);
        return parent::getEdit($id);
    }

    public function postEditSave($id)
    {
        $this->bolehUbah($id);
        return parent::postEditSave($id);
    }

    public function hook_before_edit(&$postdata, $id)
    {
        $this->bolehUbah($id);
        unset($postdata['admin_id']);
    }

    public function getDelete($id)
    {
        $this->bolehUbah($id, true);
        return parent::getDelete($id);
    }
}

