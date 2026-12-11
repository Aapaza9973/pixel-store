# Worker de cola permanente para Windows (desarrollo local).
#
# Uso:
#   powershell -NoProfile -ExecutionPolicy Bypass -File scripts\worker.ps1
#
# Arranca `queue:work` sobre la conexión `database` y, si el proceso termina
# (fin de --max-time, error o cierre de la terminal), lo vuelve a levantar a
# los 5 segundos. La salida queda en storage\logs\worker.log.

$ErrorActionPreference = 'Stop'

# La raíz del proyecto es la carpeta padre de este script.
$raiz = Split-Path -Parent $PSScriptRoot
Set-Location $raiz

$log = Join-Path $raiz 'storage\logs\worker.log'
Write-Host "Worker de cola en $raiz"
Write-Host "Salida: $log (Ctrl+C para detener)"

while ($true) {
    php artisan queue:work database --sleep=1 --tries=3 --timeout=120 --max-time=3600 2>&1 |
        Tee-Object -FilePath $log -Append

    Write-Host "El worker terminó (código $LASTEXITCODE). Reinicio en 5 s."
    Start-Sleep -Seconds 5
}
