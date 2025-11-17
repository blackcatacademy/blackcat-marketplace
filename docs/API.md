# Catalog API/CLI

`bin/catalog` představuje jednotné rozhraní, které mohou používat:
- AI instalátor (`blackcat-installer`) – dotazuje se přes `--format=json` / `export --format=ndjson`.
- Marketplace UI (`blackcat-site`, `blackcat-devrel`) – seznamy a detaily komponent.
- Automatizace (např. nightly publikace katalogu do CDN).
- Usage telemetry (`blackcat-usage`) kombinuje katalog s event feedem, aby autoři dostali revenue share.

## Příklady

```bash
# všechny komponenty jako JSON
php bin/catalog list --format=json

# komponenty typu subscription
php bin/catalog list --pricing=subscription

# full export (AI feed)
php bin/catalog export --format=ndjson --tag=identity > /tmp/identity-components.ndjson

# PHP helper (tools/export-env.php)
php tools/export-env.php identity-consent-card --installer >> .blackcat/env.generated
```

## Formát

CLI vrací přesně data z manifestů (`schema/component.schema.json`) plus pole `id` (název souboru). Díky tomu lze komponenty referencovat napříč katalogy (`blackcat-frontend-catalog`, `blackcat-modules` atd.).

### Env hints

Každá komponenta může obsahovat pole `env` (key=value). Jednoduše je vytiskneš přes `catalog env <id>` a vložíš do `.env` nebo přesměruješ rovnou do instalátoru:

```bash
php bin/catalog env identity-consent-card >> .blackcat/env.marketplace
```
