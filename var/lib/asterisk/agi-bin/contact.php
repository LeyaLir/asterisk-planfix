#!/usr/bin/php
<?php

require 'phpagi.php';
require 'planfix.php';
require 'map.php';

$agi = new AGI();

$callerid = $agi->get_variable('CALLERID(num)', TRUE);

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

$agi->verbose('Set request callerid to '.$callerid,4);

$answer = request('contact', array('phone' => $callerid));

if(isset($answer->contact_name)) {
	$agi->set_variable('CALLERID(name)',$answer->contact_name);
	$agi->verbose('Set caller id to '.$answer->contact_name,2);
} else {
	$agi->verbose('No such contact as '.$callerid.' in PlanFix',2);
}
if(isset($answer->responsible)) {
	if(isset($map[$answer->responsible])) $answer->responsible=$map[$answer->responsible];
	$agi->set_variable('CALL_TO',$answer->responsible);
	$agi->verbose('Set CALL_TO to '.$answer->responsible,3);
} else {
	$agi->verbose('No responsible to '.$callerid.' in PlanFix',3);
}

?>
