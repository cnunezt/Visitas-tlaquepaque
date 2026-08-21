<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/lib.php';

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
$csrf = $_SESSION['csrf'];
$message = null; $messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) {
        $message = 'La sesión del formulario expiró. Recarga la página e inténtalo de nuevo.';
        $messageType = 'error';
    } elseif (($_POST['action'] ?? '') === 'save_visit') {
        $originType = ($_POST['origin_type'] ?? '') === 'foreign' ? 'foreign' : 'mexico';
        $visitDate = (string)($_POST['visit_date'] ?? '');
        $peopleCount = max(1, min(9999, (int)($_POST['people_count'] ?? 1)));
        $state = $originType === 'mexico' ? clean_text($_POST['state'] ?? '', 80) : '';
        $municipality = ($originType === 'mexico' && $state === 'Jalisco') ? clean_text($_POST['jalisco_municipality'] ?? '', 100) : '';
        $country = $originType === 'foreign' ? clean_text($_POST['foreign_country'] ?? '', 100) : '';
        $reason = clean_text($_POST['reason'] ?? '', 100);
        $place = clean_text($_POST['place'] ?? '', 120);

        $validDate = DateTimeImmutable::createFromFormat('Y-m-d', $visitDate);
        $errors = [];
        if (!$validDate || $validDate->format('Y-m-d') !== $visitDate) $errors[] = 'Indica una fecha de visita válida.';
        if ($originType === 'mexico' && !in_array($state, mexico_states(), true)) $errors[] = 'Selecciona un estado de México.';
        if ($state === 'Jalisco' && $municipality === '') $errors[] = 'Selecciona el municipio de Jalisco.';
        if ($originType === 'foreign' && $country === '') $errors[] = 'Escribe el país de procedencia.';
        if (!in_array($reason, visit_reasons(), true)) $errors[] = 'Selecciona el motivo de la visita.';
        if (!in_array($place, visit_places(), true)) $errors[] = 'Selecciona el lugar o zona visitada.';

        if ($errors) {
            $message = implode(' ', $errors); $messageType = 'error';
        } else {
            $visit = [
                'id' => bin2hex(random_bytes(8)),
                'created_at' => date(DATE_ATOM),
                'visit_date' => $visitDate,
                'people_count' => $peopleCount,
                'origin_type' => $originType,
                'state' => $state,
                'jalisco_municipality' => $municipality,
                'foreign_country' => $country,
                'reason' => $reason,
                'reason_detail' => $reason === 'Otro' ? clean_text($_POST['reason_detail'] ?? '', 160) : '',
                'place' => $place,
                'place_detail' => $place === 'Otro' ? clean_text($_POST['place_detail'] ?? '', 160) : '',
                'notes' => clean_text($_POST['notes'] ?? '', 300),
            ];
            if (add_visit($visit)) {
                $_SESSION['flash'] = ['Visita registrada correctamente.', 'success'];
                header('Location: index.php?period=' . urlencode($_GET['period'] ?? 'month') . '&anchor=' . urlencode($_GET['anchor'] ?? date('Y-m-d')));
                exit;
            }
            $message = 'No se pudo guardar el registro. Revisa los permisos de la carpeta data.'; $messageType = 'error';
        }
    } elseif (($_POST['action'] ?? '') === 'delete_month') {
        $month = (string)($_POST['delete_month'] ?? '');
        $confirm = trim((string)($_POST['delete_confirm'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}$/', $month) || strtoupper($confirm) !== 'BORRAR') {
            $message = 'Para borrar, selecciona un mes y escribe BORRAR en el campo de confirmación.'; $messageType = 'error';
        } else {
            $visits = load_visits();
            $before = count($visits);
            $visits = array_values(array_filter($visits, fn($v) => !str_starts_with((string)($v['visit_date'] ?? ''), $month . '-')));
            $deleted = $before - count($visits);
            if (write_visits($visits)) {
                $_SESSION['flash'] = [$deleted ? "Se eliminaron $deleted registros del mes $month." : "No había registros en $month.", 'success'];
                header('Location: index.php'); exit;
            }
            $message = 'No fue posible borrar los datos.'; $messageType = 'error';
        }
    }
}

if (isset($_SESSION['flash'])) { [$message,$messageType] = $_SESSION['flash']; unset($_SESSION['flash']); }

$period = (string)($_GET['period'] ?? 'month');
$anchor = (string)($_GET['anchor'] ?? date('Y-m-d'));
[$period,$start,$end,$label] = period_range($period,$anchor);
$allVisits = load_visits();
[$filtered,$stats] = aggregate_visits($allVisits,$start,$end);
$stateRows = [];
foreach ($stats['states'] as $name=>$count) $stateRows[] = ['name'=>$name,'count'=>$count,'pct'=>percentage((int)$count,$stats['mexico_people'])];

$jsStats = [
    'people'=>$stats['people'], 'origins'=>$stats['origins'], 'states'=>$stats['states'], 'municipalities'=>$stats['municipalities'],
    'countries'=>$stats['countries'], 'reasons'=>$stats['reasons'], 'places'=>$stats['places'], 'days'=>$stats['days'],
    'mexico_people'=>$stats['mexico_people'], 'foreign_people'=>$stats['foreign_people']
];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Visitas a Tlaquepaque</title>
    <link rel="stylesheet" href="assets/styles.css?v=1">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <div>
            <p class="eyebrow">Registro y reportes</p>
            <h1>Visitas a San Pedro Tlaquepaque</h1>
        </div>
        <nav class="quick-nav" aria-label="Accesos rápidos">
            <a href="#captura">Registrar visita</a>
            <a href="#reportes">Ver reportes</a>
            <a href="#administracion">Administrar datos</a>
        </nav>
    </div>
</header>

<main class="container main-grid">
    <?php if ($message): ?><div class="alert <?= $messageType === 'error' ? 'alert-error' : 'alert-success' ?>" role="status"><?= htmlspecialchars($message) ?></div><?php endif; ?>

    <section id="captura" class="panel capture-panel">
        <div class="section-heading">
            <div><span class="step">1</span><div><p class="eyebrow">Captura sencilla</p><h2>Registrar una visita</h2></div></div>
            <p>Completa los datos principales. Los campos cambian automáticamente según el origen.</p>
        </div>
        <form method="post" class="visit-form" id="visitForm">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="action" value="save_visit">

            <div class="form-grid">
                <label><span>Fecha de visita</span><input type="date" name="visit_date" required value="<?= htmlspecialchars($_POST['visit_date'] ?? date('Y-m-d')) ?>"></label>
                <label><span>Número de personas</span><input type="number" name="people_count" min="1" max="9999" value="<?= htmlspecialchars($_POST['people_count'] ?? '1') ?>" required><small>Si es un grupo, captura el total.</small></label>
            </div>

            <fieldset>
                <legend>¿De dónde viene?</legend>
                <div class="segmented" role="radiogroup">
                    <label><input type="radio" name="origin_type" value="mexico" <?= (($_POST['origin_type'] ?? 'mexico') !== 'foreign') ? 'checked' : '' ?>><span>De México</span></label>
                    <label><input type="radio" name="origin_type" value="foreign" <?= (($_POST['origin_type'] ?? '') === 'foreign') ? 'checked' : '' ?>><span>Del extranjero</span></label>
                </div>
            </fieldset>

            <div id="mexicoFields" class="form-grid dynamic-block">
                <label><span>Estado de origen</span><select name="state" id="stateSelect">
                    <option value="">Selecciona un estado</option>
                    <?php foreach (mexico_states() as $state): ?><option value="<?= htmlspecialchars($state) ?>" <?= (($_POST['state'] ?? '') === $state) ? 'selected' : '' ?>><?= htmlspecialchars($state) ?></option><?php endforeach; ?>
                </select></label>
                <label id="municipalityWrap"><span>Municipio de Jalisco</span><select name="jalisco_municipality" id="municipalitySelect">
                    <option value="">Selecciona un municipio</option>
                    <?php foreach (jalisco_municipalities() as $mun): ?><option value="<?= htmlspecialchars($mun) ?>" <?= (($_POST['jalisco_municipality'] ?? '') === $mun) ? 'selected' : '' ?>><?= htmlspecialchars($mun) ?></option><?php endforeach; ?>
                </select></label>
            </div>

            <div id="foreignFields" class="dynamic-block">
                <label><span>País de procedencia</span><input type="text" name="foreign_country" maxlength="100" placeholder="Ej. Estados Unidos, España, Canadá" value="<?= htmlspecialchars($_POST['foreign_country'] ?? '') ?>"></label>
            </div>

            <div class="form-grid">
                <label><span>Motivo de la visita</span><select name="reason" id="reasonSelect" required>
                    <option value="">Selecciona un motivo</option>
                    <?php foreach (visit_reasons() as $reason): ?><option value="<?= htmlspecialchars($reason) ?>" <?= (($_POST['reason'] ?? '') === $reason) ? 'selected' : '' ?>><?= htmlspecialchars($reason) ?></option><?php endforeach; ?>
                </select></label>
                <label><span>Lugar o zona visitada</span><select name="place" id="placeSelect" required>
                    <option value="">Selecciona un lugar</option>
                    <?php foreach (visit_places() as $place): ?><option value="<?= htmlspecialchars($place) ?>" <?= (($_POST['place'] ?? '') === $place) ? 'selected' : '' ?>><?= htmlspecialchars($place) ?></option><?php endforeach; ?>
                </select></label>
            </div>
            <div class="form-grid">
                <label id="reasonDetailWrap"><span>Especifica el motivo</span><input type="text" name="reason_detail" maxlength="160" placeholder="Describe brevemente" value="<?= htmlspecialchars($_POST['reason_detail'] ?? '') ?>"></label>
                <label id="placeDetailWrap"><span>Especifica el lugar</span><input type="text" name="place_detail" maxlength="160" placeholder="Nombre del sitio o zona" value="<?= htmlspecialchars($_POST['place_detail'] ?? '') ?>"></label>
            </div>
            <label><span>Notas (opcional)</span><textarea name="notes" rows="2" maxlength="300" placeholder="Algún dato adicional que sea útil para el reporte"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea></label>
            <button type="submit" class="btn btn-primary btn-large">Guardar visita</button>
        </form>
    </section>

    <section id="reportes" class="report-section">
        <div class="section-heading report-heading">
            <div><span class="step">2</span><div><p class="eyebrow">Tablero visual</p><h2>Reporte de visitas</h2></div></div>
            <p><?= htmlspecialchars($label) ?></p>
        </div>

        <form class="filters panel" method="get">
            <label><span>Periodo</span><select name="period">
                <option value="week" <?= $period==='week'?'selected':'' ?>>Semanal</option>
                <option value="fortnight" <?= $period==='fortnight'?'selected':'' ?>>Quincenal</option>
                <option value="month" <?= $period==='month'?'selected':'' ?>>Mensual</option>
            </select></label>
            <label><span>Fecha de referencia</span><input type="date" name="anchor" value="<?= htmlspecialchars($anchor) ?>"></label>
            <button class="btn btn-secondary" type="submit">Actualizar reporte</button>
            <div class="export-actions">
                <a class="btn btn-outline" href="export.php?format=xls&period=<?= urlencode($period) ?>&anchor=<?= urlencode($anchor) ?>">Descargar Excel</a>
                <a class="btn btn-outline" href="export.php?format=pdf&period=<?= urlencode($period) ?>&anchor=<?= urlencode($anchor) ?>">Descargar PDF</a>
            </div>
        </form>

        <div class="kpi-grid">
            <article class="kpi-card"><span>Personas visitantes</span><strong><?= number_format($stats['people']) ?></strong><small><?= number_format($stats['records']) ?> registros capturados</small></article>
            <article class="kpi-card"><span>Origen principal</span><strong class="kpi-text"><?= htmlspecialchars(top_key($stats['origins'])) ?></strong><small>Origen con más personas</small></article>
            <article class="kpi-card"><span>Personas de Jalisco</span><strong><?= number_format($stats['jalisco_people']) ?></strong><small><?= $stats['jalisco_pct'] ?>% del total</small></article>
            <article class="kpi-card"><span>Personas extranjeras</span><strong><?= number_format($stats['foreign_people']) ?></strong><small><?= $stats['foreign_pct'] ?>% del total</small></article>
        </div>

        <?php if ($stats['people'] === 0): ?>
            <div class="empty-state panel"><div class="empty-icon">0</div><h3>No hay visitas en este periodo</h3><p>Registra una visita o cambia el periodo del reporte.</p></div>
        <?php else: ?>
            <div class="dashboard-grid">
                <article class="panel chart-card wide"><div class="card-title"><h3>Visitantes por origen</h3><span>Personas</span></div><div id="originBars" class="bar-chart"></div></article>
                <article class="panel chart-card"><div class="card-title"><h3>México vs. extranjero</h3><span>Distribución</span></div><div class="donut-layout"><div id="originDonut" class="donut"><div><strong><?= number_format($stats['people']) ?></strong><span>Total</span></div></div><div id="originLegend" class="legend"></div></div></article>
                <article class="panel chart-card"><div class="card-title"><h3>Motivos de visita</h3><span>Personas</span></div><div id="reasonBars" class="bar-chart compact"></div></article>
                <article class="panel chart-card wide"><div class="card-title"><h3>Lugares y zonas visitadas</h3><span>Personas</span></div><div id="placeBars" class="bar-chart"></div></article>
                <article class="panel chart-card"><div class="card-title"><h3>Municipios de Jalisco</h3><span>Top 8</span></div><div id="municipalityBars" class="bar-chart compact"></div></article>
                <article class="panel chart-card"><div class="card-title"><h3>Países extranjeros</h3><span>Top 8</span></div><div id="countryBars" class="bar-chart compact"></div></article>
            </div>

            <article class="panel table-card">
                <div class="card-title"><div><h3>Porcentaje de visitantes por estado</h3><p>El porcentaje se calcula entre visitantes provenientes de México.</p></div></div>
                <div class="table-wrap"><table><thead><tr><th>Estado</th><th>Personas</th><th>Porcentaje</th><th>Visual</th></tr></thead><tbody>
                <?php if (!$stateRows): ?><tr><td colspan="4">No hay visitantes de México en este periodo.</td></tr><?php endif; ?>
                <?php foreach ($stateRows as $row): ?><tr><td><?= htmlspecialchars($row['name']) ?></td><td><?= number_format($row['count']) ?></td><td><?= $row['pct'] ?>%</td><td><div class="mini-track"><span style="width:<?= min(100,$row['pct']) ?>%"></span></div></td></tr><?php endforeach; ?>
                </tbody></table></div>
            </article>
        <?php endif; ?>
    </section>

    <section id="administracion" class="panel admin-panel">
        <div class="section-heading">
            <div><span class="step">3</span><div><p class="eyebrow">Mantenimiento</p><h2>Administrar datos</h2></div></div>
            <p>El borrado es manual para evitar eliminar información por accidente.</p>
        </div>
        <div class="admin-grid">
            <div><h3>Registros almacenados</h3><p class="admin-total"><?= number_format(count($allVisits)) ?></p><p>La información se guarda en <code>data/visitas.json</code>.</p><a class="btn btn-outline" href="backup.php">Descargar respaldo JSON</a></div>
            <form method="post" class="danger-box" onsubmit="return confirm('Esta acción eliminará de forma permanente los registros del mes seleccionado. ¿Deseas continuar?')">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>"><input type="hidden" name="action" value="delete_month">
                <h3>Borrar información de un mes</h3><p>Se recomienda descargar un respaldo antes de borrar.</p>
                <label><span>Mes a eliminar</span><input type="month" name="delete_month" required></label>
                <label><span>Escribe BORRAR para confirmar</span><input type="text" name="delete_confirm" autocomplete="off" required></label>
                <button type="submit" class="btn btn-danger">Eliminar mes seleccionado</button>
            </form>
        </div>
    </section>
</main>
<footer><div class="container">Sistema local de registro de visitas · San Pedro Tlaquepaque, Jalisco</div></footer>
<script>window.REPORT_STATS = <?= json_encode($jsStats, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="assets/app.js?v=1"></script>
</body>
</html>
