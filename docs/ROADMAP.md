# Marketplace – Roadmap

## Stage 1 – Submission Workflow ✅
- `config/example.marketplace.php` s loaderem (`${env:}`/`${file:}`) + security policy a trust store navázané na `blackcat-config`/`blackcat-auth`.
- CLI `bin/submissions` (`list`, `show`, `submit`, `run`) – zpracuje komponenty, provede security/integration checks a vytvoří podepsané eventy.
- Integrace na `blackcat-database` (NDJSON buffer), `blackcat-orchestrator` (queue feed) a `blackcat-payout` (ledger feed) + kryptografický podpis (`blackcat-crypto` fallback).
- Prometheus telemetry (`blackcat_marketplace_submissions_*`) a smoke test `tests/SubmissionPipelineTest.php`.

## Stage 2 – Usage Tracking
- Integration with `blackcat-usage` telemetry (anonymized component usage stats).

## Stage 3 – Revenue share
- Smart contract or ledger linking usage to payouts, integration with billing.

## Stage 4 – Discovery & AI
- API/CLI pro AI/installer (základní CLI `bin/catalog` hotovo, zbývá REST/GQL vrstva a feed publikace).
