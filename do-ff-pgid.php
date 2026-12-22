#!/usr/bin/env php
<?php
# List the Firefox process group
# You can overide the default option list and convert time from hh:mm:ss to seconds by specifying -c
# ./do-ff-pgid.php
# ./do-ff-pgid.php -c
# ./do-ff-pgid.php pid,ppid,comm
# ./do-ff-pgid.php -c pid,ppid,time,comm
# ./do-ff-pgid.php pid,ppid,time,comm -c

$options = 'pid,ppid,pgid,time,comm';
$convert_time_enabled = false;
foreach ($argv as $i => $v) {
    if ($i === 0) {
        continue;
    }
    if ($v === '-c') {
        $convert_time_enabled = true;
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
echo $convert_time_enabled
    ? preg_replace_callback('#\s(\d\d):(\d\d):(\d\d)\s#',
        function($m) {
            return sprintf('%8ds ', $m[1]*3600 + $m[2]*60 + $m[3]);
        },
        fread($h, 8192))
    : fread($h, 65536);
pclose($h);
