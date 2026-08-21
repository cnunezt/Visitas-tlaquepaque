@echo off
cd /d "%~dp0"
set "PHP_CMD=php"
where php >nul 2>nul
if errorlevel 1 (
  if exist "C:\xampp\php\php.exe" (
    set "PHP_CMD=C:\xampp\php\php.exe"
  ) else (
    echo.
    echo No se encontro PHP en el sistema.
    echo Instala PHP o XAMPP, o copia esta carpeta dentro de htdocs de XAMPP.
    echo Consulta README.md para mas instrucciones.
    echo.
    pause
    exit /b 1
  )
)
start "" http://127.0.0.1:8000
"%PHP_CMD%" -S 127.0.0.1:8000 router.php
pause
