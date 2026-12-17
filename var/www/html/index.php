<?php

require '/var/lib/asterisk/agi-bin/config.php';
require '/var/lib/asterisk/agi-bin/map.php';

if($_SERVER['REQUEST_METHOD']=='POST') {
	if(isset($_POST['token'])&&($_POST['token']==$apitoken)) {
		$completed=FALSE;
		if(isset($_POST['cmd'])) {
			switch($_POST['cmd']) {
				case 'makeCall': {
					if(isset($_POST['from'])&&isset($_POST['to'])) {
						$from = $_POST['from'];
						$to = $_POST['to'];
						if($to[0]=='7') $to='+'.$to;
						if(isset($map[$from])) $from = $map[$from];
						if(strpos($from,'@')!==FALSE) {
							$pos = strpos($from,'@');
							$sipdomain = substr($from, $pos+1);
							$from = substr($from, 0, $pos);
						}
						require '/var/lib/asterisk/agi-bin/phpagi.php';
						$ami = new AGI_AsteriskManager();
						if($ami->connect('127.0.0.1', $user, $passwd)) {
							$ami->Originate('SIP/'.$from, $to, $context, 1, NULL, NULL, 30000, '"'.$from.'" <'.str_replace('.','*',$from).'>', array('SIPDOMAIN='.$sipdomain,'__SIPADDHEADER51=Alert-Info: info=ringAutoAnswer') ,NULL,TRUE);
							$ami->disconnect();
							$completed = TRUE;
						}
					}
				} break;
			}
		}
		if(!$completed) {
			http_response_code(400);
			echo json_encode(array('error' => "Invalid parameters"));
		}
	} else {
		http_response_code(401);
		echo json_encode(array('error' => "Invalid token"));
	}
} else {
	http_response_code(400);
	echo json_encode(array('error' => "Invalid parameters"));
}

?>
