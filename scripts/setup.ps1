# ============================================================
#  Residential Association Management System - Auto Setup
# ============================================================
#  This script checks and starts everything automatically:
#    1. Apache (XAMPP)
#    2. MySQL  (XAMPP)
#    3. Database creation, migration & seeding
#    4. Composer dependencies
#    5. Laravel backend server
#    6. Frontend (opens in browser)
# ============================================================

param(
    [switch]$SkipBrowser,
    [int]$BackendPort = 8000,
    [int]$FrontendPort = 5500
)

# ── Colors & helpers ──────────────────────────────────────────
function Write-Step   { param($msg) Write-Host "`n>> $msg" -ForegroundColor Cyan }
function Write-OK     { param($msg) Write-Host "   [OK] $msg" -ForegroundColor Green }
function Write-Warn   { param($msg) Write-Host "   [WARN] $msg" -ForegroundColor Yellow }
function Write-Fail   { param($msg) Write-Host "   [FAIL] $msg" -ForegroundColor Red }
function Write-Info   { param($msg) Write-Host "   $msg" -ForegroundColor Gray }

$SCRIPT_DIR = Split-Path -Parent $MyInvocation.MyCommand.Path
$ROOT       = Split-Path -Parent $SCRIPT_DIR
$API_DIR    = Join-Path $ROOT "Api"
$FRONT_DIR  = Join-Path $ROOT "Front"
$XAMPP     = "C:\xampp"
$PHP       = Join-Path $XAMPP "php\php.exe"
$MYSQL     = Join-Path $XAMPP "mysql\bin\mysql.exe"
$APACHE_CTL = Join-Path $XAMPP "apache\bin\httpd.exe"
$XAMPP_CTL  = Join-Path $XAMPP "xampp_control.exe"

$DB_HOST = "127.0.0.1"
$DB_PORT = 3306
$DB_NAME = "residential_management"
$DB_USER = "root"
$DB_PASS = ""

$allGood = $true
$backendPID  = $null
$frontendPID = $null

Write-Host ""
Write-Host "============================================================" -ForegroundColor Magenta
Write-Host "  Residential Association Management - Auto Setup" -ForegroundColor Magenta
Write-Host "============================================================" -ForegroundColor Magenta

# ═══════════════════════════════════════════════════════════════
#  1. CHECK PHP
# ═══════════════════════════════════════════════════════════════
Write-Step "Checking PHP..."
if (Test-Path $PHP) {
    $phpVersion = (& $PHP -r "echo PHP_VERSION;" 2>$null) | Select-Object -Last 1
    Write-OK "PHP $phpVersion found at $PHP"
} else {
    # Try system PATH
    $phpCmd = Get-Command php -ErrorAction SilentlyContinue
    if ($phpCmd) {
        $PHP = $phpCmd.Source
        $phpVersion = & $PHP -r "echo PHP_VERSION;" 2>$null
        Write-OK "PHP $phpVersion found at $PHP"
    } else {
        Write-Fail "PHP not found! Install XAMPP or add PHP to PATH."
        $allGood = $false
    }
}

# ═══════════════════════════════════════════════════════════════
#  2. CHECK & START APACHE
# ═══════════════════════════════════════════════════════════════
Write-Step "Checking Apache..."
$apacheRunning = Get-Process -Name "httpd" -ErrorAction SilentlyContinue
if ($apacheRunning) {
    Write-OK "Apache is already running (PID: $($apacheRunning[0].Id))"
} else {
    Write-Warn "Apache is NOT running. Attempting to start..."
    if (Test-Path $APACHE_CTL) {
        try {
            Start-Process -FilePath $APACHE_CTL -ArgumentList "-k", "start" -WindowStyle Hidden
            Start-Sleep -Seconds 3
            $apacheRunning = Get-Process -Name "httpd" -ErrorAction SilentlyContinue
            if ($apacheRunning) {
                Write-OK "Apache started successfully (PID: $($apacheRunning[0].Id))"
            } else {
                Write-Warn "Could not verify Apache started. Trying XAMPP control..."
                if (Test-Path $XAMPP_CTL) {
                    Start-Process -FilePath $XAMPP_CTL
                    Write-Info "XAMPP Control Panel opened - please start Apache manually."
                }
            }
        } catch {
            Write-Fail "Failed to start Apache: $_"
            Write-Info "Open XAMPP Control Panel and start Apache manually."
            if (Test-Path $XAMPP_CTL) { Start-Process -FilePath $XAMPP_CTL }
        }
    } else {
        Write-Fail "Apache not found at $APACHE_CTL"
        Write-Info "Please start Apache from XAMPP Control Panel."
    }
}

# ═══════════════════════════════════════════════════════════════
#  3. CHECK & START MYSQL
# ═══════════════════════════════════════════════════════════════
Write-Step "Checking MySQL..."

function Test-MySQLConnection {
    try {
        $result = & $MYSQL -u $DB_USER -h $DB_HOST -P $DB_PORT --skip-column-names -e "SELECT 1;" 2>$null
        return ($result -match "1")
    } catch {
        return $false
    }
}

$mysqlRunning = Get-Process -Name "mysqld" -ErrorAction SilentlyContinue
if ($mysqlRunning) {
    Write-OK "MySQL process is running (PID: $($mysqlRunning[0].Id))"
} else {
    Write-Warn "MySQL is NOT running. Attempting to start..."
    $mysqldPath = Join-Path $XAMPP "mysql\bin\mysqld.exe"
    if (Test-Path $mysqldPath) {
        try {
            Start-Process -FilePath $mysqldPath -ArgumentList "--defaults-file=`"$XAMPP\mysql\bin\my.ini`"" -WindowStyle Hidden
            Start-Sleep -Seconds 4
            $mysqlRunning = Get-Process -Name "mysqld" -ErrorAction SilentlyContinue
            if ($mysqlRunning) {
                Write-OK "MySQL started successfully"
            } else {
                Write-Warn "Could not verify MySQL started."
                if (Test-Path $XAMPP_CTL) {
                    Start-Process -FilePath $XAMPP_CTL
                    Write-Info "XAMPP Control Panel opened - please start MySQL manually."
                }
            }
        } catch {
            Write-Fail "Failed to start MySQL: $_"
        }
    } else {
        Write-Fail "mysqld not found. Please start MySQL from XAMPP."
    }
}

# Verify MySQL connection
Start-Sleep -Seconds 1
if (Test-Path $MYSQL) {
    if (Test-MySQLConnection) {
        Write-OK "MySQL connection verified (root@${DB_HOST}:${DB_PORT})"
    } else {
        Write-Fail "Cannot connect to MySQL. Ensure it's running."
        $allGood = $false
    }
} else {
    Write-Fail "MySQL client not found at $MYSQL"
    $allGood = $false
}

# ═══════════════════════════════════════════════════════════════
#  4. CHECK & CREATE DATABASE
# ═══════════════════════════════════════════════════════════════
Write-Step "Checking database '$DB_NAME'..."

if (Test-Path $MYSQL) {
    # Check if database exists
    $dbExists = & $MYSQL -u $DB_USER -h $DB_HOST -P $DB_PORT --skip-column-names -e "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME='$DB_NAME';" 2>$null
    
    if ($dbExists -match $DB_NAME) {
        Write-OK "Database '$DB_NAME' exists"
        
        # Check if tables exist
        $tableCount = & $MYSQL -u $DB_USER -h $DB_HOST -P $DB_PORT --skip-column-names -e "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA='$DB_NAME';" 2>$null
        $tableCount = [int]($tableCount -replace '\s','')
        
        if ($tableCount -gt 0) {
            Write-OK "Database has $tableCount tables"
            
            # Check if users table has data (means it's seeded)
            $userCount = & $MYSQL -u $DB_USER -h $DB_HOST -P $DB_PORT --skip-column-names -D $DB_NAME -e "SELECT COUNT(*) FROM users;" 2>$null
            $userCount = [int]($userCount -replace '\s','')
            
            if ($userCount -gt 0) {
                Write-OK "Database is seeded ($userCount users found)"
            } else {
                Write-Warn "Tables exist but no data found. Running seeder..."
                Push-Location $API_DIR
                & $PHP artisan db:seed --force 2>&1 | ForEach-Object { Write-Info $_ }
                Pop-Location
                Write-OK "Database seeded"
            }
        } else {
            Write-Warn "Database is empty (no tables). Running migrations & seeder..."
            Push-Location $API_DIR
            & $PHP artisan migrate --force 2>&1 | ForEach-Object { Write-Info $_ }
            & $PHP artisan db:seed --force 2>&1 | ForEach-Object { Write-Info $_ }
            Pop-Location
            Write-OK "Migrations and seeding complete"
        }
    } else {
        Write-Warn "Database '$DB_NAME' does not exist. Creating..."
        & $MYSQL -u $DB_USER -h $DB_HOST -P $DB_PORT -e "CREATE DATABASE ``$DB_NAME`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" 2>&1 | ForEach-Object { Write-Info $_ }
        Write-OK "Database created"
        
        Write-Info "Running migrations..."
        Push-Location $API_DIR
        & $PHP artisan migrate --force 2>&1 | ForEach-Object { Write-Info $_ }
        Write-Info "Running seeder..."
        & $PHP artisan db:seed --force 2>&1 | ForEach-Object { Write-Info $_ }
        Pop-Location
        Write-OK "Migrations and seeding complete"
    }
}

# ═══════════════════════════════════════════════════════════════
#  5. CHECK COMPOSER DEPENDENCIES
# ═══════════════════════════════════════════════════════════════
Write-Step "Checking Composer dependencies..."
$vendorDir = Join-Path $API_DIR "vendor"
if (Test-Path $vendorDir) {
    Write-OK "vendor/ directory exists"
} else {
    Write-Warn "vendor/ not found. Running composer install..."
    Push-Location $API_DIR
    composer install --no-interaction --prefer-dist 2>&1 | ForEach-Object { Write-Info $_ }
    Pop-Location
    Write-OK "Composer dependencies installed"
}

# ═══════════════════════════════════════════════════════════════
#  6. CHECK .ENV & APP KEY
# ═══════════════════════════════════════════════════════════════
Write-Step "Checking .env configuration..."
$envFile = Join-Path $API_DIR ".env"
if (Test-Path $envFile) {
    $envContent = Get-Content $envFile -Raw
    if ($envContent -match "APP_KEY=base64:") {
        Write-OK ".env exists with APP_KEY set"
    } else {
        Write-Warn "APP_KEY not set. Generating..."
        Push-Location $API_DIR
        & $PHP artisan key:generate --force 2>&1 | ForEach-Object { Write-Info $_ }
        Pop-Location
        Write-OK "APP_KEY generated"
    }
} else {
    Write-Warn ".env not found. Copying from .env.example..."
    $envExample = Join-Path $API_DIR ".env.example"
    if (Test-Path $envExample) {
        Copy-Item $envExample $envFile
        Push-Location $API_DIR
        & $PHP artisan key:generate --force 2>&1 | ForEach-Object { Write-Info $_ }
        Pop-Location
        Write-OK ".env created and APP_KEY generated"
    } else {
        Write-Fail ".env.example not found!"
        $allGood = $false
    }
}

# ═══════════════════════════════════════════════════════════════
#  7. CHECK REQUIRED DIRECTORIES
# ═══════════════════════════════════════════════════════════════
Write-Step "Checking storage directories..."
$requiredDirs = @(
    "bootstrap\cache",
    "storage\framework\sessions",
    "storage\framework\views",
    "storage\framework\cache",
    "storage\logs"
)
foreach ($dir in $requiredDirs) {
    $fullPath = Join-Path $API_DIR $dir
    if (-not (Test-Path $fullPath)) {
        New-Item -ItemType Directory -Path $fullPath -Force | Out-Null
        Write-Info "Created $dir"
    }
}
Write-OK "All storage directories exist"

# ═══════════════════════════════════════════════════════════════
#  8. CHECK PHP EXTENSIONS
# ═══════════════════════════════════════════════════════════════
Write-Step "Checking PHP extensions..."
$requiredExts = @("pdo_mysql", "mbstring", "openssl", "curl", "fileinfo", "zip")
$missingExts = @()
foreach ($ext in $requiredExts) {
    $loaded = & $PHP -r "echo extension_loaded('$ext') ? 'yes' : 'no';" 2>&1 | Select-String -Pattern "^(yes|no)$" | ForEach-Object { $_.Matches[0].Value }
    if ($loaded -ne "yes") {
        $missingExts += $ext
    }
}
if ($missingExts.Count -eq 0) {
    Write-OK "All required PHP extensions loaded"
} else {
    Write-Fail "Missing PHP extensions: $($missingExts -join ', ')"
    Write-Info "Enable them in C:\xampp\php\php.ini and restart Apache"
    $allGood = $false
}

# ═══════════════════════════════════════════════════════════════
#  9. CLEAR & CACHE LARAVEL CONFIG
# ═══════════════════════════════════════════════════════════════
Write-Step "Optimizing Laravel..."
Push-Location $API_DIR
& $PHP artisan config:clear 2>$null | Out-Null
& $PHP artisan cache:clear 2>$null | Out-Null
& $PHP artisan route:clear 2>$null | Out-Null
Pop-Location
Write-OK "Cache cleared"

# ═══════════════════════════════════════════════════════════════
#  10. START BACKEND SERVER
# ═══════════════════════════════════════════════════════════════
Write-Step "Starting Laravel backend (port $BackendPort)..."

# Check if port is already in use
$portInUse = Get-NetTCPConnection -LocalPort $BackendPort -ErrorAction SilentlyContinue
if ($portInUse) {
    $existingPID = $portInUse[0].OwningProcess
    $proc = Get-Process -Id $existingPID -ErrorAction SilentlyContinue
    
    if ($proc -and $proc.ProcessName -eq "php") {
        Write-OK "Laravel server is already running (PID: $existingPID)"
    } elseif ($existingPID -eq 0) {
        # PID 0 = OS holding the port in TIME_WAIT, wait for it to release
        Write-Info "Port $BackendPort in TIME_WAIT state. Waiting..."
        Start-Sleep -Seconds 3
        $portInUse = Get-NetTCPConnection -LocalPort $BackendPort -ErrorAction SilentlyContinue
        if (-not $portInUse) {
            Write-Info "Port released."
        }
    } else {
        Write-Warn "Port $BackendPort in use by $($proc.ProcessName) (PID: $existingPID). Killing..."
        Stop-Process -Id $existingPID -Force -ErrorAction SilentlyContinue
        Start-Sleep -Seconds 2
    }
}

# Start server if port is free now
$portInUse = Get-NetTCPConnection -LocalPort $BackendPort -ErrorAction SilentlyContinue
$isOurServer = $false
if ($portInUse) {
    $pid2 = $portInUse[0].OwningProcess
    $proc2 = Get-Process -Id $pid2 -ErrorAction SilentlyContinue
    if ($proc2 -and $proc2.ProcessName -eq "php") { $isOurServer = $true }
}

if (-not $portInUse -or -not $isOurServer) {
    if (-not $portInUse) {
        $backendJob = Start-Process -FilePath $PHP -ArgumentList "artisan", "serve", "--host=127.0.0.1", "--port=$BackendPort" -WorkingDirectory $API_DIR -WindowStyle Minimized -PassThru
        $backendPID = $backendJob.Id
        Start-Sleep -Seconds 3
        
        $portCheck = Get-NetTCPConnection -LocalPort $BackendPort -ErrorAction SilentlyContinue
        if ($portCheck) {
            Write-OK "Backend running at http://127.0.0.1:$BackendPort (PID: $backendPID)"
        } else {
            Write-Fail "Backend failed to start. Check logs in Api/storage/logs/"
            $allGood = $false
        }
    } else {
        Write-Fail "Port $BackendPort is still occupied. Try a different port: .\setup.ps1 -BackendPort 8001"
        $allGood = $false
    }
}

# ═══════════════════════════════════════════════════════════════
#  11. START FRONTEND (Simple PHP Server or open files)
# ═══════════════════════════════════════════════════════════════
Write-Step "Starting Frontend (port $FrontendPort)..."

$frontPortInUse = Get-NetTCPConnection -LocalPort $FrontendPort -ErrorAction SilentlyContinue
if ($frontPortInUse) {
    $existingPID = $frontPortInUse[0].OwningProcess
    $proc = Get-Process -Id $existingPID -ErrorAction SilentlyContinue
    Write-Warn "Port $FrontendPort already in use by $($proc.ProcessName) (PID: $existingPID)"
    Write-OK "Frontend server is already running"
} else {
    # Use PHP built-in server for the frontend (serve from project root so /Front/... paths work)
    $frontendJob = Start-Process -FilePath $PHP -ArgumentList "-S", "127.0.0.1:$FrontendPort" -WorkingDirectory $ROOT -WindowStyle Minimized -PassThru
    $frontendPID = $frontendJob.Id
    Start-Sleep -Seconds 2
    
    $portCheck = Get-NetTCPConnection -LocalPort $FrontendPort -ErrorAction SilentlyContinue
    if ($portCheck) {
        Write-OK "Frontend running at http://127.0.0.1:$FrontendPort (PID: $frontendPID)"
    } else {
        Write-Fail "Frontend server failed to start"
    }
}

# ═══════════════════════════════════════════════════════════════
#  12. QUICK API HEALTH CHECK
# ═══════════════════════════════════════════════════════════════
Write-Step "Running API health check..."
try {
    Start-Sleep -Seconds 1
    $response = Invoke-RestMethod -Uri "http://127.0.0.1:$BackendPort/api/login" -Method POST -ContentType "application/json" -Body '{"email":"admin@residential.com","password":"password123"}' -TimeoutSec 10 -ErrorAction Stop
    if ($response.success -eq $true) {
        Write-OK "API is responding! Login endpoint works."
        Write-Info "Admin token: $($response.data.token.Substring(0, [Math]::Min(20, $response.data.token.Length)))..."
    } else {
        Write-Warn "API responded but login returned unexpected result"
    }
} catch {
    Write-Warn "API health check failed: $($_.Exception.Message)"
    Write-Info "The server may still be starting up. Try again in a few seconds."
}

# ═══════════════════════════════════════════════════════════════
#  13. OPEN BROWSER
# ═══════════════════════════════════════════════════════════════
if (-not $SkipBrowser) {
    Write-Step "Opening in browser..."
    Start-Process "http://127.0.0.1:$FrontendPort/Front/login.html"
    Start-Sleep -Milliseconds 500
    Start-Process "http://127.0.0.1:$BackendPort/api/documentation"
    Write-OK "Opened frontend & Swagger UI in browser"
}

# ═══════════════════════════════════════════════════════════════
#  SUMMARY
# ═══════════════════════════════════════════════════════════════
Write-Host ""
Write-Host "============================================================" -ForegroundColor Magenta
Write-Host "  SETUP COMPLETE" -ForegroundColor Magenta
Write-Host "============================================================" -ForegroundColor Magenta
Write-Host ""

$status = if ($allGood) { "ALL CHECKS PASSED" } else { "SOME CHECKS FAILED (see above)" }
$statusColor = if ($allGood) { "Green" } else { "Yellow" }
Write-Host "  Status: $status" -ForegroundColor $statusColor
Write-Host ""
Write-Host "  Frontend:    http://127.0.0.1:$FrontendPort" -ForegroundColor White
Write-Host "  Backend API: http://127.0.0.1:$BackendPort/api" -ForegroundColor White
Write-Host "  Swagger UI:  http://127.0.0.1:$BackendPort/api/documentation" -ForegroundColor White
Write-Host ""
Write-Host "  Admin Login:" -ForegroundColor White
Write-Host "    Email:    admin@residential.com" -ForegroundColor Gray
Write-Host "    Password: password123" -ForegroundColor Gray
Write-Host ""

if ($backendPID -or $frontendPID) {
    Write-Host "  Running Processes:" -ForegroundColor White
    if ($backendPID)  { Write-Host "    Backend PID:  $backendPID" -ForegroundColor Gray }
    if ($frontendPID) { Write-Host "    Frontend PID: $frontendPID" -ForegroundColor Gray }
    Write-Host ""
    Write-Host "  To stop servers: " -ForegroundColor Yellow -NoNewline
    Write-Host ".\stop.ps1" -ForegroundColor White
}
Write-Host ""
Write-Host "============================================================" -ForegroundColor Magenta
