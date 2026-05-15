<?php
// ============================================================
// Upload Directory Setup + Security
// Run once to create all required directories
// ============================================================
$dirs = [
    'uploads/profiles',
    'uploads/signatures',
    'uploads/affidavits',
    'uploads/tmp',
];
foreach ($dirs as $d) {
    $path = __DIR__ . '/' . $d;
    if (!is_dir($path)) {
        mkdir($path, 0755, true);
        // Add .htaccess to block direct script execution
        file_put_contents($path . '/.htaccess',
            "Options -Indexes\n<FilesMatch '\\.(php|phtml|php3|php4|php5|pl|py|jsp|asp|htm|html|shtml|sh|cgi)$'>\n  Deny from all\n</FilesMatch>\n"
        );
    }
}
echo '<pre>Directories created:</pre><ul>';
foreach ($dirs as $d) echo "<li>$d — " . (is_dir(__DIR__.'/'.$d) ? '✅ OK' : '❌ Failed') . '</li>';
echo '</ul><p><strong>Delete this file after setup!</strong></p>';
