param(
    [string]$Message = "Atualizacao via Antigravity IDE",
    [switch]$SkipTests,
    [switch]$ForceHook
)

$ErrorActionPreference = "Continue"
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $root

Write-Host "=== M.A.V.I. Deploy Sync (Antigravity -> GitHub -> Render) ===" -ForegroundColor Cyan

# 1. Verificação de sintaxe PHP antes de qualquer push
$phpExe = if (Test-Path "C:\xampp\php\php.exe") { "C:\xampp\php\php.exe" } else { "php" }
$phpFiles = Get-ChildItem -Path $root -Recurse -Include *.php | Where-Object { $_.FullName -notmatch '\\lixeira\\' }
foreach ($f in $phpFiles) {
    & $phpExe -l $f.FullName | Out-Null
    if ($LASTEXITCODE -ne 0) {
        Write-Error "Erro de sintaxe PHP em $($f.FullName). Deploy cancelado."
        exit 1
    }
}
Write-Host "[OK] Lint PHP validado em $($phpFiles.Count) arquivos." -ForegroundColor Green

if (-not $SkipTests -and (Test-Path "$root\tests\test_groq_integration.php")) {
    & $phpExe "$root\tests\test_groq_integration.php"
    if ($LASTEXITCODE -ne 0) {
        Write-Error "Falha em tests/test_groq_integration.php. Deploy cancelado."
        exit 1
    }
}

# 2. Sincronização Git -> GitHub (dispara autoDeploy no Render)
if (-not (Test-Path "$root\.git")) {
    Write-Host "[AVISO] Repositório Git (.git) ainda não inicializado nesta pasta. Consulte DEPLOY_RENDER.md." -ForegroundColor Yellow
    exit 0
}

$remotes = git remote 2>$null
if (-not $remotes) {
    Write-Host "[AVISO] Nenhum repositório remoto (origin) configurado no Git. Consulte DEPLOY_RENDER.md." -ForegroundColor Yellow
    exit 0
}

# Garante que .env e lixeira nunca sejam enviados
$envTracked = git ls-files .env 2>$null
if ($envTracked) {
    git rm --cached .env 2>$null | Out-Null
}
git add -A
if ($LASTEXITCODE -ne 0) {
    Write-Error "Falha no git add. Deploy cancelado."
    exit 1
}

$status = git status --porcelain
if ([string]::IsNullOrWhiteSpace($status)) {
    Write-Host "[INFO] Nenhuma alteração pendente para commit." -ForegroundColor Gray
} else {
    git commit -m $Message
    if ($LASTEXITCODE -ne 0) {
        Write-Error "Falha no git commit. Deploy cancelado."
        exit 1
    }
    $branch = (git rev-parse --abbrev-ref HEAD).Trim()
    if ([string]::IsNullOrWhiteSpace($branch)) { $branch = "main" }
    git push origin $branch
    if ($LASTEXITCODE -ne 0) {
        Write-Error "Falha no git push para origin/$branch."
        exit 1
    }
    Write-Host "[OK] Alterações enviadas para origin/$branch. O Render iniciará o novo deploy Docker automaticamente." -ForegroundColor Green
}

# 3. Disparo opcional via Deploy Hook do Render (se configurado no .env)
if ($ForceHook -and (Test-Path "$root\.env")) {
    $hookLine = Get-Content "$root\.env" | Where-Object { $_ -match '^\s*RENDER_DEPLOY_HOOK_URL\s*=' } | Select-Object -First 1
    if ($hookLine) {
        $hookUrl = ($hookLine -split '=', 2)[1].Trim().Trim('"').Trim("'")
        if ($hookUrl -match '^https://api\.render\.com/deploy/') {
            Invoke-RestMethod -Uri $hookUrl -Method Post | Out-Null
            Write-Host "[OK] Render Deploy Hook acionado." -ForegroundColor Green
        }
    }
}
