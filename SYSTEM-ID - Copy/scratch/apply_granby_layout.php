<?php
require_once 'includes/db.php';

$granbyConfig = [
    'fields' => [
        'photo'      => ['side' => 'front', 'type' => 'image', 'x' => 28,   'y' => 27,   'w' => 22,   'h' => 27,   'radius' => 50, 'visible' => true],
        'name'       => ['side' => 'front', 'type' => 'text',  'x' => 0,    'y' => 81,   'w' => 54,   'h' => 5,    'fontSize' => 8,   'fontFamily' => 'Inter', 'fontWeight' => '800', 'color' => '#1a1a1a', 'align' => 'center', 'visible' => true],
        'course'     => ['side' => 'front', 'type' => 'text',  'x' => 2,    'y' => 64.5, 'w' => 50,   'h' => 6,    'fontSize' => 5.2, 'fontFamily' => 'Inter', 'fontWeight' => '800', 'color' => '#ffffff', 'align' => 'center', 'visible' => true],
        'courseabbr' => ['side' => 'front', 'type' => 'text',  'x' => 0,    'y' => 71,   'w' => 54,   'h' => 10,   'fontSize' => 16,  'fontFamily' => 'Inter', 'fontWeight' => '900', 'color' => '#0b3d91', 'align' => 'center', 'visible' => true],
        'idnum'      => ['side' => 'front', 'type' => 'text',  'x' => 3.5,  'y' => 49.5, 'w' => 30,   'h' => 5,    'fontSize' => 6.5, 'fontFamily' => 'Inter', 'fontWeight' => '800', 'color' => '#1a1a1a', 'align' => 'left',   'visible' => true],
        'sy'         => ['side' => 'front', 'type' => 'text',  'x' => 3.5,  'y' => 57.5, 'w' => 30,   'h' => 5,    'fontSize' => 6.5, 'fontFamily' => 'Inter', 'fontWeight' => '800', 'color' => '#1a1a1a', 'align' => 'left',   'visible' => true],
        'sig'        => ['side' => 'front', 'type' => 'image', 'x' => 12,   'y' => 76,   'w' => 30,   'h' => 10,   'radius' => 0,  'visible' => true],
        
        'address'    => ['side' => 'back',  'type' => 'text',  'x' => 12,   'y' => 15,   'w' => 38,   'h' => 10,   'fontSize' => 6.5, 'fontFamily' => 'Inter', 'fontWeight' => '600', 'color' => '#000000', 'align' => 'center', 'visible' => true],
        'emergency'  => ['side' => 'back',  'type' => 'text',  'x' => 12,   'y' => 25,   'w' => 38,   'h' => 10,   'fontSize' => 6.5, 'fontFamily' => 'Inter', 'fontWeight' => '800', 'color' => '#1a1a1a', 'align' => 'center', 'visible' => true]
    ]
];

$json = json_encode($granbyConfig);

$stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES ('id_template_config', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
$stmt->execute([$json, $json]);

echo "Granby Colleges Layout Applied Successfully!";
?>
