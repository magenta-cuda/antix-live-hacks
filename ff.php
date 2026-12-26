#!/usr/bin/env php
<?php
# find a file, execute firefox on the found file and ask if you want to remove it.
# This utility has features to simplify the viewing/removal of screenshot files in Firefox's download directory.
#
# chmod a+x ff.php      - make executable for convenience
# mv -i ff.php ff       - executable doesn't need the .php suffix
# ln -s ff ffr          - ffr version ask if you want to remove the file
#
# ff '...'              - '...' is the value of the -name parameter of the find command
# ffr '...'             - ask to rm file after loading into firefox
# ff '...' -i           - trailing -i option skips firefox and goes straight to rm
# ff '...' '...' ...    - accept multiple names
# ff -                  - get names from STDIN, see ts.php
#
# To simplify searches on screenshot time stamps:
#     name values like '12-34-56' are mapped into '*12-34-56*'
#     name values like '123456' are mapped into '*12-34-56*'

$limit = 4;
$sleep = 8;
$firefox = '/usr/bin/firefox';
$rm = '/usr/bin/rm';
# $exec = '-ok';
$exec = '-exec';
$cwd = getcwd();
$ignore_ff = $argv[$argc - 1] === '-i';
$names = !($use_pipe = $argv[1] === '-') ? array_slice($argv, 1, ($ignore_ff ? -1 : count($argv) -1)) : explode(' ', trim(fgets(STDIN)));
$tty = (!$ignore_ff && $use_pipe) ? fopen('/dev/tty', 'r') : false;
$count = 0;
foreach ($names as $name) {
    if ($use_pipe && !$ignore_ff && $count > 0 && $count % $limit === 0) {
        if ($tty !== false) {
            echo "{$count} done, continue? (y or n) > ";
            if (trim(fgets($tty)) !== 'y') {
                echo "Aborting\n";
                break;
            }
        } else {
            echo "{$count} done, sleeping for {$sleep} seconds, CTRL-C to stop.\n";
            sleep($sleep);
        }
    }
    if (preg_match('#\d\d-\d\d-\d\d#', $name) === 1) {
        $name = "*{$name}*";
    }
    if (preg_match('#(\d\d)(\d\d)(\d\d)#', $name, $m) === 1) {
        $name = "*{$m[1]}-{$m[2]}-{$m[3]}*";
    }
    if (!$ignore_ff) {
        $cmd = "/usr/bin/find -L {$cwd} -type f -name '{$name}' {$exec} {$firefox} '{}' \;";
        system($cmd, $ret);
    }
    if ($ignore_ff || ($ret === 0 && substr_compare(basename($argv[0], '.php'), 'ffr', 0, 3) === 0)) {
        $cmd = "/usr/bin/find -L {$cwd} \( -type f -o -type d \) -name '{$name}' -ok {$rm} -r '{}' \;";
        system($cmd);
    }
    ++$count;
}
