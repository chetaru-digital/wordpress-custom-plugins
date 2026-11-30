# Runs every security + compatibility check for the plugins in this repo.
#   powershell -File qa\run.ps1            -> all plugins
#   powershell -File qa\run.ps1 ct-foo     -> custom checks for one plugin (PHPCS still runs on all)
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
if (-not (Test-Path vendor)) { composer install --no-interaction --quiet }
php checks.php @args;          $checks = $LASTEXITCODE
php tests/runtime-tests.php;   $tests  = $LASTEXITCODE
php vendor/bin/phpcs --standard=phpcs.xml --report=emacs -q; $phpcs = $LASTEXITCODE
Write-Host ""
Write-Host ("checks.php: " + $(if ($checks) {'FAIL'} else {'PASS'}) + "   runtime tests: " + $(if ($tests) {'FAIL'} else {'PASS'}) + "   phpcs: " + $(if ($phpcs) {'FAIL'} else {'PASS'}))
exit ($checks -bor $tests -bor $phpcs)
