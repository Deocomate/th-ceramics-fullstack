# One-time setup so that deploy.ps1 connects without a password.
# Creates a dedicated SSH key, installs its public half on the server (ssh asks for
# the password this one time) and writes the "th-demo" alias to ~/.ssh/config.
param(
    [Parameter(Mandatory = $true)][string]$User,
    [string]$HostName = 'demo.thceramics.vn',
    [string]$Alias = 'th-demo'
)

$ErrorActionPreference = 'Stop'
$sshDir = Join-Path $HOME '.ssh'
$key = Join-Path $sshDir 'th_demo_deploy'
$config = Join-Path $sshDir 'config'
New-Item -ItemType Directory -Force $sshDir | Out-Null

if (-not (Test-Path $key)) {
    # No passphrase, so the deploy can run unattended. The private key stays on this machine.
    ssh-keygen -q -t ed25519 -N '""' -C 'th-demo-deploy' -f $key
    if ($LASTEXITCODE -ne 0) { throw 'ssh-keygen failed.' }
}

$public = (Get-Content "$key.pub" -Raw).Trim()
Write-Host "Installing the public key on $HostName. Enter the server password when asked."
ssh "$User@$HostName" "umask 077; mkdir -p ~/.ssh && { grep -qxF '$public' ~/.ssh/authorized_keys 2>/dev/null || printf '\n%s\n' '$public' >> ~/.ssh/authorized_keys; }"
if ($LASTEXITCODE -ne 0) { throw 'Could not install the public key.' }

if (-not ((Test-Path $config) -and (Select-String -Path $config -Pattern "^\s*Host\s+$Alias\s*$" -Quiet))) {
    Add-Content -Path $config -Encoding ascii -Value @"

Host $Alias
    HostName $HostName
    User $User
    IdentityFile ~/.ssh/th_demo_deploy
    IdentitiesOnly yes
"@
}

ssh -o BatchMode=yes $Alias true
if ($LASTEXITCODE -ne 0) { throw "The key was installed but the server still refuses it. Check the permissions of ~/.ssh on the server." }
Write-Host "Done. .\scripts\deploy.ps1 now runs without a password." -ForegroundColor Green
