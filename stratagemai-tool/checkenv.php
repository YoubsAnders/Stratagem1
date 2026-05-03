<?php
$lines = file('B:\\Orbit\\Projets\\Stratagem\\Stratagem\\stratagemai-tool\\.env');
foreach ($lines as $line) {
    if (strpos($line, 'DB_') !== false) {
        echo $line;
    }
}