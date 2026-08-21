<?php
declare(strict_types=1);

const DATA_FILE = __DIR__ . '/data/visitas.json';

function ensure_data_file(): void {
    if (!is_dir(dirname(DATA_FILE))) {
        mkdir(dirname(DATA_FILE), 0775, true);
    }
    if (!file_exists(DATA_FILE)) {
        file_put_contents(DATA_FILE, "[]\n", LOCK_EX);
    }
}

function load_visits(): array {
    ensure_data_file();
    $fp = fopen(DATA_FILE, 'c+');
    if (!$fp) return [];
    flock($fp, LOCK_SH);
    rewind($fp);
    $raw = stream_get_contents($fp) ?: '[]';
    flock($fp, LOCK_UN);
    fclose($fp);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function write_visits(array $visits): bool {
    ensure_data_file();
    $fp = fopen(DATA_FILE, 'c+');
    if (!$fp) return false;
    if (!flock($fp, LOCK_EX)) { fclose($fp); return false; }
    ftruncate($fp, 0);
    rewind($fp);
    $ok = fwrite($fp, json_encode(array_values($visits), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n") !== false;
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return $ok;
}

function add_visit(array $visit): bool {
    ensure_data_file();
    $fp = fopen(DATA_FILE, 'c+');
    if (!$fp) return false;
    if (!flock($fp, LOCK_EX)) { fclose($fp); return false; }
    rewind($fp);
    $raw = stream_get_contents($fp) ?: '[]';
    $visits = json_decode($raw, true);
    if (!is_array($visits)) $visits = [];
    $visits[] = $visit;
    ftruncate($fp, 0);
    rewind($fp);
    $ok = fwrite($fp, json_encode($visits, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n") !== false;
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return $ok;
}

function u_strlen(string $value): int {
    if (function_exists('mb_strlen')) return mb_strlen($value, 'UTF-8');
    return strlen(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value);
}

function u_substr(string $value, int $start, int $length): string {
    if (function_exists('mb_substr')) return mb_substr($value, $start, $length, 'UTF-8');
    if (function_exists('iconv_substr')) {
        $out = iconv_substr($value, $start, $length, 'UTF-8');
        if ($out !== false) return $out;
    }
    return substr($value, $start, $length);
}

function clean_text(?string $value, int $max = 180): string {
    $value = trim((string)$value);
    $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
    return u_substr($value, 0, $max);
}

function mexico_states(): array {
    return [
        'Aguascalientes','Baja California','Baja California Sur','Campeche','Chiapas','Chihuahua',
        'Ciudad de México','Coahuila','Colima','Durango','Estado de México','Guanajuato','Guerrero',
        'Hidalgo','Jalisco','Michoacán','Morelos','Nayarit','Nuevo León','Oaxaca','Puebla','Querétaro',
        'Quintana Roo','San Luis Potosí','Sinaloa','Sonora','Tabasco','Tamaulipas','Tlaxcala','Veracruz',
        'Yucatán','Zacatecas'
    ];
}

function jalisco_municipalities(): array {
    return [
        'Acatic','Acatlán de Juárez','Ahualulco de Mercado','Amacueca','Amatitán','Ameca','San Juanito de Escobedo','Arandas','El Arenal','Atemajac de Brizuela',
        'Atengo','Atenguillo','Atotonilco el Alto','Atoyac','Autlán de Navarro','Ayotlán','Ayutla','La Barca','Bolaños','Cabo Corrientes',
        'Casimiro Castillo','Cihuatlán','Zapotlán el Grande','Cocula','Colotlán','Concepción de Buenos Aires','Cuautitlán de García Barragán','Cuautla','Cuquío','Chapala',
        'Chimaltitán','Chiquilistlán','Degollado','Ejutla','Encarnación de Díaz','Etzatlán','El Grullo','Guachinango','Guadalajara','Hostotipaquillo',
        'Huejúcar','Huejuquilla el Alto','La Huerta','Ixtlahuacán de los Membrillos','Ixtlahuacán del Río','Jalostotitlán','Jamay','Jesús María','Jilotlán de los Dolores','Jocotepec',
        'Juanacatlán','Juchitlán','Lagos de Moreno','El Limón','Magdalena','Santa María del Oro','La Manzanilla de la Paz','Mascota','Mazamitla','Mexticacán',
        'Mezquitic','Mixtlán','Ocotlán','Ojuelos de Jalisco','Pihuamo','Poncitlán','Puerto Vallarta','Villa Purificación','Quitupan','El Salto',
        'San Cristóbal de la Barranca','San Diego de Alejandría','San Juan de los Lagos','San Julián','San Marcos','San Martín de Bolaños','San Martín Hidalgo','San Miguel el Alto','Gómez Farías','San Sebastián del Oeste',
        'Santa María de los Ángeles','Sayula','Tala','Talpa de Allende','Tamazula de Gordiano','Tapalpa','Tecalitlán','Tecolotlán','Techaluta de Montenegro','Tenamaxtlán',
        'Teocaltiche','Teocuitatlán de Corona','Tepatitlán de Morelos','Tequila','Teuchitlán','Tizapán el Alto','Tlajomulco de Zúñiga','San Pedro Tlaquepaque','Tolimán','Tomatlán',
        'Tonalá','Tonaya','Tonila','Totatiche','Tototlán','Tuxcacuesco','Tuxcueca','Tuxpan','Unión de San Antonio','Unión de Tula',
        'Valle de Guadalupe','Valle de Juárez','San Gabriel','Villa Corona','Villa Guerrero','Villa Hidalgo','Cañadas de Obregón','Yahualica de González Gallo','Zacoalco de Torres','Zapopan',
        'Zapotiltic','Zapotitlán de Vadillo','Zapotlán del Rey','Zapotlanejo','San Ignacio Cerro Gordo'
    ];
}

function visit_reasons(): array {
    return ['Turismo','Trabajo / negocios','Visita a familiares o amigos','Gastronomía','Compras / artesanías','Evento cultural','Trámite / servicio','Educación','Otro'];
}

function visit_places(): array {
    return ['Centro Histórico','El Parián','Jardín Hidalgo','Andador Independencia','Centro Cultural El Refugio','Museo Regional de la Cerámica','Museo Pantaleón Panduro','Santuario de Nuestra Señora de la Soledad','Zona gastronómica','Talleres / tiendas de artesanías','Otro'];
}

function period_range(string $period, string $anchor): array {
    try { $date = new DateTimeImmutable($anchor ?: 'today'); }
    catch (Throwable $e) { $date = new DateTimeImmutable('today'); }

    if ($period === 'week') {
        $start = $date->modify('monday this week');
        $end = $start->modify('+6 days');
        $label = 'Semana del ' . $start->format('d/m/Y') . ' al ' . $end->format('d/m/Y');
    } elseif ($period === 'fortnight') {
        $day = (int)$date->format('j');
        if ($day <= 15) {
            $start = $date->modify('first day of this month');
            $end = $start->modify('+14 days');
        } else {
            $start = $date->setDate((int)$date->format('Y'), (int)$date->format('m'), 16);
            $end = $date->modify('last day of this month');
        }
        $label = 'Quincena del ' . $start->format('d/m/Y') . ' al ' . $end->format('d/m/Y');
    } else {
        $period = 'month';
        $start = $date->modify('first day of this month');
        $end = $date->modify('last day of this month');
        $months = ['01'=>'enero','02'=>'febrero','03'=>'marzo','04'=>'abril','05'=>'mayo','06'=>'junio','07'=>'julio','08'=>'agosto','09'=>'septiembre','10'=>'octubre','11'=>'noviembre','12'=>'diciembre'];
        $label = ucfirst($months[$start->format('m')]) . ' ' . $start->format('Y');
    }
    return [$period, $start->format('Y-m-d'), $end->format('Y-m-d'), $label];
}

function filter_visits(array $visits, string $start, string $end): array {
    return array_values(array_filter($visits, fn($v) => isset($v['visit_date']) && $v['visit_date'] >= $start && $v['visit_date'] <= $end));
}

function weighted_count(array $visits): int {
    return array_sum(array_map(fn($v) => max(1, (int)($v['people_count'] ?? 1)), $visits));
}

function aggregate_visits(array $visits, string $start, string $end): array {
    $filtered = filter_visits($visits, $start, $end);
    $stats = [
        'records' => count($filtered), 'people' => weighted_count($filtered),
        'mexico_people' => 0, 'foreign_people' => 0, 'jalisco_people' => 0,
        'states' => [], 'municipalities' => [], 'countries' => [], 'origins' => [],
        'reasons' => [], 'places' => [], 'days' => [],
    ];
    foreach ($filtered as $v) {
        $n = max(1, (int)($v['people_count'] ?? 1));
        $date = (string)($v['visit_date'] ?? '');
        if ($date) $stats['days'][$date] = ($stats['days'][$date] ?? 0) + $n;
        $reason = $v['reason'] ?? 'Sin especificar';
        $place = $v['place'] ?? 'Sin especificar';
        $stats['reasons'][$reason] = ($stats['reasons'][$reason] ?? 0) + $n;
        $stats['places'][$place] = ($stats['places'][$place] ?? 0) + $n;

        if (($v['origin_type'] ?? 'mexico') === 'foreign') {
            $stats['foreign_people'] += $n;
            $country = $v['foreign_country'] ?: 'Extranjero (sin país)';
            $stats['countries'][$country] = ($stats['countries'][$country] ?? 0) + $n;
            $stats['origins'][$country] = ($stats['origins'][$country] ?? 0) + $n;
        } else {
            $stats['mexico_people'] += $n;
            $state = $v['state'] ?: 'Estado no especificado';
            $stats['states'][$state] = ($stats['states'][$state] ?? 0) + $n;
            $stats['origins'][$state] = ($stats['origins'][$state] ?? 0) + $n;
            if ($state === 'Jalisco') {
                $stats['jalisco_people'] += $n;
                $mun = $v['jalisco_municipality'] ?: 'Municipio no especificado';
                $stats['municipalities'][$mun] = ($stats['municipalities'][$mun] ?? 0) + $n;
            }
        }
    }
    foreach (['states','municipalities','countries','origins','reasons','places','days'] as $key) {
        arsort($stats[$key], SORT_NUMERIC);
    }
    $stats['jalisco_pct'] = $stats['people'] ? round($stats['jalisco_people'] * 100 / $stats['people'], 1) : 0;
    $stats['foreign_pct'] = $stats['people'] ? round($stats['foreign_people'] * 100 / $stats['people'], 1) : 0;
    return [$filtered, $stats];
}

function top_key(array $items, string $fallback = 'Sin datos'): string {
    if (!$items) return $fallback;
    return (string)array_key_first($items);
}

function percentage(int $value, int $total): float {
    return $total > 0 ? round($value * 100 / $total, 1) : 0;
}

function xml_escape(string $value): string {
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function excel_cell(string $value, string $type='String', string $style=''): string {
    $styleAttr = $style ? ' ss:StyleID="' . $style . '"' : '';
    return '<Cell'.$styleAttr.'><Data ss:Type="'.$type.'">'.xml_escape($value).'</Data></Cell>';
}

function output_excel(array $filtered, array $stats, string $label, string $start, string $end): never {
    $filename = 'reporte_tlaquepaque_' . $start . '_a_' . $end . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('Cache-Control: max-age=0');

    echo '<?xml version="1.0" encoding="UTF-8"?>';
    echo '<?mso-application progid="Excel.Sheet"?>';
    echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">';
    echo '<Styles><Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Bottom"/><Borders/><Font/><Interior/><NumberFormat/><Protection/></Style><Style ss:ID="Header"><Font ss:Bold="1"/><Interior ss:Color="#DDEBF7" ss:Pattern="Solid"/></Style><Style ss:ID="Title"><Font ss:Bold="1" ss:Size="14"/></Style></Styles>';

    echo '<Worksheet ss:Name="Resumen"><Table>';
    echo '<Row>'.excel_cell('Reporte de visitas a San Pedro Tlaquepaque','String','Title').'</Row>';
    echo '<Row>'.excel_cell($label).'</Row><Row></Row>';
    $summary = [
        ['Indicador','Valor'], ['Personas visitantes',(string)$stats['people']], ['Registros capturados',(string)$stats['records']],
        ['Personas de Jalisco',(string)$stats['jalisco_people']], ['Porcentaje de Jalisco',$stats['jalisco_pct'].'%'],
        ['Personas extranjeras',(string)$stats['foreign_people']], ['Porcentaje extranjeras',$stats['foreign_pct'].'%'],
        ['Origen principal',top_key($stats['origins'])], ['Motivo principal',top_key($stats['reasons'])], ['Lugar principal',top_key($stats['places'])]
    ];
    foreach ($summary as $i=>$row) echo '<Row>'.excel_cell($row[0],'String',$i===0?'Header':'').excel_cell($row[1],'String',$i===0?'Header':'').'</Row>';
    echo '</Table></Worksheet>';

    echo '<Worksheet ss:Name="Origen"><Table><Row>'.excel_cell('Origen','String','Header').excel_cell('Personas','String','Header').excel_cell('Porcentaje','String','Header').'</Row>';
    foreach ($stats['origins'] as $name=>$count) echo '<Row>'.excel_cell((string)$name).excel_cell((string)$count,'Number').excel_cell(percentage((int)$count,$stats['people']).'%').'</Row>';
    echo '<Row></Row><Row>'.excel_cell('Municipios de Jalisco','String','Header').excel_cell('Personas','String','Header').'</Row>';
    foreach ($stats['municipalities'] as $name=>$count) echo '<Row>'.excel_cell((string)$name).excel_cell((string)$count,'Number').'</Row>';
    echo '<Row></Row><Row>'.excel_cell('Países extranjeros','String','Header').excel_cell('Personas','String','Header').'</Row>';
    foreach ($stats['countries'] as $name=>$count) echo '<Row>'.excel_cell((string)$name).excel_cell((string)$count,'Number').'</Row>';
    echo '</Table></Worksheet>';

    echo '<Worksheet ss:Name="Motivos y lugares"><Table><Row>'.excel_cell('Motivo','String','Header').excel_cell('Personas','String','Header').'</Row>';
    foreach ($stats['reasons'] as $name=>$count) echo '<Row>'.excel_cell((string)$name).excel_cell((string)$count,'Number').'</Row>';
    echo '<Row></Row><Row>'.excel_cell('Lugar / zona visitada','String','Header').excel_cell('Personas','String','Header').'</Row>';
    foreach ($stats['places'] as $name=>$count) echo '<Row>'.excel_cell((string)$name).excel_cell((string)$count,'Number').'</Row>';
    echo '</Table></Worksheet>';

    echo '<Worksheet ss:Name="Registros"><Table><Row>';
    foreach (['Fecha','Personas','Tipo de origen','Estado','Municipio de Jalisco','País','Motivo','Lugar / zona','Detalle del motivo','Detalle del lugar','Notas'] as $h) echo excel_cell($h,'String','Header');
    echo '</Row>';
    foreach ($filtered as $v) {
        echo '<Row>'.excel_cell((string)($v['visit_date']??'')).excel_cell((string)($v['people_count']??1),'Number').excel_cell(($v['origin_type']??'mexico')==='foreign'?'Extranjero':'México')
            .excel_cell((string)($v['state']??'')).excel_cell((string)($v['jalisco_municipality']??'')).excel_cell((string)($v['foreign_country']??''))
            .excel_cell((string)($v['reason']??'')).excel_cell((string)($v['place']??'')).excel_cell((string)($v['reason_detail']??'')).excel_cell((string)($v['place_detail']??'')).excel_cell((string)($v['notes']??'')).'</Row>';
    }
    echo '</Table></Worksheet></Workbook>';
    exit;
}

function pdf_escape(string $text): string {
    $text = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text) ?: $text;
    return str_replace(['\\','(',')'], ['\\\\','\\(','\\)'], $text);
}

function pdf_text(float $x, float $y, float $size, string $text, bool $bold=false): string {
    $font = $bold ? 'F2' : 'F1';
    return "BT /$font $size Tf $x $y Td (" . pdf_escape($text) . ") Tj ET\n";
}

function wrap_text(string $text, int $maxChars): array {
    $words = preg_split('/\s+/u', trim($text)) ?: [];
    $lines = []; $line = '';
    foreach ($words as $word) {
        $candidate = $line === '' ? $word : $line . ' ' . $word;
        if (u_strlen($candidate) > $maxChars && $line !== '') { $lines[] = $line; $line = $word; }
        else $line = $candidate;
    }
    if ($line !== '') $lines[] = $line;
    return $lines ?: [''];
}

function build_pdf(array $stats, string $label): string {
    $pages = [];
    $content = '';
    $y = 800;
    $newPage = function() use (&$pages, &$content, &$y) {
        if ($content !== '') $pages[] = $content;
        $content = '';
        $y = 800;
    };
    $addLine = function(string $text, float $size=10, bool $bold=false, int $indent=42) use (&$content, &$y, $newPage) {
        if ($y < 55) $newPage();
        foreach (wrap_text($text, $indent > 50 ? 78 : 88) as $line) {
            $content .= pdf_text($indent, $y, $size, $line, $bold);
            $y -= $size + 4;
            if ($y < 55) $newPage();
        }
    };

    $content .= pdf_text(42, $y, 20, 'Reporte de visitas a San Pedro Tlaquepaque', true); $y -= 28;
    $content .= pdf_text(42, $y, 12, $label, false); $y -= 26;
    $content .= pdf_text(42, $y, 12, 'Resumen', true); $y -= 18;
    $addLine('Personas visitantes: ' . $stats['people'], 11);
    $addLine('Registros capturados: ' . $stats['records'], 11);
    $addLine('Jalisco: ' . $stats['jalisco_people'] . ' personas (' . $stats['jalisco_pct'] . '%)', 11);
    $addLine('Extranjeros: ' . $stats['foreign_people'] . ' personas (' . $stats['foreign_pct'] . '%)', 11);
    $addLine('Origen principal: ' . top_key($stats['origins']), 11);
    $addLine('Motivo principal: ' . top_key($stats['reasons']), 11);
    $addLine('Lugar principal: ' . top_key($stats['places']), 11);
    $y -= 8;

    $barSection = function(string $title, array $items, int $limit=10) use (&$content, &$y, $newPage, $stats) {
        if ($y < 180) $newPage();
        $content .= pdf_text(42, $y, 13, $title, true); $y -= 20;
        $max = max($items ?: [1]);
        $i = 0;
        foreach ($items as $name=>$count) {
            if ($i++ >= $limit) break;
            if ($y < 65) { $newPage(); $content .= pdf_text(42, $y, 13, $title . ' (continuación)', true); $y -= 20; }
            $label = u_substr((string)$name, 0, 42) . ' — ' . $count . ' (' . percentage((int)$count, $stats['people']) . '%)';
            $content .= pdf_text(48, $y, 9, $label, false);
            $barWidth = $max > 0 ? 230 * ((int)$count / $max) : 0;
            $content .= "0.2 w 0.85 0.85 0.85 rg 48 " . ($y-8) . " 230 5 re f\n";
            $content .= "0.15 0.35 0.55 rg 48 " . ($y-8) . " " . max(2,$barWidth) . " 5 re f\n";
            $y -= 22;
        }
        $y -= 8;
    };

    $barSection('Origen de visitantes', $stats['origins']);
    if ($stats['municipalities']) $barSection('Municipios de Jalisco', $stats['municipalities']);
    if ($stats['countries']) $barSection('Países extranjeros', $stats['countries']);
    $barSection('Motivos de visita', $stats['reasons']);
    $barSection('Lugares / zonas visitadas', $stats['places']);
    if ($content !== '') $pages[] = $content;

    // Minimal PDF writer with Helvetica and Helvetica-Bold.
    $objects = [];
    $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $kids = []; $pageObjNums = [];
    $next = 5;
    foreach ($pages as $idx=>$pageContent) {
        $pageObj = $next++; $streamObj = $next++;
        $pageObjNums[] = [$pageObj,$streamObj,$pageContent];
        $kids[] = $pageObj . ' 0 R';
    }
    $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
    $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
    foreach ($pageObjNums as [$pageObj,$streamObj,$pageContent]) {
        $objects[$pageObj] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $streamObj . ' 0 R >>';
        $objects[$streamObj] = '<< /Length ' . strlen($pageContent) . " >>\nstream\n" . $pageContent . "endstream";
    }
    ksort($objects);
    $pdf = "%PDF-1.4\n";
    $offsets = [0=>0];
    foreach ($objects as $num=>$obj) {
        $offsets[$num] = strlen($pdf);
        $pdf .= $num . " 0 obj\n" . $obj . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $maxObj = max(array_keys($objects));
    $pdf .= "xref\n0 " . ($maxObj+1) . "\n0000000000 65535 f \n";
    for ($i=1; $i<=$maxObj; $i++) $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
    $pdf .= "trailer\n<< /Size " . ($maxObj+1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    return $pdf;
}

function output_pdf(array $stats, string $label, string $start, string $end): never {
    $filename = 'reporte_tlaquepaque_' . $start . '_a_' . $end . '.pdf';
    $pdf = build_pdf($stats, $label);
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('Content-Length: ' . strlen($pdf));
    echo $pdf;
    exit;
}
