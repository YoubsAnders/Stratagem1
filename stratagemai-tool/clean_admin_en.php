<?php

// Read the English admin file
$content = file_get_contents('resources/lang/en/admin.php');

// Extract the array content
preg_match('/return \[(.*?)\];/s', $content, $matches);
if (!$matches) {
    die("Could not extract array content\n");
}

$arrayContent = $matches[1];

// Parse key-value pairs
preg_match_all("/'([^']+)'\s*=>\s*'([^']*(?:\\'[^']*)*)'/", $arrayContent, $matches, PREG_SET_ORDER);

$translations = [];
foreach ($matches as $match) {
    $key = $match[1];
    $value = $match[2];
    // Only keep the first occurrence of each key
    if (!isset($translations[$key])) {
        $translations[$key] = $value;
    }
}

// Generate clean file content
$output = "<?php\n\nreturn [\n";
foreach ($translations as $key => $value) {
    $output .= "    '$key' => '$value',\n";
}
$output .= "];\n";

// Write to a temporary file first
file_put_contents('resources/lang/en/admin_clean.php', $output);

echo "Clean file created with " . count($translations) . " unique keys\n";
