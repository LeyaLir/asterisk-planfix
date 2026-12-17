#!/usr/bin/php
<?php
require 'phpagi.php';
require 'planfix.php';
require 'map.php';

$is_recorded = 1;

$calltype = $argv[1]; //in, out
$eventtype = $argv[2]; //start, answer, end

switch($eventtype) {
    case 'start': $eventtype='INCOMING'; break;
    case 'answer': $eventtype='ACCEPTED'; break;
    case 'end': $eventtype='COMPLETED'; break;
}

$agi = new AGI();

$callerid = $agi->get_variable('CALLERID(num)', TRUE);
$uniqueid = $agi->get_variable('UNIQ', TRUE);
if(strlen($uniqueid)==0) {
	$uniqueid = $agi->get_variable('UNIQUEID', TRUE);
}
$extid = explode('&',$agi->get_variable('CALL_TO', TRUE));

$map = array_flip($map);

if($calltype=='in') {

  foreach($extid as $key => $value) {
    if(isset($map[$value])) $extid[$key]=$map[$value];
  }

  if($extnumsimple) {
	if((strlen($callerid)>2)&&(substr($callerid,0,2)=='00')) {
		$callerid='+'.substr($callerid,2);
	} else if((strlen($callerid)>13)&&(substr($callerid,0,3)=='810')) {
		$callerid='+'.substr($callerid,3);
	} else if((strlen($callerid)>10)&&($callerid[0]==8)) {
		$callerid='+7'.substr($callerid,1);
	} else if((strlen($callerid)>10)&&($callerid[0]==7)) {
		$callerid='+'.$callerid;
	} else {
		if(isset($extnum[strlen($callerid)])) {
			$callerid=$extnum[strlen($callerid)].$callerid;
		}
	}
  } else {
	foreach($extnum as $regex => $replace) {
		if(preg_match('/'.$regex.'/', $callerid)) {
			$callerid = preg_replace('/'.$regex.'/', $replace,  $callerid);
		} 
	}
  }


} else {

  if(isset($map[$callerid])) $callerid=$map[$callerid];

  foreach($extid as $key => $value) {
    if($extnumsimple) {
	if((strlen($value)>2)&&(substr($value,0,2)=='00')) {
		$extid[$key]='+'.substr($value,2);
	} else if((strlen($value)>13)&&(substr($value,0,3)=='810')) {
		$extid[$key]='+'.substr($value,3);
	} else if((strlen($value)>10)&&($value[0]==8)) {
		$extid[$key]='+7'.substr($value,1);
	} else if((strlen($value)>10)&&($value[0]==7)) {
		$extid[$key]='+'.$value;
	} else {
		if(isset($extnum[strlen($value)])) {
			$extid[$key]=$extnum[strlen($value)].$value;
		}
	}
    } else {
	foreach($extnum as $regex => $replace) {
		if(preg_match('/'.$regex.'/', $value)) {
			$extid[$key] = preg_replace('/'.$regex.'/', $replace,  $value);
		} 
	}
    }
  }

  $agi->verbose('Set request dest to '.implode('&',$extid),4);

}

$trunknum = trim($agi->get_variable('TRUNK_NUMBER', TRUE)); //outgoing trunk phone number
if(strlen($trunknum)==0) {
    $trunknum = $agi->get_variable('DIVER', TRUE);
    if(strlen($trunknum)==0) {
        $trunknum = trim($agi->get_variable('CALLERID(DNID)', TRUE));
    }
}
$clientnum = ''; //client phone number
$internalnum = ''; //interal phone number

if(($eventtype=='INCOMING')&&($calltype=='out')) $eventtype='OUTGOING';

if($eventtype == 'OUTGOING') {
	if(strpos($callerid,'*')!==false) {
		$callerid = str_replace('*','.',$callerid);
		$agi->set_variable('CALLERID(num)',$callerid);
	}
	$agi->set_variable('_AEXT',implode('&',$extid));
	$agi->set_variable('_UNIQ',$uniqueid);
	$agi->set_variable('_CLRID',$callerid);
	$agi->set_variable('_DIVER',$trunknum);
}

if($eventtype == 'INCOMING') {
	$agi->set_variable('_AEXT',implode('&',$extid));
	$agi->set_variable('_UNIQ',$uniqueid);
	$agi->set_variable('_CLRID',$callerid);
	$agi->set_variable('_DIVER',$trunknum);
}

$dialednum = '';
if($eventtype == 'ACCEPTED') {
	$partyid=$agi->get_variable('CALLERID(num)', TRUE);
	$extid = explode('&',$agi->get_variable('AEXT', TRUE));
	$callerid = $agi->get_variable('CLRID', TRUE);
	$dialednum = $agi->get_variable('DIALEDPEERNUMBER', TRUE);
	$dialednuma = explode('/',$dialednum);
	$dialednum = array_pop($dialednuma);
}

if($eventtype != 'COMPLETED') {
    $agi->verbose('Set event request to '.$callerid,4);
//} else {
}

    $duration = 0;
    $dialstatus = '';

    $extdata = array();
    if($eventtype == 'COMPLETED') {
      $extid = explode('&',$agi->get_variable('AEXT', TRUE));
      $callerid = $agi->get_variable('CLRID', TRUE);
      $duration = $agi->get_variable('DIALEDTIME', TRUE);
      $dialstatus = $agi->get_variable('DIALSTATUS', TRUE);
      $dialednum = $agi->get_variable('DIALEDPEERNUMBER', TRUE);
      $dialednuma = explode('/',$dialednum);
      $dialednum = array_pop($dialednuma);
      $agi->verbose('Dialed num is '.$dialednum,3);

      //CHANUNAVAIL | CONGESTION | BUSY | NOANSWER | ANSWER | CANCEL | HANGUP
      if($calltype=='in') {
        if($dialstatus=='ANSWER') $dialstatus = 'Success';
        else $dialstatus='Missed';
      } else {
        if($dialstatus=='ANSWER') $dialstatus = 'Success';
        elseif($dialstatus=='BUSY') $dialstatus = 'Busy';
        elseif($dialstatus=='CHANUNAVAIL') $dialstatus = 'NotAvaliable';
        elseif($dialstatus=='CONGESTION') $dialstatus = 'NotAvaliable';
        elseif($dialstatus=='NOANSWER') $dialstatus = 'NotAvaliable';
        else $dialstatus='NotAllowed';
      }

      $is_recorded = TRUE; //strlen(trim($agi->get_variable('MIXMONITOR_FILENAME', TRUE)))>0;

      $agi->verbose('Set recorded to '.($is_recorded?'true':'false'),4);

      $extdata['duration'] = $duration;
      $extdata['status'] = $dialstatus;
      $extdata['is_recorded'] = $is_recorded;
//      if(file_exists('/var/spool/asterisk/monitor/'.$uniqueid.'.mp3')?1:0) {
//      if('is_recorded') {
//        $data['record_link']=$localurl.'/recording/'.$uniqueid.'.mp3';
//      }
    }

    foreach($extid as $ext) {
      //detect external and internal phone numbers
      if($calltype=='in') {
        $clientnum = $callerid;
        $internalnum = $ext;
      } else {
        $internalnum = $callerid;
        $clientnum = $ext;
      }

      if($eventtype=='ACCEPTED') {
        if(($ext!=$dialednum)&&(strpos($dialednum,"FMGL-")!==0)) {
          $agi->verbose('Cancel for '.$ext.' dialed for '.$dialednum,3);
          $data = array('type' => $calltype, 'event'=>'COMPLETED', 'phone' => $clientnum, 'diversion' => $trunknum, 'ext' => $internalnum, 'callid' => $uniqueid, 'duration' => 0, 'status' => 'Cancelled', 'is_recorded' => 0);
        } else {
          $agi->verbose('Answer for '.$ext,3);
          $data = array('type' => $calltype, 'event'=>$eventtype, 'phone' => $clientnum, 'diversion' => $trunknum, 'ext' => $internalnum, 'callid' => $uniqueid);
        }
      } else {
        if($eventtype=='COMPLETED') {
          $agi->verbose('Ext is '.$ext,3);
          if(($calltype=='in')&&($ext!=$dialednum)&&($dialednum!='')&&(strpos($dialednum,"FMGL-")!==0)) $ext='';
        }
        $data = array('type' => $calltype, 'event'=>$eventtype, 'phone' => $clientnum, 'diversion' => $trunknum, 'ext' => $internalnum, 'callid' => $uniqueid)+$extdata;
      }

      if($ext!='') {
        $agi->verbose('Send '.$eventtype.' event as '.$calltype.' call. External phone '.$clientnum.', Internal phone '.$internalnum,3);
        if($eventtype == 'COMPLETED') {
          $agi->verbose('Completion status '.$dialstatus.' with duration '.$duration.' access from '.$localurl.'/recording/'.$uniqueid.'.mp3',3);
          $agi->verbose('Completion data '.http_build_query($data),4);
        } else {
          $agi->verbose('Request data '.http_build_query($data),4);
        }
        $answer = request('event', $data);
        $agi->verbose('Request answer '.print_r($answer, true),4);
      }
    }

?>
