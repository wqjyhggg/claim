<?php

defined ( 'BASEPATH' ) or exit ( 'No direct script access allowed' );

/**
 * Description of user
 *
 * @author Jack
 */
class Api extends CI_Controller {
	public $api;
  private $invoiceURL = "https://insurance-inovice-jf.cognitiveservices.azure.com/formrecognizer/documentModels/prebuilt-invoice:analyze?api-version=2023-07-31";
  private $prescriptionURL = "https://insurance-inovice-jf.cognitiveservices.azure.com/formrecognizer/documentModels/Generation3:analyze?api-version=2023-07-31";
  private $azureKey = "d6cf34d7455f414392c4aefe4c54ec19";
  private $azureHost = "insurance-inovice-jf.cognitiveservices.azure.com";
  public $lang = "en";
	
	public function index() {
		$data = array("status" => "OK", "message" => "API V0.01.01");
		header('Content-Type: application/json');
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
		header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
		echo json_encode($data);
	}
	
	public function login() {
		$this->load->model('api_model');

		$lang = $this->input->post_get('lang');
    if ($lang != 'fr') {
      $lang = 'en';
    }
		$lan = $this->input->post_get('lan');
    if ($lan == 'zh') {
      $lang = 'zh';
    }
    $this->lang = $lang;
		$data['api_id'] = $this->input->post('api_id');
		$data['policy'] = $this->input->post('policy');
		$data['birthday'] = $this->input->post('birthday');
		$data['ip'] = $this->input->server('REMOTE_ADDR');
    if ($lang == 'zh') {
      $rdata = array('status' => Api_model::STATUS_OK, 'message' => '成功', 'token' => '');
    } else if ($lang == 'fr') {
      $rdata = array('status' => Api_model::STATUS_OK, 'message' => 'Réussite', 'token' => '');
    } else {
      $rdata = array('status' => Api_model::STATUS_OK, 'message' => 'Success', 'token' => '');
    }
		if (empty($data['api_id'])) {
			$rdata['status'] = Api_model::STATUS_ERROR;
      if ($lang == 'zh') {
        $rdata['message'] = '无效的ID';
      } else if ($lang == 'fr') {
        $rdata['message'] = 'ID invalide';
      } else {
        $rdata['message'] = 'Invalid ID';
      }
		} else if (empty($data['birthday']) || !preg_match('/^[1-2][0-9]{3}-[01][0-9]-[0123][0-9]$/',$data['birthday'])) {
			$rdata['status'] = Api_model::STATUS_ERROR;
      if ($lang == 'zh') {
        $rdata['message'] = '未知的生日';
      } else if ($lang == 'fr') {
        $rdata['message'] = 'Date de naissance inconnue';
      } else {
        $rdata['message'] = 'Unknown Birth Day';
      }
		} else if (empty($data['policy'])) {
			$rdata['status'] = Api_model::STATUS_ERROR;
      if ($lang == 'zh') {
        $rdata['message'] = '无效的参数';
      } else if ($lang == 'fr') {
        $rdata['message'] = 'Paramètre non valide';
      } else {
        $rdata['message'] = 'Invalid Parameter';
      }
		}
		if ($rdata['status'] == Api_model::STATUS_OK) {
			$try_cnt = $this->api_model->checklogin($data);
			if ($try_cnt > 5) {
				$rdata['status'] = Api_model::STATUS_ERROR;
        if ($lang == 'zh') {
          $rdata['message'] = '太多登录';
        } else if ($lang == 'fr') {
          $rdata['message'] = 'Trop de connexions';
        } else {
          $rdata['message'] = 'Too many logins';
        }
			}
		}

		$policy = array();
		$firstname = $lastname = $birthday='';
		if ($rdata['status'] == Api_model::STATUS_OK) {
			$policies = $this->api_model->get_policy(array('policy' => $data['policy']));
			$allow_policies = array("JFS","JFE","BHS","JES","JFPL","JFSL","JFGD","TCS","JESP","JFC","JFP","JFVTC","JFR","JUS","NUS","OPL","TOP","TOPN");
			if (empty($policies)) {
				$rdata['status'] = Api_model::STATUS_ERROR;
        if ($lang == 'zh') {
          $rdata['message'] = '保单号码无效';
        } else if ($lang == 'fr') {
          $rdata['message'] = "Le numéro de police n'est pas valide";
        } else {
  				$rdata['message'] = 'Policy number is not valid';
        }
			} else if (!in_array($policies[0]['product_short'], $allow_policies)) {
				$rdata['status'] = Api_model::STATUS_ERROR;
        if ($lang == 'zh') {
          $rdata['message'] = '不支持的保单类型';
        } else if ($lang == 'fr') {
          $rdata['message'] = "Type de politique non pris en charge";
        } else {
				  $rdata['message'] = 'Unsupported Policy Type';
        }
			} else {
				$hasbirthday = 0;
				if ($policies[0]['birthday'] == $data['birthday']) {
					$hasbirthday = 1;
					$firstname = $policies[0]['firstname'];
					$lastname = $policies[0]['lastname'];
					$birthday = $policies[0]['birthday'];;
				} else if ($policies[0]['isfamilyplan']) {
					foreach ($policies[0]['family'] as $p) {
						if ($p['birthday'] == $data['birthday']) {
							$hasbirthday = 1;
							$firstname = $p['firstname'];
							$lastname = $p['lastname'];
							$birthday = $p['birthday'];;
							break;
						}
					}
				}
				if ($hasbirthday) {
					$rdata['policy'] = $policies[0];
					if (($rdata['policy']['product_short'] == 'TOP') && ($rdata['policy']['package'] == 'all_inclusive')) {
						$rdata['policy']['ad_and_d_insured'] = 50000;
						$rdata['policy']['medical_insured'] = 10000000;
						$rdata['policy']['flight_accident_insured'] = 100000;
					}
					$data['firstname'] = $firstname;
					$data['lastname'] = $lastname;
					$rdata['birthday'] = $birthday;
				} else {
					$rdata['status'] = Api_model::STATUS_ERROR;
          if ($lang == 'zh') {
            $rdata['message'] = '生日与我们的记录不符';
          } else if ($lang == 'fr') {
            $rdata['message'] = "L'anniversaire ne correspond pas à nos enregistrements";
            } else {
            $rdata['message'] = 'Birthday does not match our records';
          }
				}
			}
		}

		if ($rdata['status'] == Api_model::STATUS_OK) {
			$rdata['token'] = $this->api_model->get_token($data['api_id']);
			$data['token'] = $rdata['token'];
			$this->api_model->update($data);
		} else {
			$this->api_model->errupdate($data);
		}

		
		header('Content-Type: application/json');
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
		header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
		echo json_encode($rdata);
	}
	
	private function conn_verify() {
		$this->load->model('api_model');

		$data['api_id'] = $this->input->post('api_id');
		$data['token'] = $this->input->post('token');
		$data['ip'] = $this->input->server('REMOTE_ADDR');
    $lang = "en";
    if (isset($this->lang)) {
      $lang = $this->lang;
    }
    $rdata = array('status' => Api_model::STATUS_OK, 'message' => 'Success');
		if (empty($data['api_id'])) {
			$rdata['status'] = Api_model::STATUS_ERROR;
      if ($lang == 'fr') {
        $rdata['message'] = 'ID Invilad';
      } else {
        $rdata['message'] = 'Invilad ID';
      }
		} else if (empty($data['token'])) {
			$rdata['status'] = Api_model::STATUS_ERROR;
      if ($lang == 'fr') {
        $rdata['message'] = 'Paramètre non valide';
      } else {
  			$rdata['message'] = 'Invalid Parameter';
      }
		} else {
			$data['last_tm'] = date('c');
			$this->api = $this->api_model->check_last($data);
			if (empty($this->api)) {
				$rdata['status'] = Api_model::STATUS_ERROR;
        if ($lang == 'fr') {
          $rdata['message'] = 'ID inconnu';
        } else {
          $rdata['message'] = 'Unknown ID';
        }
			}
		}
		return $rdata;
	}
	
	/*
	public function policy() {
		$rdata = $this->conn_verify();
		if ($rdata['status'] == Api_model::STATUS_OK) {
			$policy = array();
			$policies = $this->api_model->get_policy(array('policy' => $this->api['policy']));
			if (empty($policies)) {
				$rdata['status'] = Api_model::STATUS_ERROR;
				$rdata['message'] = 'No Policy Information';
			} else {
				$rdata['policy'] = $policies[0];
			}
		}

		header('Content-Type: application/json');
		echo json_encode($rdata);
	}

	public function cases() {
		$rdata = $this->conn_verify();
		if ($rdata['status'] == Api_model::STATUS_OK) {
			$this->load->model('case_model');
			$cases = $this->case_model->search(array('policy_no' => $this->api['policy'], 'claim_no' => '', 'status' => 'A'));
			$rdata['cases'] = array();
			foreach ($cases as $cs) {
				$ncs = array();
				$ncs['id'] = $cs['id'];
				$ncs['case_no'] = $cs['case_no'];
				$ncs['insured_address'] = $cs['insured_address'];
				$ncs['insured_firstname'] = $cs['insured_firstname'];
				$ncs['insured_lastname'] = $cs['insured_lastname'];
				$ncs['dob'] = $cs['dob'];
				$ncs['created'] = $cs['created'];
				$ncs['reason'] = $cs['reason'];
				$ncs['policy_no'] = $cs['policy_no'];
				$ncs['product_short'] = $cs['product_short'];
				$rdata['cases'][] = $ncs;
			}
		}

		header('Content-Type: application/json');
		echo json_encode($rdata);
	}
	*/
	public function claims() {
		$this->load->model('api_model');
		$rdata = $this->conn_verify();
		if ($rdata['status'] == Api_model::STATUS_OK) {
			$this->load->model('claim_model');
			$this->load->model('expenses_model');
			$this->load->model('eclaim_model');
			$claims = $this->claim_model->search(array('policy_no' => $this->api['policy'], 'insured_first_name' => $this->api['firstname'], 'insured_last_name' => $this->api['lastname'], 'dob' => $this->api['birthday']));
			$rdata['claims'] = array();
			foreach ($claims as $cl) {
				$ncl = array();
				$ncl['id'] = $cl['id'];
				$ncl['claim_no'] = $cl['claim_no'];
				$ncl['eclaim_no'] = $cl['eclaim_no'];
				$ncl['status'] = $cl['status'];
				//$ncl['claim_date'] = $cl['apply_date'];
				$ncl['claim_date'] = substr($cl['created'], 0, 10);
				$ncl['insured_first_name'] = $cl['insured_first_name'];
				$ncl['insured_last_name'] = $cl['insured_last_name'];
				$ncl['dob'] = $cl['dob'];
				$ncl['policy_no'] = $cl['policy_no'];
				$ncl['product_short'] = $cl['product_short'];
				$ncl['physician_name'] = $cl['physician_name'];
				$ncl['clinic_name'] = $cl['clinic_name'];
				$ncl['physician_name_canada'] = $cl['physician_name_canada'];
				$ncl['clinic_name_canada'] = $cl['clinic_name_canada'];
				$ncl['payment_type'] = $cl['payment_type'];
				$ncl['reason'] = $cl['reason'];
				$amt = $this->claim_model->expenses_summary($cl['id']);
				$ncl['billed'] = isset($amt['billed']) ? (float)$amt['billed'] : 0;
				$ncl['client_paid'] = isset($amt['client_paid']) ? (float)$amt['client_paid'] : 0;
				$ncl['claimed'] = isset($amt['claimed']) ? (float)$amt['claimed'] : 0;
				$ncl['deductible'] = isset($amt['deductible']) ? (float)$amt['deductible'] : 0;
				$ncl['received'] = isset($amt['received']) ? (float)$amt['received'] : 0;
				$ncl['payable'] = isset($amt['payable']) ? (float)$amt['payable'] : 0;
				$ncl['exceptional'] = isset($amt['exceptional']) ? (float)$amt['exceptional'] : 0;
				$items = $this->expenses_model->search(array('claim_id' => $cl['id']));
				foreach ($items as $key => $val) {
					$items[$key]['diagnosis'] = $items[$key]['service_description'];
				}
				$ncl['items'] = $items;
				$rdata['claims'][] = $ncl;
			}

			$eclaims = $this->eclaim_model->search(array('policy_no' => $this->api['policy'], 'insured_first_name' => $this->api['firstname'], 'insured_last_name' => $this->api['lastname'], 'dob' => $this->api['birthday']));
			if ($eclaims) {
				$rdata['eclaims'] = array();
				foreach ($eclaims as $cl) {
					if ($cl['claim_no']) continue;
/*
					if ($cl['status'] == 1) {
						$cl['status'] = 'Waiting for process';
					} else if ($cl['status'] == 2) {
                                                $cl['status'] = 'Accepted';
                                        } else {
                                                $cl['status'] = 'Declined';
					}
*/
					$rdata['eclaims'][] = $cl;
				}
			}
		}

		header('Content-Type: application/json');
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
		header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
		echo json_encode($rdata);
	}

	public function imagepng() {
		$this->load->model('api_model');
		$rdata = $this->conn_verify();
		if ($rdata['status'] == Api_model::STATUS_OK) {
			$this->load->model('eclaim_file_model');
			
			$data = array();
			$fdata = $this->input->post('data');
			$path = 'eclaim_files/' . date('Y') . '/' . date("m") . date("d"). date("H");
			// create directory to copy/shift files
			@mkdir(UPLOADFULLPATH . $path, 0777, TRUE);

			$fn = date("YmdHis").rand(100,1000).".png";
			$fdataArr = explode(',', $fdata);
			if (is_array($fdataArr) && (sizeof($fdataArr) == 2) && file_put_contents(UPLOADFULLPATH.$path."/".$fn, base64_decode($fdataArr[1]))) {
				$data['name'] = $fn;
				$data['path'] = $path;
				$file_id = $this->eclaim_file_model->save($data);
				if ($file_id) {
					$rdata['file_id'] = $file_id;
					$rdata['path'] = "/assets/uploads/".$data['path']."/".$data['name'];
				} else {
					$rdata['status'] = Api_model::STATUS_ERROR;
					$rdata['message'] = 'Insert DB error';
				}
			} else {
				$rdata['status'] = Api_model::STATUS_ERROR;
				$rdata['error'] = $this->upload->display_errors();
				$rdata['message'] = 'Upload file error';
			}
		}

		header('Content-Type: application/json');
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
		header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
		echo json_encode($rdata);
	}

	public function analyze() {
		$this->load->model('api_model');
		$lang = $this->input->post_get('lan');
    if ($lang != 'zh') {
      $lang = 'en';
    }
		$rdata = $this->conn_verify();
    $opt = $this->input->post('opt');   // invoice prescription
    if (($opt != "invoice") && ($opt != "prescription")) {
      $rdata['status'] = Api_model::STATUS_ERROR;
      $rdata['message'] = 'Unknown Operation';
    }
		if ($rdata['status'] == Api_model::STATUS_OK) {
			$this->load->model('eclaim_file_model');
			
			$data = array();
			$path = 'eclaim_files/' . date('Y') . '/' . date("m") . date("d"). date("H");
			// create directory to copy/shift files
			@mkdir(UPLOADFULLPATH . $path, 0777, TRUE);

			// load upload class
			$config['upload_path'] = UPLOADFULLPATH . $path;
			$config['allowed_types'] = 'gif|jpg|png|jpeg|pdf|wav';
			$config['overwrite'] = FALSE;
			$config['max_size'] = 15000;	// 15M
			$this->load->library('upload', $config);
			if ($this->upload->do_upload('userfile')) {
				$file_data = $this->upload->data();
				$data['name'] = $file_data['file_name'];
				$data['path'] = $path;
				$file_id = $this->eclaim_file_model->save($data);
				if ($file_id) {
					$rdata['file_id'] = $file_id;
					$rdata['path'] = "/assets/uploads/".$data['path']."/".$data['name'];
				} else {
					$rdata['status'] = Api_model::STATUS_ERROR;
          if ($lang == 'zh') {
            $rdata['message'] = '插入数据库错误';
          } else {
  					$rdata['message'] = 'Insert DB error';
          }
				}
			} else {
				$rdata['status'] = Api_model::STATUS_ERROR;
				$rdata['error'] = $this->upload->display_errors();
        if ($lang == 'zh') {
          $rdata['message'] = '上传文件错误';
        } else {
          $rdata['message'] = 'Upload file error';
        }
			}
		}

    if ($rdata['status'] == Api_model::STATUS_OK) {
      $url = ($opt == "invoice")?$this->invoiceURL:$this->prescriptionURL;
      $ch = curl_init();
      $headers = [
        'Host: '.$this->azureHost,
        'Content-Type: application/json',
        'Ocp-Apim-Subscription-Key: '.$this->azureKey,
      ];
      curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
      curl_setopt($ch, CURLOPT_HEADER, true);
      curl_setopt($ch, CURLOPT_URL, $url);
      curl_setopt($ch, CURLOPT_POST, true);
      $postData = '{"urlSource": "'.base_url($rdata['path']).'"};';
      curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
      curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
      curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      $response = curl_exec($ch);
      $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
      $headersting = substr($response, 0, $headerSize);
      $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
      curl_close($ch);
  
      if ($responseCode === 202) {
        $headArr = explode("\n", $headersting);
        $getURL = "";
        foreach ($headArr as $head) {
          $parts = explode(':', $head, 2);
          if ($parts && (sizeof($parts) == 2)) {
            $key = trim($parts[0]);
            if (strtolower($key) == "operation-location") {
              $getURL = trim($parts[1]);
              break;
            }
          }
        }
        if ($getURL) {
          for ($i = 0; $i < 10; $i++) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_URL, $getURL);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $response = curl_exec($ch);
            $responseCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($responseCode === 200) {
              $rdata['data'] = $response;
              $rdata['message'] = 'OK';
              $json = json_decode($response, true);
              if (isset($json["status"]) && (($json["status"] == "notStarted") || ($json["status"] == "running"))) {
                sleep(2);
                continue;
              }
            } else {
              $rdata['status'] = Api_model::STATUS_ERROR;
              $rdata['message'] = 'Analyzed data error: '.$responseCode.'; '.$response;
              break;
            }
          }
        } else {
          $rdata['status'] = Api_model::STATUS_ERROR;
          $rdata['message'] = 'No analyzed result: '.$headersting;
        }
      } else {
        $rdata['status'] = Api_model::STATUS_ERROR;
        $rdata['message'] = 'The file can not be accepted';
      }
    }

		header('Content-Type: application/json');
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
		header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
		echo json_encode($rdata);
	}

	public function image() {
		$this->load->model('api_model');
		$lang = $this->input->post_get('lan');
    if ($lang != 'zh') {
      $lang = 'en';
    }
		$rdata = $this->conn_verify();
		if ($rdata['status'] == Api_model::STATUS_OK) {
			$this->load->model('eclaim_file_model');
			
			$data = array();
			$path = 'eclaim_files/' . date('Y') . '/' . date("m") . date("d"). date("H");
			// create directory to copy/shift files
			@mkdir(UPLOADFULLPATH . $path, 0777, TRUE);

			// load upload class
			$config['upload_path'] = UPLOADFULLPATH . $path;
			$config['allowed_types'] = 'gif|jpg|png|jpeg|pdf|wav';
			$config['overwrite'] = FALSE;
			$config['max_size'] = 15000;	// 15M
			$this->load->library('upload', $config);
			if ($this->upload->do_upload('userfile')) {
				$file_data = $this->upload->data();
				$data['name'] = $file_data['file_name'];
				$data['path'] = $path;
				$file_id = $this->eclaim_file_model->save($data);
				if ($file_id) {
					$rdata['file_id'] = $file_id;
					$rdata['path'] = "/assets/uploads/".$data['path']."/".$data['name'];
				} else {
					$rdata['status'] = Api_model::STATUS_ERROR;
          if ($lang == 'zh') {
            $rdata['message'] = '插入数据库错误';
          } else {
  					$rdata['message'] = 'Insert DB error';
          }
				}
			} else {
				$rdata['status'] = Api_model::STATUS_ERROR;
				$rdata['error'] = $this->upload->display_errors();
        if ($lang == 'zh') {
          $rdata['message'] = '上传文件错误';
        } else {
          $rdata['message'] = 'Upload file error';
        }
			}
		}

		header('Content-Type: application/json');
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
		header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
		echo json_encode($rdata);
	}

	public function submit() {
		header('Content-Type: application/json');
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
		header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");

		$this->load->model('api_model');
		$lang = $this->input->post_get('lang');
    if ($lang != 'fr') {
      $lang = 'en';
    }
		$lan = $this->input->post_get('lan');
    if ($lan == 'zh') {
      $lang = 'zh';
    }
    $this->lang = $lang;
		$rdata = $this->conn_verify();
		if ($rdata['status'] == Api_model::STATUS_OK) {
			$this->load->model('eclaim_model');
			
      // Disable JFPL eclaim
			$product_short = $this->input->post("product_short");
      // if ($product_short && ($product_short == "JFPL")) {
			// 	$rdata['error'] = "This product can't do eclaim";
			// 	$rdata['status'] = Api_model::STATUS_ERROR;
      //   echo json_encode($rdata);
      //   exit();
      // }
			$lrc = $this->eclaim_model->get_last_record();
			$ltm = strtotime($lrc['created']);
			$ntm = time();
			$tpolicy_no = $this->input->post('policy_no');
			if (($ntm < ($ltm + 180)) && ($lrc['policy_no'] == $tpolicy_no)) {
				$rdata['status'] = Api_model::STATUS_ERROR;
				$rdata['error'] = 'To fast to submit';
        if ($lang == 'zh') {
          $rdata['message'] = '提交太快';
        } else if ($lang == 'fr') {
          $rdata['message'] = 'Jeûner pour se soumettre';
        } else {
          $rdata['message'] = 'To fast to submit';
        }
			} else {
			$file_id = $this->eclaim_model->save($this->input->post());
			if ($file_id) {
				$rdata['application_id'] = $file_id;
			} else {
				$rdata['error'] = 'Something wrong with data';
				$rdata['status'] = Api_model::STATUS_ERROR;
        if ($lang == 'zh') {
          $rdata['message'] = '数据有问题';
        } else if ($lang == 'fr') {
          $rdata['message'] = 'Il y a un problème avec les données';
        } else {
  				$rdata['message'] = 'Something wrong with data';
        }
			}
			}
		}

		echo json_encode($rdata);
	}

	public function apply() {
		$this->load->model('api_model');
		$rdata = $this->conn_verify();
		if ($rdata['status'] == Api_model::STATUS_OK) {
			$this->load->model('claim_model');
			$this->load->model('mytask_model');
			$this->load->model('master_model');
			$this->load->model('expenses_model');
      // Disable JFPL eclaim
			$product_short = $this->input->post("product_short");
      // if ($product_short && ($product_short == "JFPL")) {
			// 	$rdata['error'] = "This product can't do eclaim";
			// 	$rdata['status'] = Api_model::STATUS_ERROR;
      //   echo json_encode($rdata);
      //   exit();
      // }
			
			$data = array();
			$error = array();
			
			$data['insured_first_name'] = $this->input->post('insured_first_name');
			if (empty($data['insured_first_name'])) {
				$error['insured_first_name'] = 'Required';
			}
			
			$data['insured_last_name'] = $this->input->post('insured_last_name');
			if (empty($data['insured_last_name'])) {
				$error['insured_last_name'] = 'Required';
			}
			
			$data['gender'] = $this->input->post('gender');
			$data['personal_id'] = $this->input->post('personal_id');

			$data['dob'] = $this->input->post('dob');
			if (empty($data['dob']) || !preg_match('/^[1-2][0-9]{3}-[01][0-9]-[0123][0-9]$/',$data['dob'])) {
				$error['dob'] = 'Invalid Date of Birth';
			}
			
			$data['policy_no'] = $this->api['policy'];
			$policies = $this->api_model->get_policy(array('policy' => $data['policy_no']));
			if (empty($policies)) {
				$error['policy_no'] = 'Invalid Policy';
			} else {
				$data['policy_info'] = $policies[0];
			}
						
			$data['product_short'] = $this->input->post('product_short');
      if (($data['product_short'] == 'TOP') || ($data['product_short'] == 'TOPN')) {
        $data['package'] = $this->input->post('package');
      }
			$data['agent_id'] = $this->input->post('agent_id');
			$data['totaldays'] = $this->input->post('totaldays');
			$data['case_no'] = '';
			$data['school_name'] = $this->input->post('school_name');
			$data['group_id'] = $this->input->post('group_id');
			$data['apply_date'] = $this->input->post('apply_date');
			$data['effective_date'] = $this->input->post('effective_date');
			$data['expiry_date'] = $this->input->post('expiry_date');
			$data['arrival_date'] = $this->input->post('arrival_date');
			$data['guardian_name'] = $this->input->post('guardian_name');
			$data['guardian_phone'] = $this->input->post('guardian_phone');
			$data['suite_number'] = $this->input->post('suite_number');
			$data['street_address'] = $this->input->post('street_address');
			$data['city'] = $this->input->post('city');
			$data['province'] = $this->input->post('province');
			$data['telephone'] = $this->input->post('telephone');
			$data['email'] = $this->input->post('email');
			$data['post_code'] = $this->input->post('post_code');
			if (empty($data['post_code'])) {
				$error['post_code'] = 'Required';
			}
			$data['arrival_date_canada'] = $this->input->post('arrival_date_canada');
			$data['cellular'] = $this->input->post('cellular');
			$data['contact_first_name'] = $this->input->post('contact_first_name');
			$data['contact_last_name'] = $this->input->post('contact_last_name');
			$data['contact_email'] = $this->input->post('contact_email');
			$data['contact_phone'] = $this->input->post('contact_phone');
			$data['physician_name'] = $this->input->post('physician_name');
			$data['clinic_name'] = $this->input->post('clinic_name');
			$data['physician_suite_number'] = $this->input->post('physician_suite_number');
			$data['physician_street_address'] = $this->input->post('physician_street_address');
			/*
			if (empty($data['physician_street_address'])) {
				$error['physician_street_address'] = 'Required';
			}
			*/
			$data['physician_city'] = $this->input->post('physician_city');
			$data['country'] = $this->input->post('country');
			$data['physician_post_code'] = $this->input->post('physician_post_code');
			$data['physician_telephone'] = $this->input->post('physician_telephone');
			$data['physician_alt_telephone'] = $this->input->post('physician_alt_telephone');
			$data['physician_name_canada'] = $this->input->post('physician_name_canada');
			$data['clinic_name_canada'] = $this->input->post('clinic_name_canada');
			$data['physician_suite_number_canada'] = $this->input->post('physician_suite_number_canada');
			$data['physician_street_address_canada'] = $this->input->post('physician_street_address_canada');
			$data['physician_city_canada'] = $this->input->post('physician_city_canada');
			$data['physician_post_code_canada'] = $this->input->post('physician_post_code_canada');
			$data['physician_telephone_canada'] = $this->input->post('physician_telephone_canada');
			$data['physician_alt_telephone_canada'] = $this->input->post('physician_alt_telephone_canada');
			$data['other_insurance_coverage'] = $this->input->post('other_insurance_coverage');
			$data['diagnosis'] = $this->input->post('diagnosis');
			$data['travel_insurance_coverage_guardians'] = $this->input->post('travel_insurance_coverage_guardians');
			$data['full_name'] = $this->input->post('full_name');
			$data['employee_name'] = $this->input->post('employee_name');
			$data['employee_suite_number'] = $this->input->post('employee_suite_number');
			$data['employee_street_address'] = $this->input->post('employee_street_address');
			$data['employee_post_code'] = $this->input->post('employee_post_code');
			$data['city_town'] = $this->input->post('city_town');
			$data['country2'] = $this->input->post('country2');
			$data['employee_telephone'] = $this->input->post('employee_telephone');
			$data['medical_description'] = $this->input->post('medical_description');
			$data['date_symptoms'] = $this->input->post('date_symptoms');
			$data['date_first_physician'] = $this->input->post('date_first_physician');
			$data['treatment_before'] = $this->input->post('treatment_before');
			$data['medication_date_1'] = $this->input->post('medication_date_1');
			$data['medication_1'] = $this->input->post('medication_1');
			$data['medication_date_2'] = $this->input->post('medication_date_2');
			$data['medication_2'] = $this->input->post('medication_2');
			$data['medication_date_3'] = $this->input->post('medication_date_3');
			$data['medication_3'] = $this->input->post('medication_3');
			$data['exinfo_type'] = $this->input->post('exinfo_type');
			if ($data['exinfo_type']) {
				$data['exinfo'] = json_encode($this->input->post('exinfo'));
			}

			$data['created'] = date('c');
			$data['created_by'] = 0;
			$data['status'] = Claim_model::STATUS_Applied;
			$data['assign_to'] = 29; // $this->mytask_model->get_auto_assign_examiner_id();
			
			if (empty($error)) {
				$id = $data['id'] = $this->master_model->get_id(Master_model::TYPE_CLAIM);
				$data['claim_no'] = $claim_no = $this->claim_model->generate_claim_no($id);
				
				// upload claim pdf files to server
				$files = @$_FILES['files_multi'];
				if (!empty($files)) {
					// create directory to copy/shift files
					@mkdir(UPLOADFULLPATH . 'claim_files/'.$id, 0777);
						
					$file_names = [];
					// load upload class
					$config['upload_path'] = UPLOADFULLPATH . '/claim_files/'.$id;
					$config['allowed_types'] = '*';
					$config['overwrite'] = FALSE;
					$this->load->library('upload', $config);
					
					// initialize upload config
					$this->upload->initialize($config);
					
					foreach ($files['name'] as $key => $value) {
						if($files['name'][$key]) {
							$_FILES['userfile']['name'] = $files['name'][$key];
			                $_FILES['userfile']['type'] = $files['type'][$key];
			                $_FILES['userfile']['tmp_name'] = $files['tmp_name'][$key];
			                $_FILES['userfile']['error'] = $files['error'][$key];
			                $_FILES['userfile']['size'] = $files['size'][$key];
							
							// upload file to server
							$this->upload->do_upload();
							$file_data = $this->upload->data();
							$file_names[] = $file_data['file_name'];
						}
					}

					$data['files'] = implode(",", $file_names);
				}

				// insert payee information
				$payees = $this->input->post('payees');
				$payee_str = '';
				if (!empty($payees)) {
					foreach ($payees['payee_name'] as $key => $name) {
						$payee_data = array(
							'payment_type'=>$this->input->post('payment_type'),
							'claim_id'=>$id,
							'bank'=> isset($payees['bank'][$key]) ? $payees['bank'][$key] : '',
							'payee_name'=> isset($payees['payee_name'][$key]) ? $payees['payee_name'][$key] : '',
							'account_cheque'=> isset($payees['account_cheque'][$key]) ? $payees['account_cheque'][$key] : '',
							'address'=> isset($payees['address'][$key]) ? $payees['address'][$key] : '',
							'city'=> isset($payees['city'][$key]) ? $payees['city'][$key] : '',
							'province'=> isset($payees['province'][$key]) ? $payees['province'][$key] : '',
							'country'=> isset($payees['country'][$key]) ? $payees['country'][$key] : '',
							'postcode'=> isset($payees['postcode'][$key]) ? $payees['postcode'][$key] : '',
							'type'=> isset($payees['type'][$key]) ? $payees['type'][$key] : '',
								'created'=>date('c')
							);
						$this->claim_model->payees_save($payee_data);
						if ($payee_data['payment_type'] == 'cheque') {
							$payee_str = "cheque : ".$payee_data['payee_name']." : ".$payee_data['address']." : ".$payee_data['city']." : ".$payee_data['province']." : ".$payee_data['country']." : ".$payee_data['postcode']." : ";
						} else if ($payee_data['payment_type'] == 'email') {
							$payee_str = "email : ".$payee_data['payee_name']." : ".$payee_data['bank'];
						} else {
							$payee_str = "direct deposit : ".$payee_data['payee_name']." : ".$payee_data['bank']." : ".$payee_data['account_cheque'];
						}
					}
				}
				
				// insert item provider information
				$eprovider = $this->input->post('eprovider');
				if (!empty($eprovider)) {
					foreach ($eprovider['eprovider'] as $key => $name) {
						$iprovider_data = array(
								'claim_id'=>$id,
								'name'=> isset($payees['name'][$key]) ? $payees['name'][$key] : '',
								'address'=> isset($payees['address'][$key]) ? $payees['address'][$key] : '',
								'city'=> isset($payees['city'][$key]) ? $payees['city'][$key] : '',
								'province'=> isset($payees['province'][$key]) ? $payees['province'][$key] : '',
								'country'=> isset($payees['country'][$key]) ? $payees['country'][$key] : '',
								'postcode'=> isset($payees['postcode'][$key]) ? $payees['postcode'][$key] : ''
						);
						$this->claim_model->eprovider_save($iprovider_data);
					}
				}
				
				// insert expenses_claimed data
				$expenses_claimed = $this->input->post('expenses_claimed');
				if (!empty($expenses_claimed)) {	
					$i = 0;
					foreach ($expenses_claimed['invoice'] as $key => $val) {
						$i++;
						$expenses__data = array(
								'claim_id'=>$id,
								'cellular' => '',
								'invoice'=>$val,
								'claim_no' => $claim_no,
								'claim_item_no' => $claim_no . '_' . $i,
								'case_no' => '',
								'provider_type'=> isset($expenses_claimed['provider_type'][$key]) ? (int)$expenses_claimed['provider_type'][$key] : 0,
								'expenses_provider_id'=> isset($expenses_claimed['expenses_provider_id'][$key]) ? (int)$expenses_claimed['expenses_provider_id'][$key] : 0,
								'provider_name'=> isset($expenses_claimed['provider_name'][$key]) ? $expenses_claimed['provider_name'][$key] : '',
								'referencing_physician'=> isset($expenses_claimed['referencing_physician'][$key]) ? $expenses_claimed['referencing_physician'][$key] : '',
								'coverage_code'=> isset($expenses_claimed['coverage_code'][$key]) ? $expenses_claimed['coverage_code'][$key] : '',
								'diagnosis'=> isset($expenses_claimed['diagnosis'][$key]) ? $expenses_claimed['diagnosis'][$key] : '',
								'service_description'=> isset($expenses_claimed['service_description'][$key]) ? $expenses_claimed['service_description'][$key] : '',
								'date_of_service'=> isset($expenses_claimed['date_of_service'][$key]) ? $expenses_claimed['date_of_service'][$key] : '',
								'amount_billed_org'=> isset($expenses_claimed['amount_billed_org'][$key]) ? $expenses_claimed['amount_billed_org'][$key] : '',
								'amount_client_paid_org'=> isset($expenses_claimed['amount_client_paid_org'][$key]) ? $expenses_claimed['amount_client_paid_org'][$key] : '',
								'amount_claimed_org'=> isset($expenses_claimed['amount_claimed_org'][$key]) ? $expenses_claimed['amount_claimed_org'][$key] : '',
								'other_reimbursed_amount'=> isset($expenses_claimed['other_reimbursed_amount'][$key]) ? $expenses_claimed['other_reimbursed_amount'][$key] : '',
								'currency'=> isset($expenses_claimed['currency'][$key]) ? $expenses_claimed['currency'][$key] : 'CAD',
								'comment'=> isset($expenses_claimed['comment'][$key]) ? $expenses_claimed['comment'][$key] : '',
								'pay_to'=>$payee_str,
								'status' => Expenses_model::EXPENSE_STATUS_Received,
								'created_by' => 0,
								'created' => date('Y-m-d H:i:s'));
								
						$expenses__data['amount_billed'] = $this->expenses_model->get_currency_exchange($expenses__data['amount_billed_org'], $expenses__data['currency'], $expenses_claimed['date_of_service'][$key]);
						$expenses__data['amount_claimed'] = $this->expenses_model->get_currency_exchange($expenses__data['amount_claimed_org'], $expenses__data['currency'], $expenses_claimed['date_of_service'][$key]);
						$this->expenses_model->save($expenses__data);
					}
				}

				if (is_array($data['policy_info'])) {
					$data['policy_info'] = json_encode($data['policy_info']);
				}
				$id = $this->claim_model->save($data);
				if ($id) {
					$assign_to = $data['assign_to'];
					if (empty($assign_to)) {
						$assign_to = 29; // $this->mytask_model->get_auto_assign_examiner_id();
					}
					
					$this->load->model('mytask_model');
					// settings for my task section for case manager
					$task_data = array(
							'user_id' => $assign_to,
							'item_id' => $id,
							'task_no' => $claim_no,
							'category' => Mytask_model::CATEGORY_CLAIMS,
							'type' => Mytask_model::TASK_TYPE_CLAIM,
							'due_date' => date("Y-m-d", time() + 86400),
							'due_time' => date("H:i:s", time() + 86400),
							'priority' => Mytask_model::PRIORITY_LOW,
							'status' => Mytask_model::STATUS_ASSIGNED,
							'created_by' => 0,
							'created' => date('Y-m-d H:i:s'),
							'user_type' => Mytask_model::USER_TYPE_EXAM
					);
					// insert values to database
					$this->mytask_model->save($task_data);
						
					$rdata['claim_no'] = $claim_no;
					$rdata['id'] = $id;
				} else {
					$rdata['status'] = Api_model::STATUS_ERROR;
					$rdata['message'] = 'Can not creae your claim, please try it later';
				}
			} else {
				$rdata['error'] = $error;
				$rdata['status'] = Api_model::STATUS_ERROR;
				$rdata['message'] = 'Something wrong with data';
			}
		}

		header('Content-Type: application/json');
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
		header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
		echo json_encode($rdata);
	}

	public function diagnosis_suggest() {
		$this->load->model('api_model');
		$rdata = $this->conn_verify();
		if ($rdata['status'] == Api_model::STATUS_OK) {
			$this->load->model('diagnosis_model');
			$rdata['suggestions'] = $this->diagnosis_model->search_description($this->input->post("query"));
		}

		header('Content-Type: application/json');
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
		header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
		echo json_encode($rdata);
	}

	public function claim_exist() {
		$this->load->model('api_model');
		$ips = array('127.0.0.1', '54.173.205.174', '52.205.81.107', '173.206.132.113');
		$keys = array('qqnzcPfp', 'H5FqpJdc');
		
		$key = $this->input->get_post('key');
		$rdata = array('status' => Api_model::STATUS_ERROR, 'message' => 'Unknown Error');
		if (! in_array($_SERVER['REMOTE_ADDR'], $ips) || ! in_array($key, $keys)) {
			die(json_encode($rdata));
		}
		
		$this->session->set_userdata('user_id',1);

		$this->load->model('claim_model');
		$this->load->model('case_model');
		
		$policy = strtolower($this->input->get_post('policy'));
		
		$rdata['claims'] = $this->claim_model->search(array('policy_no' => $policy));
		if (empty($rdata['claims'])) {
			// From ticket "setup reminder for refund if case created in OTC"
			$rdata['claims'] = $this->case_model->search(array('policy_no' => $policy));
		}
		$rdata['status'] = Api_model::STATUS_OK;
		$rdata['message'] = '';
		
		header('Content-Type: application/json');
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
		header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
		echo json_encode($rdata);
	}

	public function block_check() {
		$this->load->model('api_model');
    $ips = array('127.0.0.1', '54.173.205.174', '54.89.143.155', '52.205.81.107', '54.164.58.203');
		$keys = array('qqnzcPfp', 'H5FqpJdc');
		
		$key = $this->input->get_post('key');
		$rdata = array('status' => Api_model::STATUS_ERROR, 'message' => 'Unknown Error');
		if (! in_array($_SERVER['REMOTE_ADDR'], $ips) || ! in_array($key, $keys)) {
			die(json_encode($rdata));
		}
		
		$this->load->model('expenses_model');
		$this->load->model('case_model');
		$this->load->model('block_list_model');
		
		$firstname = strtolower($this->input->get_post('firstname'));
		$lastname = strtolower($this->input->get_post('lastname'));
		$birthday = $this->input->get_post('birth');
		
		$rt = $this->block_list_model->check_list_name($firstname, $lastname, $birthday);
		$rdata['isblocked'] = (empty($rt)||empty($rt["status"]))?0:$rt["status"];
		$rdata['status'] = Api_model::STATUS_OK;
		$rdata['message'] = '';
		
		header('Content-Type: application/json');
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
		header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
		echo json_encode($rdata);
	}

	public function claim_search() {
		$this->load->model('api_model');
		$ips = array('127.0.0.1', '54.89.143.155', '52.205.81.107', '54.164.58.203');
		$keys = array('qqnzcPfp', 'H5FqpJdc');
		
		$key = $this->input->get_post('key');
		$rdata = array('status' => Api_model::STATUS_ERROR, 'message' => 'Unknown Error');
		if (! in_array($_SERVER['REMOTE_ADDR'], $ips) || ! in_array($key, $keys)) {
			die(json_encode($rdata));
		}
		
		$this->load->model('expenses_model');
		$this->load->model('case_model');
		
		$insured_first_name = strtolower($this->input->get_post('firstname'));
		$insured_last_name = strtolower($this->input->get_post('lastname'));
		$dob = $this->input->get_post('birth');
		
		$rdata['claims'] = $this->expenses_model->expense_sum_report($insured_first_name, $insured_last_name, $dob);
		$rdata['cases'] = $this->case_model->case_sum_report($insured_first_name, $insured_last_name, $dob);
		$rdata['status'] = Api_model::STATUS_OK;
		$rdata['message'] = '';
		
		header('Content-Type: application/json');
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
		header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
		echo json_encode($rdata);
	}

	public function check_claims() {
		$this->load->model('api_model');
		$ips = array('127.0.0.1', '54.89.143.155', '52.205.81.107', '54.164.58.203');
		$keys = array('qqnzcPfp', 'H5FqpJdc');
		
		$key = $this->input->get_post('key');
		$rdata = array('status' => Api_model::STATUS_ERROR, 'message' => 'Unknown Error');
		if (! in_array($_SERVER['REMOTE_ADDR'], $ips) || ! in_array($key, $keys)) {
			die(json_encode($rdata));
		}
		$this->load->model('claim_model');
		$rdata = array('status' => Api_model::STATUS_ERROR, 'message' => 'Unknown Error');
		$policy_no = $this->input->get_post('policy_no');
		
		$claims = $this->claim_model->search(array('policy_no' => $policy_no), -1, 3, array(), TRUE);
		$rdata['query'] = $this->db->last_query();
		$rdata['claims'] = array();
		$rdata['policy_no'] = $policy_no;
		foreach ($claims as $cl) {
			$ncl = array();
			$ncl['id'] = $cl['id'];
			$ncl['claim_no'] = $cl['claim_no'];
			$ncl['status'] = $cl['status'];
			//$ncl['claim_date'] = $cl['apply_date'];
			$ncl['claim_date'] = substr($cl['created'], 0, 10);
			$ncl['insured_first_name'] = $cl['insured_first_name'];
			$ncl['insured_last_name'] = $cl['insured_last_name'];
			$ncl['dob'] = $cl['dob'];
			$ncl['policy_no'] = $cl['policy_no'];
			$ncl['product_short'] = $cl['product_short'];
			$ncl['physician_name'] = $cl['physician_name'];
			$ncl['clinic_name'] = $cl['clinic_name'];
			$ncl['physician_name_canada'] = $cl['physician_name_canada'];
			$ncl['clinic_name_canada'] = $cl['clinic_name_canada'];
			$ncl['payment_type'] = $cl['payment_type'];
			$ncl['reason'] = $cl['reason'];
			$amt = $this->claim_model->expenses_summary($cl['id']);
			$ncl['billed'] = isset($amt['billed']) ? (float)$amt['billed'] : 0;
			$ncl['client_paid'] = isset($amt['client_paid']) ? (float)$amt['client_paid'] : 0;
			$ncl['claimed'] = isset($amt['claimed']) ? (float)$amt['claimed'] : 0;
			$ncl['deductible'] = isset($amt['deductible']) ? (float)$amt['deductible'] : 0;
			$ncl['received'] = isset($amt['received']) ? (float)$amt['received'] : 0;
			$ncl['payable'] = isset($amt['payable']) ? (float)$amt['payable'] : 0;
			$ncl['exceptional'] = isset($amt['exceptional']) ? (float)$amt['exceptional'] : 0;
			$rdata['claims'][] = $ncl;
		}
		$rdata['status'] = Api_model::STATUS_OK;
		$rdata['message'] = '';

		header('Content-Type: application/json');
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
		header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
		echo json_encode($rdata);
	}

	public function check_fastclaim() {
		$this->load->model('api_model');
		$this->load->model('eclaim_model');
		$rdata = $this->conn_verify();
		if ($rdata['status'] == Api_model::STATUS_OK) {
      $policy_no = $this->input->get_post('policy_no');
      if (empty($policy_no)) {
        $rdata['status'] = Api_model::STATUS_ERROR;
        $rdata['message'] = 'Can not creae your claim, please try it later';
      } else {
        $process = "Y";
        $untilnow = 999999;
        if ($eclaims = $this->eclaim_model->search(array('policy_no' => $policy_no), -1, -1, array('id' => 'DESC'))) {
          $untilnow = time() - strtotime($eclaims[0]["created"]);
          if ($untilnow < 86400) {
            $process = "N";
          }
        }
        $rdata['status'] = Api_model::STATUS_OK;
        $rdata['process'] = $process;
        $rdata['untilnow'] = $untilnow;
        $rdata['message'] = '';
      }
    }		

		header('Content-Type: application/json');
		header('Access-Control-Allow-Origin: *');
		header("Access-Control-Allow-Headers: X-API-KEY, Origin, X-Requested-With, Content-Type, Accept, Access-Control-Request-Method");
		header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
		echo json_encode($rdata);
	}
}
