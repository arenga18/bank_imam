<?php namespace App\Http\Controllers;

use Session;
use Request;
use DB;
use CRUDBooster;
use crocodicstudio\crudbooster\controllers\CBController;
use Carbon\Carbon;

class AdminCmsUsersController extends CBController {


	public function cbInit() {

		# START CONFIGURATION DO NOT REMOVE THIS LINE
		$this->table               = 'cms_users';
		$this->primary_key         = 'id';
		$this->title_field         = "name";
		$this->button_action_style = 'button_icon';	
		$this->button_import 	   = FALSE;	
		$this->button_export 	   = FALSE;	
		# END CONFIGURATION DO NOT REMOVE THIS LINE
	
		# START COLUMNS DO NOT REMOVE THIS LINE
		$this->col = array();
		$this->col[] = ["label" => "No", "callback_php" => '($row->index_number = (++$GLOBALS["index_number"]))'];
		$this->col[] = array("label"=>"Name","name"=>"name");
		$this->col[] = array("label"=>"Email","name"=>"email");
		$this->col[] = array("label"=>"Privilege","name"=>"id_cms_privileges","join"=>"cms_privileges,name");
		$this->col[] = array("label"=>"Kelurahan","name"=>"kelurahan_id","join"=>"kelurahans,nama_kelurahan");
		$this->col[] = array(
			"label" => "BSI Induk",
			"name" => "(select bsi_u.name from cms_users bsi_u where bsi_u.id = cms_users.bsi_id) as bsi_induk",
			"callback_php" => '$row->bsi_induk ?: "-"'
		);
		$this->col[] = array("label"=>"Photo","name"=>"photo","image"=>1);		
		$this->col[] = array("label"=>"No Whatsapp","name"=>"no_whatsapp");		
		$this->col[] = array(
			"label" => "Total Transaksi (Rp)",
			"name" => "(select coalesce(sum(total_income),0) from transactions where transactions.admin_id = cms_users.id) as total_transaksi",
			"callback_php" => '"Rp " . number_format(($row->total_transaksi ?: 0), 0, ",", ".")'
		);
		$this->col[] = array(
			"label" => "Total Berat (kg)",
			"name" => "(select coalesce(sum(total_weight),0) from transactions where transactions.admin_id = cms_users.id) as total_berat",
			"callback_php" => 'number_format(($row->total_berat ?: 0), 2, ",", ".") . " kg"'
		);
		$this->col[] = array(
			"label" => "Transaksi Terakhir",
			"name" => "(select max(created_at) from transactions where transactions.admin_id = cms_users.id) as transaksi_terakhir",
			"callback_php" => '$row->transaksi_terakhir ? date("d/m/Y H:i", strtotime($row->transaksi_terakhir)) : "-"'
		);
		$this->col[] = array(
			"label" => "Aktivitas",
			"name" => "(select max(created_at) from transactions where transactions.admin_id = cms_users.id) as aktivitas_terakhir",
			"callback_php" => '\App\Http\Controllers\AdminCmsUsersController::formatAktivitas($row->aktivitas_terakhir)'
		);
		$this->col[] = array("label"=>"Status","name"=>"status"); 
		# END COLUMNS DO NOT REMOVE THIS LINE

		# START FORM DO NOT REMOVE THIS LINE
		$this->form = array(); 		
		$this->form[] = array("label"=>"Name","name"=>"name",'required'=>true,'validation'=>'required|min:3');
		$this->form[] = array("label"=>"Email","name"=>"email",'required'=>true,'type'=>'email','validation'=>'required|email|unique:cms_users,email,'.CRUDBooster::getCurrentId());
		$this->form[] = array("label"=>"No Whatsapp","name"=>"no_whatsapp");		
		$this->form[] = array("label"=>"Photo","name"=>"photo","type"=>"upload","help"=>"Recommended resolution is 200x200px",'required'=>true,'validation'=>'required|image|max:1000','resize_width'=>90,'resize_height'=>90);
		$this->form[] = array("label"=>"Status","name"=>"status","type"=>"select","dataenum"=>"Active;Inactive",'required'=>true);							
		$bsiPrivId = (int) DB::table('cms_privileges')->where('name', 'BSI')->value('id');
		$this->form[] = [
			"label" => "Kelurahan",
			"name" => "kelurahan_id",
			"type" => "select",
			"datatable" => "kelurahans,nama_kelurahan",
			"required" => false,
			"help" => "Khusus pemetaan wilayah BSU"
		];
		$this->form[] = [
			"label" => "BSI Induk",
			"name" => "bsi_id",
			"type" => "select",
			"datatable" => "cms_users,name",
			"datatable_where" => $bsiPrivId > 0 ? "id_cms_privileges = " . $bsiPrivId : "1 = 0",
			"required" => false,
			"help" => "Khusus akun BSU: pilih BSI induk agar harga acuan & pengumuman mengikuti BSI tersebut"
		];
		$this->form[] = [
			"label" => "Privilege",
			"name" => "id_cms_privileges",
			"type" => "select",
			"datatable" => "cms_privileges,name",
			'required' => true,
			'datatable_where' => (CRUDBooster::myId() == 10) ? "id != 1 AND id != 2 AND name != 'BSI'" : ""
		];						
		$this->form[] = array("label"=>"Password","name"=>"password","type"=>"password","help"=>"Please leave empty if not change");
		$this->form[] = array("label"=>"Password Confirmation","name"=>"password_confirmation","type"=>"password","help"=>"Please leave empty if not change");
		// Add status field with active/inactive options		
		# END FORM DO NOT REMOVE THIS LINE
		
		$this->load_css[] =  asset('ecobuana/bootstrap/css/admin.css');

		$this->script_js = "
			$(function() {
				function checkPrivilege() {
					var privText = $('select[name=id_cms_privileges] option:selected').text().trim();
					var privVal = $('select[name=id_cms_privileges]').val();
					
					// Ketika privilege adalah BSU (id 4 atau nama BSU)
					if (privText.toUpperCase().indexOf('BSU') !== -1 || privVal == '4') {
						$('#form-group-kelurahan_id').slideDown(200);
						$('#kelurahan_id').prop('required', true);
						if ($('#form-group-kelurahan_id label .text-danger').length === 0) {
							$('#form-group-kelurahan_id label').append(' <span class=\"text-danger\" title=\"Field ini wajib diisi\">*</span>');
						}
						$('#form-group-bsi_id').slideDown(200);
					} else {
						$('#form-group-kelurahan_id').slideUp(200);
						$('#kelurahan_id').prop('required', false).val('');
						$('#form-group-kelurahan_id label .text-danger').remove();
						$('#form-group-bsi_id').slideUp(200);
						$('#bsi_id').val('');
					}
				}

				$('select[name=id_cms_privileges]').on('change', checkPrivilege);
				// In case select2 is used
				$('select[name=id_cms_privileges]').on('select2:select', checkPrivilege);

				// Jalankan pengecekan saat form dimuat
				checkPrivilege();
			});
		";

	}

	public function getProfile() {			

		$this->button_addmore = FALSE;
		$this->button_cancel  = FALSE;
		$this->button_show    = FALSE;			
		$this->button_add     = FALSE;
		$this->button_delete  = FALSE;	
		$this->hide_form 	  = ['id_cms_privileges', 'kelurahan_id', 'bsi_id'];

		$data['page_title'] = cbLang("label_button_profile");
		$data['row']        = CRUDBooster::first('cms_users',CRUDBooster::myId());

        return $this->view('crudbooster::default.form',$data);
	}
	public function hook_before_edit(&$postdata,$id) { 
		unset($postdata['password_confirmation']);
		$bsiPrivId = (int) DB::table('cms_privileges')->where('name', 'BSI')->value('id');
		if (!CRUDBooster::isSuperadmin()) {
			$targetPriv = (int) DB::table('cms_users')->where('id', $id)->value('id_cms_privileges');
			$newPriv = isset($postdata['id_cms_privileges']) ? (int) $postdata['id_cms_privileges'] : 0;
			if ($bsiPrivId > 0 && ($targetPriv === $bsiPrivId || $newPriv === $bsiPrivId)) {
				CRUDBooster::redirect(CRUDBooster::mainpath(), trans('crudbooster.denied_access'));
			}
		}
		if (isset($postdata['id_cms_privileges'])) {
			$priv = DB::table('cms_privileges')->where('id', $postdata['id_cms_privileges'])->first();
			if (!$priv || stripos($priv->name, 'BSU') === false) {
				$postdata['kelurahan_id'] = null;
				$postdata['bsi_id'] = null;
			} else {
				$postdata['bsi_id'] = $this->validasiBsiInduk($postdata['bsi_id'] ?? null, $bsiPrivId);
				// Jika BSU pindah BSI induk, putuskan sambungan sampah yang mengacu ke BSI lama
				$lamaBsiId = (int) DB::table('cms_users')->where('id', $id)->value('bsi_id');
				$baruBsiId = (int) ($postdata['bsi_id'] ?? 0);
				if ($lamaBsiId !== $baruBsiId) {
					DB::table('sampah')
						->where('admin_id', $id)
						->whereNotNull('bsi_harga_id')
						->whereIn('bsi_harga_id', function ($q) use ($baruBsiId) {
							$q->select('id')->from('bsi_harga')->where('bsi_id', '!=', $baruBsiId);
						})
						->update(['bsi_harga_id' => null, 'margin_value' => 0, 'margin_type' => 'nominal', 'updated_at' => now()]);
				}
			}
		}
	}
	public function hook_before_add(&$postdata) {      
	    unset($postdata['password_confirmation']);
		$bsiPrivId = (int) DB::table('cms_privileges')->where('name', 'BSI')->value('id');
		if (!CRUDBooster::isSuperadmin() && isset($postdata['id_cms_privileges'])) {
			if ($bsiPrivId > 0 && (int) $postdata['id_cms_privileges'] === $bsiPrivId) {
				CRUDBooster::redirect(CRUDBooster::mainpath(), trans('crudbooster.denied_access'));
			}
		}
		if (isset($postdata['id_cms_privileges'])) {
			$priv = DB::table('cms_privileges')->where('id', $postdata['id_cms_privileges'])->first();
			if (!$priv || stripos($priv->name, 'BSU') === false) {
				$postdata['kelurahan_id'] = null;
				$postdata['bsi_id'] = null;
			} else {
				$postdata['bsi_id'] = $this->validasiBsiInduk($postdata['bsi_id'] ?? null, $bsiPrivId);
			}
		}
	}

	private function validasiBsiInduk($bsiId, $bsiPrivId) {
		$bsiId = (int) $bsiId;
		if ($bsiId < 1 || $bsiPrivId < 1) {
			return null;
		}
		$valid = DB::table('cms_users')
			->where('id', $bsiId)
			->where('id_cms_privileges', $bsiPrivId)
			->exists();
		return $valid ? $bsiId : null;
	}
	public function hook_query_index(&$query) {
		$currentUserId = CRUDBooster::myId(); 
		
		$GLOBALS['index_number'] = 0;
		
		if ($currentUserId == 1) {

		}elseif($currentUserId == 10) {
			$query->where('cms_users.id', '!=', 1);
			$bsiPrivId = (int) DB::table('cms_privileges')->where('name', 'BSI')->value('id');
			if ($bsiPrivId > 0) {
				$query->where('cms_users.id_cms_privileges', '!=', $bsiPrivId);
			}
		}
	}

	public static function formatAktivitas($transaksiTerakhir)
	{
		if (empty($transaksiTerakhir)) {
			return '<span class="text-muted" style="font-style: italic;">Belum ada transaksi</span>';
		}

		$carbon = Carbon::parse($transaksiTerakhir);
		$diffDays = $carbon->diffInDays(Carbon::now());
		$diffHuman = $carbon->locale('id')->diffForHumans();

		// Jika lebih dari 60 hari tidak aktif: warna merah
		if ($diffDays > 60) {
			return '<span style="color: #dd4b39; font-weight: 600;" title="' . date('d/m/Y H:i', strtotime($transaksiTerakhir)) . '"><i class="fa fa-circle" style="font-size: 8px; margin-right: 4px;"></i>' . $diffHuman . '</span>';
		}
		// Jika lebih dari 30 hari (31 - 60 hari): warna kuning / oranye
		if ($diffDays > 30) {
			return '<span style="color: #f39c12; font-weight: 600;" title="' . date('d/m/Y H:i', strtotime($transaksiTerakhir)) . '"><i class="fa fa-circle" style="font-size: 8px; margin-right: 4px;"></i>' . $diffHuman . '</span>';
		}
		// Jika 30 hari atau kurang: warna hijau (aktif)
		return '<span style="color: #00a65a; font-weight: 600;" title="' . date('d/m/Y H:i', strtotime($transaksiTerakhir)) . '"><i class="fa fa-circle" style="font-size: 8px; margin-right: 4px;"></i>' . $diffHuman . '</span>';
	}
}
