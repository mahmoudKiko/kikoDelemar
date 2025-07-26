<?php
/* 


function notifyWebSocket($data)
{
  $msg = json_encode($data);
  $fp = fsockopen("localhost", 8080, $errno, $errstr, 1);
  if (!$fp) return;
  fwrite($fp, "data: $msg\n\n");
  fclose($fp);
}
*/
function notifyWebSocket($data)
{
    $msg = json_encode($data);
    $ch = curl_init("http://localhost:3000/broadcast");
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $msg);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);
}
