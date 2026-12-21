@echo off
cd /d "%~dp0"
echo Carpeta: %cd%
echo.
where node
where npx
where python
echo.
where npx >nul 2>nul
if %errorlevel%==0 (
  echo Iniciando con Node en http://localhost:3000 ...
  start "" http://localhost:3000
  call npx --yes serve -l 3000 .
  goto fin
)
where python >nul 2>nul
if %errorlevel%==0 (
  echo Iniciando con Python en http://localhost:3000 ...
  start "" http://localhost:3000
  python -m http.server 3000
  goto fin
)
echo No encontre Node ni Python instalados.
:fin
echo.
echo La app se detuvo. Copia lo que aparece arriba y pasaselo a Claude.
pause
