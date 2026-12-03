#!/usr/bin/env php
<?php
$the_device = $argv[1];
$the_device_short = substr($argv[1], 5);
$fdisk = popen("fdisk -l {$the_device}", 'r');
$partitions = [];
while (($line = fgets($fdisk)) !== false) {
    if (strpos($line, $the_device) === 0) {
        list($device, $start, $end, $sectors, $size, $type) = sscanf($line, "%s %d %d %d %s %s");
        $partitions[] = compact('device', 'start', 'end', 'sectors', 'size', 'type');
    }
}
usort($partitions, function($a, $b) { return $a['start'] - $b['start']; });
foreach ($partitions as $partition) {
    printf("%-10s %12d %12d %12d %-8s %-32s\n",
        $partition['device'], $partition['start'], $partition['end'], $partition['sectors'], $partition['size'], $partition['type']);
}
$dmesg = popen("dmesg|egrep 'I/O error'", 'r');
$sectors = [];
while (($line = fgets($dmesg)) !== false) {
    if (preg_match('#\sdev\s(\w+),\ssector\s(\d+)\sop\s#', $line, $matches) === 1) {
        $device = $matches[1];
        if ($device !== $the_device_short) {
            continue;
        }
        $sector = (int)$matches[2];
        if (array_key_exists($sector, $sectors)) {
            ++$sectors[$sector];
        } else {
            $sectors[$sector] = 1;
        }
    }
}
$blkid = popen("blkid|egrep /{$the_device_short}", 'r');
$part_type = [];
while (($line = fgets($blkid)) !== false) {
    if (preg_match('#^(/dev/\w+):\s.+TYPE="([^"]*)"#', $line, $matches) === 1) {
        $part_type[$matches[1]] = $matches[2];
    }
}
print_r($part_type);
$errors = [];
$bad_partitions = [];
foreach ($sectors as $sector => $count) {
    foreach ($partitions as $partition) {
        if ($partition['start'] <= $sector && $sector <= $partition['end']) {
            $errors[$sector] = 
                "sector {$sector} of {$partition['type']}[{$part_type[$partition['device']]}] partition {$partition['device']} had {$count} I/O errors\n";
            $bad_partitions[] = $partition['device'];
            break;
        }
    }
    if (!array_key_exists($sector, $errors)) {
        echo "{$sector} not found in any known partitions.\n";
    }
}
ksort($errors, SORT_NUMERIC);
# print_r($errors);
foreach ($errors as $line) {
    echo $line;
}
$bad_partitions = array_unique($bad_partitions, SORT_STRING);
usort($bad_partitions, function($a, $b) { return (int)substr($a, 8) - (int)substr($b, 8); });
foreach ($bad_partitions as $partition) {
    echo $partition . "\n";
    if ($part_type[$partition] === 'ext4') {
        $command = "e2fsck -cc {$partition}";
        echo "do '{$command}' (y or n) > ";
        if (fgets(STDIN)[0] === 'y') {
            passthru($command, $result);
        }
    }
}
