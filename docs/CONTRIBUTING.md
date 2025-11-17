# Contribution Guide

1. Fork/clone this repo.
2. Create a new JSON manifest under `components/` following `schema/component.schema.json`.
3. Include preview assets (hosted screenshot, optional demo URL).
4. Specify pricing model; for paid components ensure billing info in `blackcat-commerce`.
5. Run `php tools/validate.php` before submitting PR.
6. Link your component repo + npm package.

Usage telemetry will be anonymized via `blackcat-usage` to calculate payouts automatically.
