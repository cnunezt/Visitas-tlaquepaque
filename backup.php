<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
ensure_data_file();
$filename = 'respaldo_visitas_tlaquepaque_' . date('Y-m-d_H-i') . '.json';
header('Content-Type: application/json; charset=UTF-8');
header('Content-Disposition: attachment; filename="'.$filename.'"');
readfile(DATA_FILE);
