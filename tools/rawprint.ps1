# rawprint.ps1 - send raw printer commands (TSPL / ZPL / CPCL / ESC-POS)
# straight to an installed Windows printer queue.
#
# The application normally uses PrintBridge.exe, but some machines enforce an
# application control policy that blocks unsigned helper executables. This
# script uses the Windows spooler API through PowerShell instead, so it keeps
# working without installing anything else.
#
# Usage:
#   powershell -NoProfile -ExecutionPolicy Bypass -File tools\rawprint.ps1 -List
#   powershell -NoProfile -ExecutionPolicy Bypass -File tools\rawprint.ps1 -Printer LABEL -Path job.bin -Job "Label"
#
# Output is always a single JSON object on stdout.

param(
    [string]$Printer = '',
    [string]$Path = '',
    [string]$Job = 'Laboratory POS',
    [switch]$List
)

$ErrorActionPreference = 'Stop'
Set-StrictMode -Version Latest

function Write-Json {
    param([System.Collections.IDictionary]$Payload)

    $parts = New-Object System.Collections.Generic.List[string]

    foreach ($key in $Payload.Keys) {
        $value = $Payload[$key]

        if ($value -is [bool]) {
            $encoded = $value.ToString().ToLowerInvariant()
        }
        elseif ($value -is [array]) {
            $items = New-Object System.Collections.Generic.List[string]
            foreach ($item in $value) {
                $items.Add((ConvertTo-Json ([string]$item) -Compress))
            }
            $encoded = '[' + ($items -join ',') + ']'
        }
        else {
            $encoded = ConvertTo-Json ([string]$value) -Compress
        }

        $parts.Add('"' + $key + '":' + $encoded)
    }

    Write-Output ('{' + ($parts -join ',') + '}')
}

if ($List) {
    $items = @()

    try {
        foreach ($installed in Get-CimInstance -ClassName Win32_Printer) {
            $name = ConvertTo-Json ([string]$installed.Name) -Compress
            $offline = if ($installed.WorkOffline) { 'true' } else { 'false' }
            $items += ('{"name":' + $name + ',"offline":' + $offline + '}')
        }
    }
    catch {
        Write-Json @{ ok = $false; error = $_.Exception.Message }
        exit 1
    }

    Write-Output ('{"ok":true,"printers":[' + ($items -join ',') + ']}')
    exit 0
}

if ([string]::IsNullOrWhiteSpace($Printer) -or [string]::IsNullOrWhiteSpace($Path)) {
    Write-Json @{ ok = $false; error = 'Both -Printer and -Path are required.' }
    exit 1
}

if (-not (Test-Path -LiteralPath $Path -PathType Leaf)) {
    Write-Json @{ ok = $false; error = ('Print job file not found: ' + $Path) }
    exit 1
}

try {
    $bytes = [System.IO.File]::ReadAllBytes($Path)
}
catch {
    Write-Json @{ ok = $false; error = $_.Exception.Message }
    exit 1
}

if ($bytes.Length -eq 0) {
    Write-Json @{ ok = $false; error = 'The print job is empty.' }
    exit 1
}

Add-Type -TypeDefinition @'
using System;
using System.Runtime.InteropServices;

public static class RawPrinterQueue
{
    [StructLayout(LayoutKind.Sequential, CharSet = CharSet.Unicode)]
    private class DOCINFOA
    {
        [MarshalAs(UnmanagedType.LPWStr)]
        public string pDocName;

        [MarshalAs(UnmanagedType.LPWStr)]
        public string pOutputFile;

        [MarshalAs(UnmanagedType.LPWStr)]
        public string pDataType;
    }

    [DllImport("winspool.drv", EntryPoint = "OpenPrinterW", SetLastError = true, CharSet = CharSet.Unicode)]
    private static extern bool OpenPrinter(string source, out IntPtr handle, IntPtr defaults);

    [DllImport("winspool.drv", EntryPoint = "ClosePrinter", SetLastError = true)]
    private static extern bool ClosePrinter(IntPtr handle);

    [DllImport("winspool.drv", EntryPoint = "StartDocPrinterW", SetLastError = true, CharSet = CharSet.Unicode)]
    private static extern bool StartDocPrinter(IntPtr handle, int level, [In, MarshalAs(UnmanagedType.LPStruct)] DOCINFOA info);

    [DllImport("winspool.drv", EntryPoint = "EndDocPrinter", SetLastError = true)]
    private static extern bool EndDocPrinter(IntPtr handle);

    [DllImport("winspool.drv", EntryPoint = "StartPagePrinter", SetLastError = true)]
    private static extern bool StartPagePrinter(IntPtr handle);

    [DllImport("winspool.drv", EntryPoint = "EndPagePrinter", SetLastError = true)]
    private static extern bool EndPagePrinter(IntPtr handle);

    [DllImport("winspool.drv", EntryPoint = "WritePrinter", SetLastError = true)]
    private static extern bool WritePrinter(IntPtr handle, IntPtr bytes, int count, out int written);

    public static void Send(string printerName, string jobName, byte[] payload)
    {
        IntPtr handle = IntPtr.Zero;

        try
        {
            if (!OpenPrinter(printerName, out handle, IntPtr.Zero))
            {
                throw new InvalidOperationException("Cannot open printer '" + printerName + "'. Check the name in Windows printers.");
            }

            DOCINFOA info = new DOCINFOA();
            info.pDocName = jobName;
            info.pDataType = "RAW";

            if (!StartDocPrinter(handle, 1, info))
            {
                throw new InvalidOperationException("Could not start a print job on '" + printerName + "'.");
            }

            try
            {
                if (!StartPagePrinter(handle))
                {
                    throw new InvalidOperationException("Could not start a print page on '" + printerName + "'.");
                }

                try
                {
                    IntPtr buffer = Marshal.AllocCoTaskMem(payload.Length);

                    try
                    {
                        Marshal.Copy(payload, 0, buffer, payload.Length);

                        int written;
                        if (!WritePrinter(handle, buffer, payload.Length, out written))
                        {
                            throw new InvalidOperationException("The printer driver rejected the job for '" + printerName + "'.");
                        }

                        if (written != payload.Length)
                        {
                            throw new InvalidOperationException("Only " + written + " of " + payload.Length + " bytes reached '" + printerName + "'.");
                        }
                    }
                    finally
                    {
                        Marshal.FreeCoTaskMem(buffer);
                    }
                }
                finally
                {
                    EndPagePrinter(handle);
                }
            }
            finally
            {
                EndDocPrinter(handle);
            }
        }
        finally
        {
            if (handle != IntPtr.Zero)
            {
                ClosePrinter(handle);
            }
        }
    }
}
'@

try {
    [RawPrinterQueue]::Send($Printer, $Job, $bytes)
    Write-Json @{ ok = $true; message = ('Sent ' + $bytes.Length + ' bytes to ' + $Printer + '.') }
    exit 0
}
catch {
    Write-Json @{ ok = $false; error = $_.Exception.Message }
    exit 1
}
