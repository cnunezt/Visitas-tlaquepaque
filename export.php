<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
$period = (string)($_GET['period'] ?? 'month');
$anchor = (string)($_GET['anchor'] ?? date('Y-m-d'));
[$period,$start,$end,$label] = period_range($period,$anchor);
[$filtered,$stats] = aggregate_visits(load_visits(),$start,$end);
$format = strtolower((string)($_GET['format'] ?? 'pdf'));
if ($format === 'xls' || $format === 'excel') output_excel($filtered,$stats,$label,$start,$end);
output_pdf($stats,$label,$start,$end);
