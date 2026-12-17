#!/usr/bin/php
<?php

require 'phpagi.php';
require 'planfix.php';

$uniqueid=$argv[1];
$record=$argv[2];

$record = $localurl.'/records/'.$record.'.mp3';
$answer = request('record', array('callid' => $uniqueid, 'record_link' => $record, 'is_temp' => 0));

?>
