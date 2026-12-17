#!/usr/bin/php
<?php

require 'phpagi.php';
require 'planfix.php';

$uniqueid = $agi->get_variable('UNIQ', TRUE);
if(strlen($uniqueid)==0) {
	$uniqueid = $agi->get_variable('UNIQUEID', TRUE);
}

$agi = new AGI();
$agi->exec('MixMonitor',array($uniqueid.'.wav','','/usr/local/bin/ast2mp3 '.$uniqueid));
$agi->verbose('Start record for call '.$uniqueid,3);

?>
