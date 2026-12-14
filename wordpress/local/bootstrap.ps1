$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..\..')
if (-not (Test-Path .env)) { throw 'Crie .env a partir de .env.example e configure as senhas.' }
docker compose up -d --build
if ($LASTEXITCODE -ne 0) { throw 'Falha ao iniciar containers.' }
docker compose exec -T --user www-data wordpress sh /opt/varanda-local/install.sh
if ($LASTEXITCODE -ne 0) { throw 'Falha na instalação do WordPress. Confira a saída acima.' }
docker compose exec -T --user www-data wordpress wp eval-file /opt/varanda-local/smoke.php
if ($LASTEXITCODE -ne 0) { throw 'Falha no smoke test. Confira a saída acima.' }
docker compose ps
