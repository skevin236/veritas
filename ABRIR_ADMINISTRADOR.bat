@echo off
chcp 65001 >nul
title Veritas Web - Consola del Administrador
echo ==============================================================================
echo [VERITAS WEB] Iniciando entorno pericial (Apache + MySQL en XAMPP)...
echo ==============================================================================

:: Iniciar MySQL si no está en ejecución
tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I /N "mysqld.exe">NUL
if "%ERRORLEVEL%"=="1" (
    echo [*] Iniciando base de datos MySQL (veritas_db)...
    start /B "" "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini" --standalone
) else (
    echo [✓] MySQL ya se encuentra activo.
)

:: Iniciar Apache si no está en ejecución
tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I /N "httpd.exe">NUL
if "%ERRORLEVEL%"=="1" (
    echo [*] Iniciando servidor web Apache...
    start /B "" "C:\xampp\apache\bin\httpd.exe"
) else (
    echo [✓] Apache ya se encuentra activo.
)

timeout /t 2 /nobreak >nul

echo.
echo ==============================================================================
echo [✓] Abriendo la Consola del Administrador en su navegador...
echo     URL: http://localhost/veritas/admin.php
echo ==============================================================================
start "" "http://localhost/veritas/admin.php"

exit
