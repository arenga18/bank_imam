<?php namespace App\Http\Controllers;

	use Session;
	use Request;
	use DB;
	use CRUDBooster;
	use App\Services\HargaService;
	use App\Http\Controllers\Concerns\CekPeran;

	class AdminSampahController extends \crocodicstudio\crudbooster\controllers\CBController {

	    use CekPeran;

	    /** Harga per kg sebelum diedit (untuk riwayat harga). */
	    protected $hargaLamaEdit = null;

	    public function cbInit() {
	        $isPusat = $this->adalahPusat();

			# START CONFIGURATION DO NOT REMOVE THIS LINE
			$this->title_field = "name";
			$this->limit = "20";
			$this->orderby = "updated_at,desc";
			$this->global_privilege = false;
			$this->button_table_action = true;
			$this->button_bulk_action = true;
			$this->button_action_style = "button_icon";
			$this->button_add = true;
			$this->button_edit = true;
			$this->button_delete = true;
			$this->button_detail = true;
			$this->button_show = true;
			$this->button_filter = true;
			$this->button_import = false;
			$this->button_export = true;
			$this->table = "sampah";
			# END CONFIGURATION DO NOT REMOVE THIS LINE

			# START COLUMNS DO NOT REMOVE THIS LINE
			$this->col = [];
			$this->col[] = ["label" => "No", "callback_php" => '($row->index_number = (++$GLOBALS["index_number"]))'];
			if ($isPusat) {
				$this->col[] = ["label" => "BSU", "name" => "admin_id", "join" => "cms_users,name"];
			}
			$this->col[] = ["label"=>"Nama Sampah","name"=>"name"];
			$this->col[] = ["label"=>"Kategori Sampah","name"=>"category_id","join"=>"sampah_categories,name"];
			$this->col[] = ["label"=>"Deskripsi","name"=>"deskripsi"];
			$this->col[] = ["label"=>"Gambar","name"=>"image","image"=>true];
			$this->col[] = ["label"=>"Harga per Kg","name"=>"price_per_kg",'callback_php' => '"Rp. ".number_format($row->price_per_kg)'];
			$this->col[] = ["label"=>"Poin per Kg","name"=>"poin_per_kg",'callback_php' => 'number_format($row->poin_per_kg)'];
			// Kolom harga acuan BSI, BSI sumber, margin, dan sumber harga (diisi lewat tombol "Harga & Margin").
			$this->col[] = ["label"=>"Harga Acuan BSI","name"=>"bsi_harga_id",'callback_php' => '($row->bsi_harga_id && $row->harga_bsi !== null) ? "Rp ".number_format($row->harga_bsi, 0, ",", ".") : "-"'];
			$this->col[] = [
				"label" => "BSI Sumber",
				"name" => "(select bsi_u.name from bsi_harga b join cms_users bsi_u on bsi_u.id = b.bsi_id where b.id = sampah.bsi_harga_id) as nama_bsi_sumber",
				"callback_php" => '$row->bsi_harga_id ? ($row->nama_bsi_sumber ?: "-") : "-"',
			];
			$this->col[] = ["label"=>"Margin","name"=>"margin_value",'callback_php' => '$row->bsi_harga_id ? ($row->margin_type == "persen" ? rtrim(rtrim(number_format((float)$row->margin_value, 2, ".", ""), "0"), ".")."%" : "Rp ".number_format((float)$row->margin_value, 0, ",", ".")) : "-"'];
			$this->col[] = ["label"=>"Sumber Harga","name"=>"auto_sync",'callback_php' => '$row->bsi_harga_id ? ($row->auto_sync ? "Ikut harga BSI" : "Terhubung (manual)") : "Manual"'];
			# END COLUMNS DO NOT REMOVE THIS LINE

			# START FORM DO NOT REMOVE THIS LINE
			$this->form = [];
			$this->form[] = ['label'=>'Nama Sampah','name'=>'name','type'=>'text','validation'=>'required|string|min:3|max:70','width'=>'col-sm-10'];
			$this->form[] = [
				'label' => 'Kategori Sampah',
				'name' => 'category_id',
				'type' => 'select2',
				'validation' => 'required|min:1|max:255',
				'width' => 'col-sm-10',
				'datatable' => 'sampah_categories,name',
				'datatable_where' => $isPusat ? '' : 'admin_id = ' . (int) CRUDBooster::myId(),
			];
			$this->form[] = ['label'=>'Deskripsi','name'=>'deskripsi','type'=>'text','validation'=>'nullable|string|min:3|max:200','width'=>'col-sm-10'];
			$this->form[] = ['label'=>'Gambar','name'=>'image','type'=>'upload','validation'=>'nullable|image|max:20000','width'=>'col-sm-10','help'=>'Opsional. File types support : JPG, JPEG, PNG, GIF, BMP'];
			$this->form[] = ['label'=>'Harga Per Kg','name'=>'price_per_kg','type'=>'number','validation'=>'required|integer|min:0','width'=>'col-sm-10','help'=>'Jika sampah terhubung ke harga BSI dan ikut harga BSI, harga dihitung otomatis (harga BSI - margin). Atur lewat tombol Harga & Margin.'];
			$this->form[] = ['label'=>'Poin Per Kg','name'=>'poin_per_kg','type'=>'number','validation'=>'required|integer|min:0','width'=>'col-sm-10'];
			if ($isPusat) {
				$this->form[] = [
					'label' => 'Nama BSU',
					'name' => 'admin_id',
					'type' => 'select2',
					'datatable' => 'cms_users,name',
					'datatable_where' => 'id_cms_privileges = 4',
					'validation' => 'required|integer|min:1',
					'required' => true,
					'width' => 'col-sm-10',
				];
			} else {
				$this->form[] = ['label' => 'Nama BSU', 'name' => 'admin_id', 'type' => 'hidden', 'validation' => 'required|integer|min:0', 'width' => 'col-sm-10', 'value' => CRUDBooster::myId()];
			}
			# END FORM DO NOT REMOVE THIS LINE

	        $this->sub_module = array();
	        $this->addaction = array();
	        $this->button_selected = array();
	        $this->alert = array();

	        $this->index_button = array();
	        if ($this->adalahBsu() || $isPusat) {
	        	$this->index_button[] = ['label' => 'Harga & Margin', 'url' => CRUDBooster::mainpath('harga'), 'icon' => 'fa fa-tags', 'color' => 'success'];
	        	$this->index_button[] = ['label' => 'Riwayat Harga', 'url' => CRUDBooster::mainpath('harga-riwayat'), 'icon' => 'fa fa-history', 'color' => 'default'];
	        }

	        $this->table_row_color = array();
	        $this->index_statistic = array();
	        $this->script_js = NULL;
	        $this->pre_index_html = null;
	        $this->post_index_html = null;
	        $this->load_js = array();
	        $this->style_css = NULL;
	        $this->load_css[] = asset('ecobuana/bootstrap/css/admin.css');
	    }

	    public function getEdit($id) {
	        $this->wajibMilik('sampah', $id, 'admin_id');
	        return parent::getEdit($id);
	    }

	    public function getDetail($id) {
	        $this->wajibMilik('sampah', $id, 'admin_id');
	        return parent::getDetail($id);
	    }

	    public function actionButtonSelected($id_selected, $button_name) {
	        //Your code here
	    }

	    public function hook_query_index(&$query) {
	        $currentUserId = CRUDBooster::myId();

	        $GLOBALS['index_number'] = 0;
	        $query->addSelect(
	        	'sampah.margin_type',
	        	'sampah.margin_value',
	        	'sampah.auto_sync',
	        	'sampah.bsi_harga_id',
	        	DB::raw('(select b.harga from bsi_harga b where b.id = sampah.bsi_harga_id) as harga_bsi')
	        );

			if (!$this->adalahPusat()) {
				$query->where('sampah.admin_id', $currentUserId);
			}
	    }

	    public function hook_row_index($column_index, &$column_value) {
	        //Your code here
	    }

	    public function hook_before_add(&$postdata) {
	        if ($this->adalahBsu()) {
	        	$postdata['admin_id'] = (int) CRUDBooster::myId();
	        }
	    }

	    public function hook_after_add($id) {
	        // Catat harga awal supaya Riwayat Harga lengkap sejak sampah dibuat.
	        $s = DB::table('sampah')->where('id', $id)->first();
	        if ($s) {
	        	app(HargaService::class)->catatHargaManual($s->id, $s->admin_id, null, null, (int) $s->price_per_kg, CRUDBooster::myId(), 'Jenis sampah ditambahkan', 'awal');
	        }
	    }

	    public function hook_before_edit(&$postdata, $id) {
	        $this->wajibMilik('sampah', $id, 'admin_id');
	        if ($this->adalahBsu()) {
	        	$postdata['admin_id'] = (int) CRUDBooster::myId();
	        } elseif (empty($postdata['admin_id'])) {
	        	unset($postdata['admin_id']);
	        }

	        $s = DB::table('sampah')->where('id', $id)->first();
	        $this->hargaLamaEdit = $s ? (int) $s->price_per_kg : null;
	        // Terhubung ke BSI dan ikut harga BSI: harga selalu dihitung dari harga BSI - margin,
	        // sehingga isian manual tidak tertimpa diam-diam saat harga BSI berubah.
	        if ($s && $s->bsi_harga_id && (int) $s->auto_sync === 1) {
	        	$bsi = DB::table('bsi_harga')->where('id', $s->bsi_harga_id)->first();
	        	if ($bsi) {
	        		$hargaOtomatis = HargaService::hitungHarga($bsi->harga, $s->margin_type, $s->margin_value);
	        		if (isset($postdata['price_per_kg']) && (int) $postdata['price_per_kg'] !== $hargaOtomatis) {
	        			Session::flash('message', 'Data diperbarui. Harga tetap mengikuti Harga Acuan BSI − Margin (Rp ' . number_format($hargaOtomatis, 0, ',', '.') . '). Ubah melalui menu Harga & Margin.');
	        			Session::flash('message_type', 'info');
	        		}
	        		$postdata['price_per_kg'] = $hargaOtomatis;
	        	}
	        }
	    }

	    public function hook_after_edit($id) {
	        $s = DB::table('sampah')->where('id', $id)->first();
	        if (!$s || $this->hargaLamaEdit === null) {
	        	return;
	        }
	        $lama = $this->hargaLamaEdit;
	        $baru = (int) $s->price_per_kg;
	        if ($baru === $lama) {
	        	return;
	        }
	        // Terhubung tetapi tidak ikut BSI (manual): selaraskan margin supaya kolom Margin tetap sesuai harga.
	        if ($s->bsi_harga_id && (int) $s->auto_sync === 0) {
	        	$hargaBsi = (int) DB::table('bsi_harga')->where('id', $s->bsi_harga_id)->value('harga');
	        	DB::table('sampah')->where('id', $s->id)->update(['margin_type' => 'nominal', 'margin_value' => max(0, $hargaBsi - $baru)]);
	        }
	        app(HargaService::class)->catatHargaManual($s->id, $s->admin_id, $s->bsi_harga_id, $lama, $baru, CRUDBooster::myId(), 'Diubah di Master Sampah');
	    }

	    public function hook_before_delete($id) {
	        $this->wajibMilik('sampah', $id, 'admin_id');
	    }

	    public function hook_after_delete($id) {
	        //Your code here
	    }

	    // ---- Harga & Margin BSI (terintegrasi di Master Sampah; BSU langsung miliknya, Super Admin/Admin pilih BSU) ----

	    private function daftarAkunBsu() {
	        return DB::table('cms_users as u')
	            ->leftJoin('cms_users as bsi_u', 'bsi_u.id', '=', 'u.bsi_id')
	            ->where('u.id_cms_privileges', 4)
	            ->orderBy('u.name')
	            ->get(['u.id', 'u.name', 'u.status', 'u.bsi_id', 'bsi_u.name as nama_bsi']);
	    }

	    private function resolveBsuId($bsuList = null, $wajibPost = false) {
	        $this->wajibPeran([1, 2, 4]);
	        if ($this->adalahBsu()) {
	        	return (int) CRUDBooster::myId();
	        }

	        $reqId = (int) request('bsu_id');
	        if ($reqId > 0) {
	        	$valid = DB::table('cms_users')->where('id', $reqId)->where('id_cms_privileges', 4)->exists();
	        	if ($valid) {
	        		return $reqId;
	        	}
	        }
	        if ($wajibPost) {
	        	CRUDBooster::redirect(CRUDBooster::mainpath('harga'), 'Pilih akun BSU yang valid terlebih dahulu.', 'warning');
	        }
	        $bsuList = $bsuList !== null ? $bsuList : $this->daftarAkunBsu();
	        if ($bsuList->count() > 0) {
	        	return (int) $bsuList->first()->id;
	        }
	        CRUDBooster::redirect(CRUDBooster::mainpath(), 'Belum ada akun BSU terdaftar.', 'warning');
	    }

	    private function hargaUrl($subpath, $bsuId) {
	        return CRUDBooster::mainpath($subpath) . ($this->adalahPusat() ? '?bsu_id=' . (int) $bsuId : '');
	    }

	    /** Halaman atur margin, aktifkan jenis BSI, hubungkan/putuskan sampah (khusus dari BSI induk BSU terkait). */
	    public function getHarga() {
	        $bsuList = $this->adalahPusat() ? $this->daftarAkunBsu() : collect();
	        $adminId = $this->resolveBsuId($bsuList, false);
	        $this->cbLoader();

	        $bsuAktif = $this->adalahPusat()
	            ? $bsuList->firstWhere('id', $adminId)
	            : DB::table('cms_users')->where('id', $adminId)->first(['id', 'name', 'bsi_id']);

	        $bsiId = $bsuAktif ? (int) $bsuAktif->bsi_id : 0;
	        $bsiInduk = $bsiId > 0 ? DB::table('cms_users')->where('id', $bsiId)->first(['id', 'name', 'status']) : null;

	        $master = $bsiInduk
	            ? DB::table('bsi_harga')->where('bsi_id', $bsiInduk->id)->where('is_active', 1)->orderBy('kategori')->orderBy('nama')->get()
	            : collect();
	        $milik = DB::table('sampah')->where('admin_id', $adminId)->whereNotNull('bsi_harga_id')->get()->keyBy('bsi_harga_id');

	        $baris = [];
	        foreach ($master as $m) {
	            $sm = $milik->get($m->id);
	            $baris[] = (object) [
	                'master' => $m,
	                'sampah' => $sm,
	                'harga_nasabah' => $sm ? (int) $sm->price_per_kg : null,
	            ];
	        }
	        $belumTerhubung = DB::table('sampah')->where('admin_id', $adminId)->whereNull('bsi_harga_id')
	            ->orderBy('name')->get(['id', 'name', 'price_per_kg']);

	        $perubahanBaru = $bsiInduk
	            ? DB::table('bsi_harga_riwayat as r')->join('bsi_harga as b', 'b.id', '=', 'r.bsi_harga_id')
	                ->where('b.bsi_id', $bsiInduk->id)
	                ->whereNotNull('r.harga_lama')->where('r.tanggal', '>=', now()->subDays(14)->toDateString())
	                ->orderByDesc('r.id')->limit(8)->get(['b.nama', 'r.harga_lama', 'r.harga_baru', 'r.tanggal'])
	            : collect();

	        $sambunganLain = DB::table('sampah as s')
	            ->join('bsi_harga as b', 'b.id', '=', 's.bsi_harga_id')
	            ->where('s.admin_id', $adminId)
	            ->where(function ($w) use ($bsiInduk) {
	                if (!$bsiInduk) {
	                    $w->whereNotNull('b.id');
	                } else {
	                    $w->whereNull('b.bsi_id')->orWhere('b.bsi_id', '!=', $bsiInduk->id);
	                }
	            })
	            ->count();

	        return view('admin.harga_bsu', [
	            'page_title' => 'Harga & Margin Sampah',
	            'adalahPusat' => $this->adalahPusat(),
	            'bsuList' => $bsuList,
	            'bsuId' => $adminId,
	            'bsuAktif' => $bsuAktif,
	            'bsiInduk' => $bsiInduk,
	            'baris' => $baris,
	            'belumTerhubung' => $belumTerhubung,
	            'master' => $master,
	            'perubahanBaru' => $perubahanBaru,
	            'sambunganLain' => $sambunganLain,
	        ]);
	    }

	    public function postHargaSimpan() {
	        $adminId = $this->resolveBsuId(null, true);
	        $oleh = (int) CRUDBooster::myId();
	        $svc = app(HargaService::class);
	        $data = (array) request('margin', []);
	        $ok = 0;
	        $gagal = [];
	        foreach ($data as $sampahId => $f) {
	            try {
	                $svc->aturMargin((int) $sampahId, $adminId, $f['type'] ?? 'nominal', $f['value'] ?? 0, !empty($f['auto']), $oleh);
	                $ok++;
	            } catch (\Throwable $e) {
	                $gagal[] = '#' . (int) $sampahId . ': ' . $e->getMessage();
	            }
	        }
	        $pesan = "Margin $ok jenis sampah disimpan." . ($gagal ? ' Gagal: ' . implode('; ', $gagal) : '');
	        CRUDBooster::redirect($this->hargaUrl('harga', $adminId), $pesan, $gagal ? 'warning' : 'success');
	    }

	    public function postHargaAktifkan() {
	        $adminId = $this->resolveBsuId(null, true);
	        $oleh = (int) CRUDBooster::myId();
	        try {
	            app(HargaService::class)->aktifkan($adminId, (int) request('bsi_harga_id'), request('type', 'nominal'), request('value', 0), $oleh);
	        } catch (\Throwable $e) {
	            CRUDBooster::redirect($this->hargaUrl('harga', $adminId), $e->getMessage(), 'warning');
	        }
	        CRUDBooster::redirect($this->hargaUrl('harga', $adminId), 'Jenis sampah diaktifkan.', 'success');
	    }

	    public function postHargaHubungkan() {
	        $adminId = $this->resolveBsuId(null, true);
	        $oleh = (int) CRUDBooster::myId();
	        try {
	            $m = app(HargaService::class)->hubungkan($adminId, (int) request('sampah_id'), (int) request('bsi_harga_id'), $oleh);
	        } catch (\Throwable $e) {
	            CRUDBooster::redirect($this->hargaUrl('harga', $adminId), $e->getMessage(), 'warning');
	        }
	        CRUDBooster::redirect($this->hargaUrl('harga', $adminId), 'Terhubung. Harga beli nasabah tetap; margin awal ' . $this->rupiah($m) . '/kg.', 'success');
	    }

	    public function postHargaPutuskan() {
	        $adminId = $this->resolveBsuId(null, true);
	        $oleh = (int) CRUDBooster::myId();
	        app(HargaService::class)->putuskan($adminId, (int) request('sampah_id'), $oleh);
	        CRUDBooster::redirect($this->hargaUrl('harga', $adminId), 'Sambungan ke harga BSI diputus. Harga kini diatur manual.', 'success');
	    }

	    public function getHargaRiwayat() {
	        $bsuList = $this->adalahPusat() ? $this->daftarAkunBsu() : collect();
	        $adminId = $this->resolveBsuId($bsuList, false);
	        $this->cbLoader();

	        $bsuAktif = $this->adalahPusat()
	            ? $bsuList->firstWhere('id', $adminId)
	            : (object) ['id' => $adminId, 'name' => CRUDBooster::myName()];

	        $dari = request('dari');
	        $sampai = request('sampai');
	        $q = app(HargaService::class)->riwayatBsu($adminId, 1000);
	        if ($dari) {
	            $q = $q->filter(function ($r) use ($dari) {
	                return $r->tanggal >= $dari;
	            });
	        }
	        if ($sampai) {
	            $q = $q->filter(function ($r) use ($sampai) {
	                return $r->tanggal <= $sampai;
	            });
	        }
	        return view('admin.harga_bsu_riwayat', [
	            'page_title' => 'Riwayat Perubahan Harga',
	            'adalahPusat' => $this->adalahPusat(),
	            'bsuList' => $bsuList,
	            'bsuId' => $adminId,
	            'bsuAktif' => $bsuAktif,
	            'rows' => $q->values(),
	            'dari' => $dari,
	            'sampai' => $sampai,
	        ]);
	    }

	}
