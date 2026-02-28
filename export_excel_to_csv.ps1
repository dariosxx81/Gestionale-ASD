
# ============================================================
# export_excel_to_csv.ps1
# Esporta i fogli Excel del Libro Cassa in file CSV
# per l'import nel database gestionale ASD
# ============================================================

$ErrorActionPreference = "Stop"

$excel = New-Object -ComObject Excel.Application
$excel.Visible = $false
$excel.DisplayAlerts = $false

$baseDir = "C:\Lavoro\Workspaces\Gestionale Contabilita CRM\gestionale-asd\uploads"
New-Item -ItemType Directory -Force -Path $baseDir | Out-Null

function ExportFoglio($sh, $outFile) {
    $used = $sh.UsedRange
    $rows = $used.Rows.Count
    $cols = $used.Columns.Count
    $lines = [System.Collections.Generic.List[string]]::new()

    for ($r = 1; $r -le $rows; $r++) {
        $cells = [System.Collections.Generic.List[string]]::new()
        $allEmpty = $true
        for ($c = 1; $c -le $cols; $c++) {
            $cell = $used.Cells(1, 1).Offset($r - 1, $c - 1)
            $val = $cell.Text
            if ($val -ne "") { $allEmpty = $false }
            if ($val -match '[;"\r\n]') { $val = '"' + $val.Replace('"', '""') + '"' }
            $cells.Add($val)
        }
        if (-not $allEmpty) { $lines.Add($cells -join ";") }
    }
    [System.IO.File]::WriteAllLines($outFile, $lines, [System.Text.Encoding]::UTF8)
    Write-Host "    -> $($lines.Count) righe"
}

# ---- LIBRO CASSA ----
Write-Host "=== Libro cassa ASD 2026.xlsx ==="
$wb1 = $excel.Workbooks.Open("C:\Lavoro\Workspaces\Gestionale Contabilita CRM\Doc\Libro cassa ASD 2026.xlsx")
Write-Host "  Foglio LIBRO CASSA 2026..."
ExportFoglio $wb1.Sheets("LIBRO CASSA 2026") "$baseDir\libro_cassa_2026.csv"
Write-Host "  Foglio LIBRO CASSA 2025..."
ExportFoglio $wb1.Sheets("LIBRO CASSA 2025") "$baseDir\libro_cassa_2025.csv"
$wb1.Close($false)

# ---- ESTRATTO CONTO ----
Write-Host ""
Write-Host "=== Estratto Conto CAI ==="
$wb2 = $excel.Workbooks.Open("C:\Lavoro\Workspaces\Gestionale Contabilita CRM\Doc\Lista Movimenti Estratto Conto_CAI_20260209112416.xlsx")
$sh2 = $wb2.Sheets(1)
Write-Host "  Foglio: $($sh2.Name)"
ExportFoglio $sh2 "$baseDir\estratto_conto_2026.csv"
$wb2.Close($false)

$excel.Quit()
[System.Runtime.Interopservices.Marshal]::ReleaseComObject($excel) | Out-Null

Write-Host ""
Write-Host "=== EXPORT COMPLETATO ==="
Get-ChildItem $baseDir -Filter "*.csv" | Select-Object Name, @{N = 'KB'; E = { [math]::Round($_.Length / 1KB, 1) } }
