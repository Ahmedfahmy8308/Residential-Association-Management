# ============================================================
#  Stop all running servers
# ============================================================

Write-Host ""
Write-Host "Stopping servers..." -ForegroundColor Yellow

# Stop PHP servers (Laravel backend + Frontend)
$phpProcesses = Get-Process -Name "php" -ErrorAction SilentlyContinue
if ($phpProcesses) {
    foreach ($proc in $phpProcesses) {
        try {
            Stop-Process -Id $proc.Id -Force
            Write-Host "  Stopped PHP process (PID: $($proc.Id))" -ForegroundColor Green
        } catch {
            Write-Host "  Could not stop PID $($proc.Id): $_" -ForegroundColor Red
        }
    }
} else {
    Write-Host "  No PHP processes found" -ForegroundColor Gray
}

Write-Host ""
Write-Host "All servers stopped." -ForegroundColor Green
Write-Host ""
