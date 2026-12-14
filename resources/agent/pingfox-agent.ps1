# Pingfox agent for Windows: reports CPU, memory, disks, network and top
# processes to Pingfox every 30 seconds. Works on Windows PowerShell 5.1+.
#
#   Install (PowerShell as Administrator):
#     $env:PINGFOX_URL='https://PINGFOX'; $env:PINGFOX_TOKEN='pfx_...'; irm https://PINGFOX/agent/pingfox-agent.ps1 | iex
#   Uninstall (as Administrator):
#     $env:PINGFOX_ACTION='uninstall'; irm https://PINGFOX/agent/pingfox-agent.ps1 | iex
#   Run in the foreground (no install, no admin):
#     $env:PINGFOX_URL='...'; $env:PINGFOX_TOKEN='...'; powershell -ExecutionPolicy Bypass -File pingfox-agent.ps1 run

$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.ServicePointManager]::SecurityProtocol -bor [Net.SecurityProtocolType]::Tls12

$PingfoxVersion = '1.0'
$PingfoxDir = Join-Path $env:ProgramData 'PingfoxAgent'
$PingfoxScript = Join-Path $PingfoxDir 'pingfox-agent.ps1'
$PingfoxConfig = Join-Path $PingfoxDir 'config.json'
$PingfoxTask = 'Pingfox Agent'

function Get-PingfoxConfig {
    if ($env:PINGFOX_URL -and $env:PINGFOX_TOKEN) {
        $interval = 30
        if ($env:PINGFOX_INTERVAL) { $interval = [int]$env:PINGFOX_INTERVAL }
        return [pscustomobject]@{ url = $env:PINGFOX_URL.TrimEnd('/'); token = $env:PINGFOX_TOKEN; interval = $interval }
    }
    if (Test-Path $PingfoxConfig) {
        return (Get-Content $PingfoxConfig -Raw | ConvertFrom-Json)
    }
    throw 'Set $env:PINGFOX_URL and $env:PINGFOX_TOKEN first.'
}

function Get-PingfoxReport {
    $os = Get-CimInstance Win32_OperatingSystem
    $cs = Get-CimInstance Win32_ComputerSystem
    $cpuInfo = @(Get-CimInstance Win32_Processor)
    $cores = [int]$cs.NumberOfLogicalProcessors
    if ($cores -lt 1) { $cores = 1 }

    # Class names are not localized, unlike performance counter paths.
    $cpu = [double](Get-CimInstance Win32_PerfFormattedData_PerfOS_Processor -Filter "Name='_Total'").PercentProcessorTime
    if ($cpu -gt 100) { $cpu = 100 }

    $memTotal = [int64]$os.TotalVisibleMemorySize * 1KB
    $memFree = [int64]$os.FreePhysicalMemory * 1KB

    $swapTotal = [int64]0
    $swapUsed = [int64]0
    foreach ($pf in @(Get-CimInstance Win32_PageFileUsage)) {
        $swapTotal += [int64]$pf.AllocatedBaseSize * 1MB
        $swapUsed += [int64]$pf.CurrentUsage * 1MB
    }

    $disks = @()
    foreach ($d in @(Get-CimInstance Win32_LogicalDisk -Filter 'DriveType=3')) {
        if ($d.Size -gt 0) {
            $disks += @{ mount = [string]$d.DeviceID; total = [int64]$d.Size; used = [int64]($d.Size - $d.FreeSpace) }
        }
    }

    $rx = [int64]0
    $tx = [int64]0
    foreach ($n in @(Get-CimInstance Win32_PerfRawData_Tcpip_NetworkInterface)) {
        $rx += [int64]$n.BytesReceivedPersec
        $tx += [int64]$n.BytesSentPersec
    }

    $processes = @()
    $top = Get-CimInstance Win32_PerfFormattedData_PerfProc_Process |
        Where-Object { $_.Name -ne '_Total' -and $_.Name -ne 'Idle' } |
        Sort-Object PercentProcessorTime -Descending |
        Select-Object -First 5
    foreach ($p in @($top)) {
        $processes += @{
            name = ($p.Name -replace '#\d+$', '')
            cpu = [math]::Round($p.PercentProcessorTime / $cores, 1)
            mem = [math]::Round(([double]$p.WorkingSetPrivate / [math]::Max($memTotal, 1)) * 100, 1)
        }
    }

    $model = 'Windows'
    if ($cpuInfo.Count -gt 0) { $model = ([string]$cpuInfo[0].Name).Trim() }

    return @{
        agent = "pingfox-agent/$PingfoxVersion windows"
        hostname = $env:COMPUTERNAME
        os = ([string]$os.Caption).Trim()
        kernel = [string]$os.Version
        arch = [string]$env:PROCESSOR_ARCHITECTURE
        uptime = [int64]((Get-Date) - $os.LastBootUpTime).TotalSeconds
        cpu = @{ percent = [math]::Round($cpu, 1); cores = $cores; model = $model }
        memory = @{ total = $memTotal; used = ($memTotal - $memFree); swap_total = $swapTotal; swap_used = $swapUsed }
        disks = $disks
        network = @{ rx_bytes = $rx; tx_bytes = $tx }
        processes = $processes
    }
}

function Send-PingfoxReport($config) {
    $json = Get-PingfoxReport | ConvertTo-Json -Depth 5 -Compress
    $headers = @{ Authorization = "Bearer $($config.token)"; Accept = 'application/json' }
    $uri = "$($config.url.TrimEnd('/'))/api/agent/report"
    Invoke-RestMethod -Method Post -Uri $uri -Headers $headers -ContentType 'application/json; charset=utf-8' `
        -Body ([Text.Encoding]::UTF8.GetBytes($json)) -TimeoutSec 15 -UseBasicParsing | Out-Null
}

function Start-PingfoxLoop {
    $config = Get-PingfoxConfig
    while ($true) {
        try { Send-PingfoxReport $config } catch { Write-Warning "pingfox-agent: $($_.Exception.Message)" }
        Start-Sleep -Seconds ([int]$config.interval)
    }
}

function Assert-PingfoxAdmin {
    $identity = [Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()
    if (-not $identity.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
        throw 'Run PowerShell as Administrator.'
    }
}

function Install-PingfoxAgent {
    Assert-PingfoxAdmin
    $config = Get-PingfoxConfig

    New-Item -ItemType Directory -Force -Path $PingfoxDir | Out-Null
    Invoke-WebRequest -Uri "$($config.url)/agent/pingfox-agent.ps1" -OutFile $PingfoxScript -UseBasicParsing
    @{ url = $config.url; token = $config.token; interval = [int]$config.interval } | ConvertTo-Json | Set-Content -Path $PingfoxConfig -Encoding UTF8

    # Only SYSTEM and Administrators can read the token (SIDs: not localized).
    icacls $PingfoxDir /inheritance:r /grant:r '*S-1-5-18:(OI)(CI)F' '*S-1-5-32-544:(OI)(CI)F' | Out-Null

    Write-Host 'Sending a first report...'
    Send-PingfoxReport $config

    $action = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$PingfoxScript`" run"
    $trigger = New-ScheduledTaskTrigger -AtStartup
    $settings = New-ScheduledTaskSettingsSet -ExecutionTimeLimit ([TimeSpan]::Zero) -RestartCount 999 -RestartInterval (New-TimeSpan -Minutes 1) -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
    $principal = New-ScheduledTaskPrincipal -UserId 'S-1-5-18' -LogonType ServiceAccount -RunLevel Highest
    Register-ScheduledTask -TaskName $PingfoxTask -Action $action -Trigger $trigger -Settings $settings -Principal $principal -Force | Out-Null
    Start-ScheduledTask -TaskName $PingfoxTask

    Write-Host 'Pingfox agent installed and running.' -ForegroundColor Green
}

function Uninstall-PingfoxAgent {
    Assert-PingfoxAdmin
    if (Get-ScheduledTask -TaskName $PingfoxTask -ErrorAction SilentlyContinue) {
        Stop-ScheduledTask -TaskName $PingfoxTask -ErrorAction SilentlyContinue
        Unregister-ScheduledTask -TaskName $PingfoxTask -Confirm:$false
    }
    if (Test-Path $PingfoxDir) { Remove-Item $PingfoxDir -Recurse -Force }
    Write-Host 'Pingfox agent removed.' -ForegroundColor Green
}

$PingfoxMode = 'install'
if ($args.Count -gt 0) { $PingfoxMode = [string]$args[0] }
elseif ($env:PINGFOX_ACTION) { $PingfoxMode = $env:PINGFOX_ACTION }

switch ($PingfoxMode) {
    'install' { Install-PingfoxAgent }
    'run' { Start-PingfoxLoop }
    'once' { Send-PingfoxReport (Get-PingfoxConfig); Write-Host 'Report sent.' }
    'report' { Get-PingfoxReport | ConvertTo-Json -Depth 5 }
    'uninstall' { Uninstall-PingfoxAgent }
    default { throw "Unknown mode: $PingfoxMode (install, run, once, report, uninstall)" }
}
