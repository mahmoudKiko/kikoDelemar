<?php

function notifyWebSocket($messageData)
{
  $msg = json_encode($messageData);
  $fp = fsockopen("localhost", 8080, $errno, $errstr, 1);
  if (!$fp) return;
  fwrite($fp, "data: $msg\n\n");
  fclose($fp);
}
