@echo off
"C:\wamp64\bin\php\php8.3.28\php.exe" -d xdebug.mode=coverage "%~dp0..\tests\run.php" --coverage
