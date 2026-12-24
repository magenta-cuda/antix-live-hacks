#!/usr/bin/env php
<?php
# find a file, execute firefox on the found file and ask if you want to remove it.
# chmod a+x ff.php      - make executable for convenience
# mv -i ff.php ff       - executable doesn't need the .php suffix
# ln -s ff ffr          - ffr version ask if you want to remove the file
#
# ff '...'              - '...' is the value of the -name parameter of the find command
# ffr '...'             - ask to rm file after loading into firefox
# ff '...' -i           - trailing -i option skips firefox and goes straight to rm

$ignore_ff = $argc > 2 && $argv[2] === '-i';
$firefox = '/usr/bin/firefox';
$rm ='/usr/bin/rm';
$cwd = getcwd();
if (!$ignore_ff) {
    $cmd = "/usr/bin/find -L {$cwd} -type f -name '{$argv[1]}' -ok {$firefox} '{}' \;";
    system($cmd, $ret);
}
if ($ignore_ff || ($ret === 0 && substr_compare(basename($argv[0], '.php'), 'ffr', 0, 3) === 0)) {
    $cmd = "/usr/bin/find -L {$cwd} \( -type f -o -type d \) -name '{$argv[1]}' -ok {$rm} -r '{}' \;";
    system($cmd);
}
