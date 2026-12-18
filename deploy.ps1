# LifeLine - deploy to InfinityFree over FTP
# Run:  powershell -ExecutionPolicy Bypass -File "$HOME\Desktop\LifeLine Blood Donor App\deploy.ps1"

$ErrorActionPreference = 'Stop'

$FtpHost   = 'ftpupload.net'
$FtpUser   = 'if0_43723227'
$RemoteDir = '/htdocs'
$LocalDir  = Join-Path $PSScriptRoot 'lifeline'
$Files     = @('index.html', 'style.css', 'script.js', 'config.php', 'config.local.php', 'submit.php', 'setup.php')

Write-Host "`n=== LifeLine deploy to InfinityFree ===`n" -ForegroundColor Cyan
Write-Host "FTP password = your InfinityFree hosting account password"
Write-Host "(Dashboard -> your account -> 'FTP Details' / 'Account Details', same as the MySQL password)`n"
$PlainPass = (Read-Host "Paste FTP password (Ctrl+V or right-click), then Enter").Trim()
$Cred = New-Object System.Net.NetworkCredential($FtpUser, $PlainPass)
Clear-Host
Write-Host "`n=== LifeLine deploy to InfinityFree ===`n" -ForegroundColor Cyan
Write-Host "Password received: $($PlainPass.Length) characters (hidden from screen)"

$SiteUrl = Read-Host "Enter your website address (e.g. lifeline-blood.infinityfreeapp.com)"
$SiteUrl = $SiteUrl.Trim().TrimEnd('/')
if ($SiteUrl -notmatch '^https?://') { $SiteUrl = "http://$SiteUrl" }

function Invoke-Ftp([string]$Path, [string]$Method) {
    $req = [System.Net.FtpWebRequest]::Create("ftp://$FtpHost$RemoteDir/$Path")
    $req.Credentials = $Cred
    $req.Method      = $Method
    $req.UseBinary   = $true
    $req.UsePassive  = $true
    $req.KeepAlive   = $false
    return $req
}

function Send-File([string]$Name) {
    $bytes = [System.IO.File]::ReadAllBytes((Join-Path $LocalDir $Name))
    $req = Invoke-Ftp $Name ([System.Net.WebRequestMethods+Ftp]::UploadFile)
    $req.ContentLength = $bytes.Length
    $stream = $req.GetRequestStream()
    $stream.Write($bytes, 0, $bytes.Length)
    $stream.Close()
    $req.GetResponse().Close()
}

function Remove-RemoteFile([string]$Name) {
    try {
        (Invoke-Ftp $Name ([System.Net.WebRequestMethods+Ftp]::DeleteFile)).GetResponse().Close()
        return $true
    } catch { return $false }
}

# 1. Check config.php has a real password
if (-not (Test-Path (Join-Path $LocalDir 'config.local.php'))) {
    Write-Host "lifeline\config.local.php is missing. Copy config.local.example.php to config.local.php and fill it in." -ForegroundColor Red
    exit 1
}

# 2. Remove InfinityFree's default page
if (Remove-RemoteFile 'index2.html') { Write-Host "Removed default index2.html" }

# 3. Upload files
foreach ($f in $Files) {
    Write-Host -NoNewline "Uploading $f ... "
    try { Send-File $f; Write-Host "OK" -ForegroundColor Green }
    catch { Write-Host "FAILED: $($_.Exception.Message)" -ForegroundColor Red; exit 1 }
}

# 4. Create the database table via the one-time setup page
Write-Host "`nOpening $SiteUrl/setup.php in your browser to create the database table..." -ForegroundColor Cyan
Start-Process "$SiteUrl/setup.php"
Read-Host "When the page shows a green tick, press Enter (if it shows an error, read it, then press Enter)"

# 5. Delete setup.php from the server
if (Remove-RemoteFile 'setup.php') { Write-Host "Removed setup.php from the server" -ForegroundColor Green }
else { Write-Host "Could not delete setup.php - delete it in File Manager." -ForegroundColor Yellow }

# 6. Open the live site
Write-Host "`nDone! Opening your live site: $SiteUrl" -ForegroundColor Cyan
Start-Process $SiteUrl
