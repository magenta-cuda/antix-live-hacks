#!/usr/bin/env php
<?php
# Extract timestamps from a list of Firefox screenshot file names from STDIN and outputs the timestamps to STDOUT to send to ff.php
#
#     ls Screenshot\ *xxx*|./ts.php|./ff.php -

$a = [];
while(($l = fgets(STDIN)) !== false) {
    if (preg_match('#Screenshot\s\d\d\d\d-\d\d-\d\d\sat\s(\d\d)-(\d\d)-(\d\d)\s#', $l, $m)) {
        array_push($a, "{$m[1]}-{$m[2]}-{$m[3]}");
    }
}
if (($count = count($a)) > 8) {
    fputs(STDERR, "There are {$count} items.\n");
    if (($tty = fopen('/dev/tty', 'r')) !== false) {
        fputs(STDERR, "Abort? (y or n) > ");
        if (trim(fgets($tty)) === 'y') {
            throw new Exception("Too many items");
        }
    }
}
echo implode(' ', $a) . "\n";
