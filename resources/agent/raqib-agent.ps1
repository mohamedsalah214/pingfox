# Raqib agent for Windows: reports CPU, memory, disks, network and top
# processes to Raqib every 30 seconds. Works on Windows PowerShell 5.1+.
#
#   Install (PowerShell as Administrator):
#     $env:RAQIB_URL='https://RAQIB'; $env:RAQIB_TOKEN='rqb_...'; irm https://RAQIB/agent/raqib-agent.ps1 | iex
#   Uninstall (as Administrator):
#     $env:RAQIB_ACTION='uninstall'; irm https://RAQIB/agent/raqib-agent.ps1 | iex
#   Run in the foreground (no install, no admin):
#     $env:RAQIB_URL='...'; $env:RAQIB_TOKEN='...'; powershell -ExecutionPolicy Bypass -File raqib-agent.ps1 run

$ErrorActionPreference = 'Stop'
[Net.ServicePointManager]::SecurityProtocol = [Net.ServicePointManager]::SecurityProtocol -bor [Net.SecurityProtocolType]::Tls12

$RaqibVersion = '1.0'
$RaqibDir = Join-Path $env:ProgramData 'RaqibAgent'
$RaqibScript = Join-Path $RaqibDir 'raqib-agent.ps1'
$RaqibConfig = Join-Path $RaqibDir 'config.json'
$RaqibTask = 'Raqib Agent'

function Get-RaqibConfig {
    if ($env:RAQIB_URL -and $env:RAQIB_TOKEN) {
        $interval = 30
        if ($env:RAQIB_INTERVAL) { $interval = [int]$env:RAQIB_INTERVAL }
        return [pscustomobject]@{ url = $env:RAQIB_URL.TrimEnd('/'); token = $env:RAQIB_TOKEN; interval = $interval }
    }
    if (Test-Path $RaqibConfig) {
        return (Get-Content $RaqibConfig -Raw | ConvertFrom-Json)
    }
    throw 'Set $env:RAQIB_URL and $env:RAQIB_TOKEN first.'
}

function Get-RaqibReport {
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
        agent = "raqib-agent/$RaqibVersion windows"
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

function Send-RaqibReport($config) {
    $json = Get-RaqibReport | ConvertTo-Json -Depth 5 -Compress
    $headers = @{ Authorization = "Bearer $($config.token)"; Accept = 'application/json' }
    $uri = "$($config.url.TrimEnd('/'))/api/agent/report"
    Invoke-RestMethod -Method Post -Uri $uri -Headers $headers -ContentType 'application/json; charset=utf-8' `
        -Body ([Text.Encoding]::UTF8.GetBytes($json)) -TimeoutSec 15 -UseBasicParsing | Out-Null
}

function Start-RaqibLoop {
    $config = Get-RaqibConfig
    while ($true) {
        try { Send-RaqibReport $config } catch { Write-Warning "raqib-agent: $($_.Exception.Message)" }
        Start-Sleep -Seconds ([int]$config.interval)
    }
}

function Assert-RaqibAdmin {
    $identity = [Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()
    if (-not $identity.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
        throw 'Run PowerShell as Administrator.'
    }
}

function Install-RaqibAgent {
    Assert-RaqibAdmin
    $config = Get-RaqibConfig

    New-Item -ItemType Directory -Force -Path $RaqibDir | Out-Null
    Invoke-WebRequest -Uri "$($config.url)/agent/raqib-agent.ps1" -OutFile $RaqibScript -UseBasicParsing
    @{ url = $config.url; token = $config.token; interval = [int]$config.interval } | ConvertTo-Json | Set-Content -Path $RaqibConfig -Encoding UTF8

    # Only SYSTEM and Administrators can read the token (SIDs: not localized).
    icacls $RaqibDir /inheritance:r /grant:r '*S-1-5-18:(OI)(CI)F' '*S-1-5-32-544:(OI)(CI)F' | Out-Null

    Write-Host 'Sending a first report...'
    Send-RaqibReport $config

    $action = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$RaqibScript`" run"
    $trigger = New-ScheduledTaskTrigger -AtStartup
    $settings = New-ScheduledTaskSettingsSet -ExecutionTimeLimit ([TimeSpan]::Zero) -RestartCount 999 -RestartInterval (New-TimeSpan -Minutes 1) -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
    $principal = New-ScheduledTaskPrincipal -UserId 'S-1-5-18' -LogonType ServiceAccount -RunLevel Highest
    Register-ScheduledTask -TaskName $RaqibTask -Action $action -Trigger $trigger -Settings $settings -Principal $principal -Force | Out-Null
    Start-ScheduledTask -TaskName $RaqibTask

    Write-Host 'Raqib agent installed and running.' -ForegroundColor Green
}

function Uninstall-RaqibAgent {
    Assert-RaqibAdmin
    if (Get-ScheduledTask -TaskName $RaqibTask -ErrorAction SilentlyContinue) {
        Stop-ScheduledTask -TaskName $RaqibTask -ErrorAction SilentlyContinue
        Unregister-ScheduledTask -TaskName $RaqibTask -Confirm:$false
    }
    if (Test-Path $RaqibDir) { Remove-Item $RaqibDir -Recurse -Force }
    Write-Host 'Raqib agent removed.' -ForegroundColor Green
}

$RaqibMode = 'install'
if ($args.Count -gt 0) { $RaqibMode = [string]$args[0] }
elseif ($env:RAQIB_ACTION) { $RaqibMode = $env:RAQIB_ACTION }

switch ($RaqibMode) {
    'install' { Install-RaqibAgent }
    'run' { Start-RaqibLoop }
    'once' { Send-RaqibReport (Get-RaqibConfig); Write-Host 'Report sent.' }
    'report' { Get-RaqibReport | ConvertTo-Json -Depth 5 }
    'uninstall' { Uninstall-RaqibAgent }
    default { throw "Unknown mode: $RaqibMode (install, run, once, report, uninstall)" }
}
