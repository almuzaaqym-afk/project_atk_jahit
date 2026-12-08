@echo off
REM Jalankan melalui Windows Task Scheduler setiap 5 menit.
REM Sesuaikan path PHP jika XAMPP tidak berada di C:\xampp.
"C:\xampp\php\php.exe" "%~dp0batalkan_cod_pickup.php" >> "%~dp0ranita-cron.log" 2>&1
