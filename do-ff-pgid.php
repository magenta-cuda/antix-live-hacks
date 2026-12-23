#!/usr/bin/env -S php -d xdebug.start_with_request=yes
<?php
# List the Firefox process group
# You can overide the default option list, convert time from hh:mm:ss to seconds by specifying -c,
# convert numbers using number_format() by specifying -d.
# ./do-ff-pgid.php
# ./do-ff-pgid.php -c -d
# ./do-ff-pgid.php pid,ppid,comm
# ./do-ff-pgid.php -c pid,ppid,time,comm
# ./do-ff-pgid.php pid,ppid,time,comm -c
# $numeric_fields must have $width for the -d option to work correctly

$numeric_fields = ['RSS', 'VSZ'];
$width = 11;
$options = "pid,ppid,pgid,comm,time,%mem,rss:{$width},vsz:{$width}";
$convert_time_enabled = false;
$convert_number_enabled = false;
foreach ($argv as $i => $v) {
    if ($i === 0) {
        continue;
    }
    if ($v === '-c') {
        $convert_time_enabled = true;
    } else if ($v === '-d') {
        $convert_number_enabled = true;
    } else {
        $options = $v;
    }
}
$h = popen("ps -C firefox-esr -o pgid=", 'r');
$pgid = trim(fread($h, 8192));
pclose($h);
if (strlen($pgid) === 0) {
    die('firefox-esr not running');
}
$h = popen("pgrep -g {$pgid}", 'r');
$pids = implode(',', explode("\n", trim(fread($h, 8192))));
pclose($h);
$h = popen("ps --pid {$pids} -o {$options}", 'r');
$b = $convert_time_enabled
    ? preg_replace_callback('#\s(\d\d):(\d\d):(\d\d)\s#',
        function($m) {
            return sprintf('%8ds%1s', $m[1]*3600 + $m[2]*60 + $m[3], $m[0][strlen($m[0]) - 1]);
        },
        fread($h, 65536))
    : fread($h, 65536);
if ($convert_number_enabled) {
    $header = substr($b, 0, strpos($b, "\n"));
    $offs = [];
    foreach($numeric_fields as $f) {
        if (($off = strpos($header, $f)) !== false) {
            array_push($offs, $off + strlen($f) - $width);
        }
    }
    $b = preg_replace_callback('#^.+$#m', function($m) use ($width, $offs) {
        $l = $m[0];
        foreach ($offs as $off) {
            if ($off) {
                $n = substr($l, $off, $width);
                $n = is_numeric($n) ? floatval($n) : $n;
                $n = is_float($n) ? number_format($n) . 'K' : $n;
                $n = substr('                ', 0, $width - strlen($n)) . $n;
                $l = substr_replace($l, $n, $off, $width);
            }
        }
        return $l;
    }, $b);
}
echo $b;
pclose($h);
