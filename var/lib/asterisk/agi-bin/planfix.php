<?php

require 'config.php';

function request($command, $data) {
        global $planfixapi;
        global $planfixtoken;
        global $localurl;
        $url = $planfixapi;
        $data['cmd']=$command;
        $data['planfix_token']=$planfixtoken;
        $req = http_build_query($data);
        $options = array(
                'http' => array(
                        'header'  => "Content-type: application/x-www-form-urlencoded\r\n"
                                    ."Content-Length: " . strlen($req) . "\r\n",
                        'method'  => 'POST',
                        'content' => $req
                )
        );
        $context  = stream_context_create($options);
        $result = file_get_contents($url, false, $context);

        if ($result === FALSE) { return FALSE; }
        return json_decode($result);
}


?>
