param([string]$BaseUrl = "http://127.0.0.1:8080")

$health = Invoke-RestMethod -Uri "$BaseUrl/health"
if ($health.status -ne "ok") { throw "Health check did not return ok" }

$home = Invoke-WebRequest -Uri "$BaseUrl/" -UseBasicParsing
if ($home.StatusCode -ne 200 -or $home.Content -notmatch "Inventory overview") {
    throw "Dashboard smoke test failed"
}

$missing = $null
try { Invoke-WebRequest -Uri "$BaseUrl/not-a-page" -UseBasicParsing -ErrorAction Stop } catch { $missing = $_.Exception.Response.StatusCode.value__ }
if ($missing -ne 404) { throw "Expected the missing route to return 404" }

Write-Host "Smoke tests passed for $BaseUrl"

