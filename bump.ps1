# Bump the code version (version.md) : timestamp of now, YYYY-MM-DD_HH-mm
# Run it before committing. The content stamp (articles/build.md) is handled by the builder.
$ErrorActionPreference = "Stop"

$version = [DateTime]::Now.ToString("yyyy-MM-dd_HH-mm", [Globalization.CultureInfo]::InvariantCulture)
[IO.File]::WriteAllText("$PSScriptRoot\version.md", "$version`n")

Write-Host "code version $version"
Read-Host "press Enter to close" | Out-Null
