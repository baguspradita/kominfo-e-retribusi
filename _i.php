
<?php
/**
 *  @class ApiMethod
 *  @brief Mendefinisikan fungsi/procedure yang bisa diakses melalui API
 *    dibutuhkan dan dipanggil oleh file api.php, silahkan lihat contoh di file tsb
 *  @contributor Ebta
 */

require_once dirname(__FILE__) . "/lib/server/class.os.php";
require_once dirname(__FILE__) . "/lib/server/class.database.php";

class InteropApiMethod extends Database
{

    public function __construct()
    {
        // lihat class.database.php - parameter terakhir true berarti ini API Call (web service)
        parent::__construct(true);
    }

    private function createClass($moduleClass)
    {    	
        require_once "./modules/$moduleClass/Server/$moduleClass.php";
        if (class_exists($moduleClass)) {
            // parameter terakhir true berarti ini adalah API (web service) Call
            // lihat definisi class.database.php
            return new $moduleClass(true);
        } else {
            die('{"success" : false, "msg":"Module tidak ada"}');
        }
    }

    public function execMethod($method, $params_json) {
    	$obj = $this->createClass('DataInteropApi');
        //$method = $params_json->act;
    	if(method_exists($obj, $method)) {
    		$obj->$method($params_json);
    	}
    }
}

function get_ip_address() {
    // check for shared internet/ISP IP
    if (!empty($_SERVER['HTTP_CLIENT_IP']) && validate_ip($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    }

    // check for IPs passing through proxies
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        // check if multiple ips exist in var
        if (strpos($_SERVER['HTTP_X_FORWARDED_FOR'], ',') !== false) {
            $iplist = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            foreach ($iplist as $ip) {
                if (validate_ip($ip))
                    return $ip;
            }
        } else {
            if (validate_ip($_SERVER['HTTP_X_FORWARDED_FOR']))
                return $_SERVER['HTTP_X_FORWARDED_FOR'];
        }
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED']) && validate_ip($_SERVER['HTTP_X_FORWARDED']))
        return $_SERVER['HTTP_X_FORWARDED'];
    if (!empty($_SERVER['HTTP_X_CLUSTER_CLIENT_IP']) && validate_ip($_SERVER['HTTP_X_CLUSTER_CLIENT_IP']))
        return $_SERVER['HTTP_X_CLUSTER_CLIENT_IP'];
    if (!empty($_SERVER['HTTP_FORWARDED_FOR']) && validate_ip($_SERVER['HTTP_FORWARDED_FOR']))
        return $_SERVER['HTTP_FORWARDED_FOR'];
    if (!empty($_SERVER['HTTP_FORWARDED']) && validate_ip($_SERVER['HTTP_FORWARDED']))
        return $_SERVER['HTTP_FORWARDED'];

    // return unreliable ip since all else failed
    return $_SERVER['REMOTE_ADDR'];
}


/*
contoh akses :
http://simpeg2.intra-slemankab.go.id/interopapi.php/RekapdataAll/{tahun":2016,"bulan":2}
*/
//$theParams =  isset($_GET) ? $_GET : $_POST;
$theParams = explode("/", $_SERVER["PATH_INFO"]);
$path_count = count($theParams);

$method = $theParams[$path_count-2];
$method_par = $theParams[$path_count-1];

$params = json_decode($method_par);

/* ==== LOG to api-akses-log.txt :: BEGIN ==== */
 $nowtime = date('Y-m-d H:i:s');
 //this will get your ip
 $local_ip = get_ip_address();
 $this_is_the_ip = $_SERVER['REMOTE_ADDR'];
 //write to some file, this will write to the directory where this executes
 file_put_contents("api-akses-log.txt", $nowtime." ::: ". $this_is_the_ip . " - " .$local_ip ." ::: ". $method ." -> ".$method_par. "\n", FILE_APPEND);
/* ==== LOG to api-akses-log.txt :: BEGIN ==== */

//echo var_dump($params); exit;
//echo $params->act; exit;

$obj = new InteropApiMethod();
$obj->execMethod($method, $params);