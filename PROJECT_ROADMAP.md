# Project Roadmap

This repository is a customized fork of CRMEB v8.0.0. Development should preserve compatibility with upstream CRMEB while adding project-specific capabilities through modules, drivers, configuration, and isolated frontend components.

## Engineering principles

- Prefer extension modules under `backend/modules/` over changes to CRMEB core.
- Add third-party integrations under `backend/driver/` when an existing driver is unavailable.
- Keep brand-specific frontend work isolated under `frontend/uni-app/src/` and `frontend/admin/src/`.
- Never commit credentials, payment certificates, production data, private keys, or environment secrets.
- Use server-side validation for prices, inventory, payments, refunds, permissions, and fulfillment state.

## Delivery stages

### Stage 0 — Baseline

- Run backend, admin frontend, and H5 locally.
- Document local setup and test environment configuration.
- Create a `develop` integration branch and use pull requests for feature work.

### Stage 1 — Core commerce

- Apply the new visual identity and storefront navigation.
- Verify catalog, SKU, inventory, cart, order, payment, delivery, after-sales, and refund flows.
- Add regression coverage for payment callback idempotency and inventory consistency.

### Stage 2 — Modular extensions

- Add required business capabilities as independent CRMEB modules.
- Add module-owned database migrations, routes, permissions, menus, events, and tests.
- Avoid direct dependencies between extension modules; communicate through core contracts or events.

### Stage 3 — Multi-terminal release

- Validate H5 and WeChat Mini Program first.
- Complete Android and iOS adaptation after the transaction flow is stable.
- Verify shared account, catalog, stock, order, and after-sales data across terminals.

## Branch and pull-request workflow

- Track upstream CRMEB from the `v8.0.0` branch.
- Use `develop` for integration.
- Use `feat/*` for features and `fix/*` for bug fixes.
- Pull requests must describe scope, database changes, verification steps, and rollback impact.
- Sync upstream changes through a dedicated test branch before merging into `develop`.

## Documentation

Public documentation in this repository covers code, architecture, setup, testing, and contribution workflows. Business-sensitive planning and operational details are maintained separately in a private planning repository.

Server implementation documents:

- [Channel attribution backend progress](docs/server/CHANNEL_ATTRIBUTION_PROGRESS.md)
- [Channel attribution server installation and validation](docs/server/CHANNEL_ATTRIBUTION_SERVER_GUIDE.md)
