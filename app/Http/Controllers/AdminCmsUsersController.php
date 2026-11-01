<?php namespace App\Http\Controllers;

use Session;
use Request;
use DB;
use CRUDBooster;
use crocodicstudio\crudbooster\controllers\CBController;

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
		$this->col[] = array("label"=>"Kecamatan","name"=>"kecamatan_id","join"=>"kecamatans,nama_kecamatan");
		$this->col[] = array("label"=>"Photo","name"=>"photo","image"=>1);		
		$this->col[] = array("label"=>"No Whatsapp","name"=>"no_whatsapp");		
		$this->col[] = array("label"=>"Status","name"=>"status"); 
		# END COLUMNS DO NOT REMOVE THIS LINE

		# START FORM DO NOT REMOVE THIS LINE
		$this->form = array(); 		
		$this->form[] = array("label"=>"Name","name"=>"name",'required'=>true,'validation'=>'required|min:3');
		$this->form[] = array("label"=>"Email","name"=>"email",'required'=>true,'type'=>'email','validation'=>'required|email|unique:cms_users,email,'.CRUDBooster::getCurrentId());
		$this->form[] = array("label"=>"No Whatsapp","name"=>"no_whatsapp");		
		$this->form[] = array("label"=>"Photo","name"=>"photo","type"=>"upload","help"=>"Recommended resolution is 200x200px",'required'=>true,'validation'=>'required|image|max:1000','resize_width'=>90,'resize_height'=>90);
		$this->form[] = array("label"=>"Status","name"=>"status","type"=>"select","dataenum"=>"Active;Inactive",'required'=>true);							
		$this->form[] = [
			"label" => "Kecamatan",
			"name" => "kecamatan_id",
			"type" => "select",
			"datatable" => "kecamatans,nama_kecamatan",
			"required" => false,
			"help" => "Khusus pemetaan wilayah BSU"
		];
		$this->form[] = [
			"label" => "Privilege",
			"name" => "id_cms_privileges",
			"type" => "select",
			"datatable" => "cms_privileges,name",
			'required' => true,
			'datatable_where' => (CRUDBooster::myId() == 10) ? "id != 1 AND id != 2" : ""
		];						
		$this->form[] = array("label"=>"Password","name"=>"password","type"=>"password","help"=>"Please leave empty if not change");
		$this->form[] = array("label"=>"Password Confirmation","name"=>"password_confirmation","type"=>"password","help"=>"Please leave empty if not change");
		// Add status field with active/inactive options		
		# END FORM DO NOT REMOVE THIS LINE
		
		$this->load_css[] =  asset('we-cycle-app/bootstrap/css/admin.css');

		$this->script_js = "
			$(function() {
				function checkPrivilege() {
					var privText = $('select[name=id_cms_privileges] option:selected').text().trim();
					var privVal = $('select[name=id_cms_privileges]').val();
					
					// Ketika privilege adalah BSU (id 4 atau nama BSU)
					if (privText.toUpperCase().indexOf('BSU') !== -1 || privVal == '4') {
						$('#form-group-kecamatan_id').slideDown(200);
						$('#kecamatan_id').prop('required', true);
						if ($('#form-group-kecamatan_id label .text-danger').length === 0) {
							$('#form-group-kecamatan_id label').append(' <span class=\"text-danger\" title=\"Field ini wajib diisi\">*</span>');
						}
					} else {
						$('#form-group-kecamatan_id').slideUp(200);
						$('#kecamatan_id').prop('required', false).val('');
						$('#form-group-kecamatan_id label .text-danger').remove();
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
		$this->hide_form 	  = ['id_cms_privileges', 'kecamatan_id'];

		$data['page_title'] = cbLang("label_button_profile");
		$data['row']        = CRUDBooster::first('cms_users',CRUDBooster::myId());

        return $this->view('crudbooster::default.form',$data);
	}
	public function hook_before_edit(&$postdata,$id) { 
		unset($postdata['password_confirmation']);
		if (isset($postdata['id_cms_privileges'])) {
			$priv = DB::table('cms_privileges')->where('id', $postdata['id_cms_privileges'])->first();
			if (!$priv || stripos($priv->name, 'BSU') === false) {
				$postdata['kecamatan_id'] = null;
			}
		}
	}
	public function hook_before_add(&$postdata) {      
	    unset($postdata['password_confirmation']);
		if (isset($postdata['id_cms_privileges'])) {
			$priv = DB::table('cms_privileges')->where('id', $postdata['id_cms_privileges'])->first();
			if (!$priv || stripos($priv->name, 'BSU') === false) {
				$postdata['kecamatan_id'] = null;
			}
		}
	}
	public function hook_query_index(&$query) {
		$currentUserId = CRUDBooster::myId(); 
		
		$GLOBALS['index_number'] = 0;
		
		if ($currentUserId == 1) {

		}elseif($currentUserId == 10) {
			$query->where('cms_users.id', '!=', 1);
		}
	}
}
