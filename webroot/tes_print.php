<?php
$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tes_' . uniqid() . '.bin';
file_put_contents($tmp, "\x1B@TES PRINTER SERVER\n\n\n\x1DV\x00");

exec('ping -n 1 192.168.1.159 2>&1', $ping);
exec('copy /B "' . $tmp . '" "\\\\192.168.1.159\\POS-58" 2>&1', $out, $code);
@unlink($tmp);

echo '<pre>';
echo "whoami: " . trim((string)shell_exec('whoami')) . "\n\n";
echo "PING:\n" . implode("\n", $ping) . "\n\n";
echo "COPY (kode $code):\n" . implode("\n", $out);
echo '</pre>';