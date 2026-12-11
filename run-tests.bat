@echo off
rem Runs the CNS test suite and saves the results to test-output.txt in this folder.
cd /d "%~dp0"
set "PHP_BIN=php"
where php >NUL 2>&1 || set "PHP_BIN=C:\xampp\php\php.exe"
(
  echo === PHP ===
  "%PHP_BIN%" -v
  echo === config:clear ===
  "%PHP_BIN%" artisan config:clear
  echo === tests ===
  "%PHP_BIN%" artisan test --without-tty
) > test-output.txt 2>&1
echo === finished === >> test-output.txt
