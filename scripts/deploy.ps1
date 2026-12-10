# Deploys origin/main to the demo server over SSH. The server-side steps are in deploy.sh.
#   .\scripts\deploy.ps1            run the tests, then deploy
#   .\scripts\deploy.ps1 -DryRun    only show what would be deployed
#   .\scripts\deploy.ps1 -SkipTests
param(
    # SSH destination: an alias from ~/.ssh/config or user@host.
    [string]$Server = $(if ($env:TH_DEPLOY_SSH) { $env:TH_DEPLOY_SSH } else { 'th-demo' }),
    [string]$Path = '/home/demo.thceramics.vn/public_html',
    [switch]$SkipTests,
    [switch]$DryRun
)

$ErrorActionPreference = 'Stop'
Set-Location (Split-Path $PSScriptRoot -Parent)

function Stop-Deploy([string]$Message) {
    Write-Host "ERROR: $Message" -ForegroundColor Red
    exit 1
}

git fetch --quiet origin main
if ($LASTEXITCODE -ne 0) { Stop-Deploy 'git fetch failed.' }

$head = git rev-parse HEAD
$target = git rev-parse origin/main
if ($head -ne $target) { Stop-Deploy 'HEAD differs from origin/main. Push or pull first, so that what is tested is what is deployed.' }
if (git status --porcelain --untracked-files=no) { Stop-Deploy 'There are uncommitted changes. Commit or stash them first.' }

if (-not $SkipTests -and -not $DryRun) {
    php artisan test
    if ($LASTEXITCODE -ne 0) { Stop-Deploy 'Tests failed, nothing was deployed.' }
}

$flag = if ($DryRun) { '--dry-run' } else { '' }
$remote = "cd '$Path' && git fetch -q origin main && git show ${target}:scripts/deploy.sh | bash -s -- $target $flag"

ssh $Server $remote
if ($LASTEXITCODE -ne 0) { Stop-Deploy "Deploy did not finish (exit $LASTEXITCODE). Read the server output above." }
