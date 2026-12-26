@echo off
chcp 65001 >nul
cd /d "%~dp0"
echo Import de la base gestion_absences dans MySQL (XAMPP)...
"C:\xampp\mysql\bin\mysql.exe" -u root < "sql\gestion_absences.sql" > installer_base.log 2>&1
if errorlevel 1 (echo ERREUR - demarrez MySQL dans XAMPP puis relancez >> installer_base.log) else (echo Base installee avec succes >> installer_base.log)
type installer_base.log
timeout /t 3 >nul
