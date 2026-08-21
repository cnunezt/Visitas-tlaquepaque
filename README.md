# Sistema de visitas a San Pedro Tlaquepaque

Aplicación web sencilla para registrar visitantes, consultar reportes visuales y exportar resúmenes a Excel o PDF. No usa MySQL: los datos se almacenan en `data/visitas.json`.

## Requisitos

- PHP 8.1 o superior.
- Un navegador moderno (Chrome, Edge, Firefox o Safari).
- Permiso de escritura para PHP sobre la carpeta `data`.

## Forma rápida de iniciar

### Windows

1. Descomprime la carpeta.
2. Haz doble clic en `iniciar_windows.bat`.
3. El navegador abrirá `http://127.0.0.1:8000`.

El iniciador detecta PHP en el sistema o intenta usar `C:\xampp\php\php.exe`.

### macOS / Linux

Desde la carpeta del proyecto ejecuta `./iniciar_mac_linux.sh`, o manualmente `php -S 127.0.0.1:8000 router.php`.

## Si lo vas a poner en XAMPP / Apache

Copia la carpeta completa dentro de `htdocs` y entra a la dirección correspondiente desde el navegador. El archivo `.htaccess` de la carpeta `data` bloquea el acceso directo al JSON en Apache 2.4+.

## Funciones incluidas

- Registro de fecha y número de personas.
- Origen nacional o extranjero.
- Selección de los 32 estados de México.
- Si el estado es Jalisco, selección del municipio.
- País libre para visitantes extranjeros.
- Motivo de visita y lugar / zona visitada.
- Reportes semanales, quincenales y mensuales.
- Indicadores visuales y gráficas sin dependencias externas.
- Porcentaje de visitantes por estado.
- Desglose por municipios de Jalisco y países extranjeros.
- Exportación a Excel `.xls` compatible con Microsoft Excel.
- Exportación directa a PDF.
- Respaldo completo de la base JSON.
- Eliminación manual de todos los registros de un mes seleccionado.

## Importante sobre el borrado mensual

Antes de borrar un mes, usa **Descargar respaldo JSON**. El borrado es permanente y requiere escribir `BORRAR` para evitar errores accidentales.

## Archivos principales

- `index.php`: interfaz, captura y tablero.
- `lib.php`: almacenamiento JSON, cálculos y exportadores.
- `export.php`: descarga de Excel o PDF.
- `backup.php`: respaldo de la base JSON.
- `assets/styles.css`: diseño responsivo.
- `assets/app.js`: campos dinámicos y gráficas.
- `data/visitas.json`: base de datos.
- `router.php`: servidor local seguro para desarrollo/uso interno.
