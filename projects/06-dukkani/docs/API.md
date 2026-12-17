# API — Dukkani `/api/v1`

- Auth: `POST /auth/login {phone, password, device_name?}` → `{token, user}`; then `Authorization: Bearer <token>`.
- Roles: `owner`, `cashier` (both use the app). Disabled users get 403 even with a valid token.
- Errors: `{message, errors: {field: [..]}}` — 401 unauthenticated, 403 forbidden, 404, 422 validation / business rule.
- Language: `Accept-Language: en` for English messages (Arabic by default).
- Money in integer agorot (`*_minor`), quantities as strings with 3 decimals (`"1.250"`), times ISO 8601 UTC.
- Full schema: [`openapi.json`](openapi.json) (generated with Scramble: `php artisan scramble:export --path=../docs/openapi.json`; live at `/docs/api` in local env).

| Method | Path | Who | Notes |
|---|---|---|---|
| POST | `/auth/login` | — | throttled (5/min per phone) |
| POST | `/auth/logout` | both | revokes the current token |
| GET | `/auth/me` | both | `{data: {role, shop{has_owner_pin}, permissions{view_reports, view_cost, …}}}` |
| POST | `/auth/verify-pin` | both | `{pin}` → `{valid}` — throttled 5/min |
| GET | `/sync/catalog?since=` | both | categories + products changed since (soft-deleted ones with `deleted:true`), `exchange_rate.rate`, `server_time` (next cursor), `full`. **`cost_minor` only for the owner** |
| POST | `/sales/batch` | both | `{sales:[…≤200]}` → `{results:[{client_uuid, status: created\|duplicate\|rejected, id, number, needs_review, error, field}]}` — idempotent |
| GET | `/sales?since=&date=` | both | paginated; a cashier sees only his own receipts; no cost/profit fields |
| GET | `/sales/{id}` | both | with items (403 for another cashier's / shop's receipt) |
| GET | `/customers?since=&search=&in_debt=1&per_page=` | both | paginated, `balance_minor` (Σ ledger), `available_credit_minor`, `statement_url`, `whatsapp_url`; `since` also returns customers whose **ledger** changed |
| POST | `/customers` | both | `{name, phone?, credit_limit_minor?, client_uuid?}` — idempotent (200 on repeat); the limit is honoured for the owner only |
| GET | `/customers/{id}` | both | |
| GET | `/customers/{id}/statement` | both | `{balance_minor, entries:[{type, amount_minor, balance_after_minor, sale_number, reverses_id, currency, foreign_amount_minor, exchange_rate, note, occurred_at}]}` newest first (last 200) |
| POST | `/customers/{id}/payments` | both | `{amount_minor, currency: ILS\|USD, exchange_rate?, client_uuid?, note?, occurred_at?}` → `{entry, balance_minor, duplicate}` (201 / 200 on repeat) |
| POST | `/products/{id}/stock-adjustments` | owner | `{reason: adjust\|damage, qty, note?}` |
| GET | `/reports/daily?date=Y-m-d` | **owner** | summary (sales, cost, profit, cash/app/debt, collected, discount), top 10, by hour, outstanding debt, low stock — cashier → 403 |
| GET | `/cash-sessions/current` | both | `{session|null}` with live `expected_minor` |
| POST | `/cash-sessions/open` | both | `{opening_minor, client_uuid?}` (422 if one is already open) |
| POST | `/cash-sessions/close` | both | `{counted_minor, note?}` → expected, counted, difference |

## Sale payload (one item of `sales`)
```json
{
  "client_uuid": "6f1c…", "sold_at": "2026-12-17T16:20:00Z", "created_offline": true,
  "payment_method": "mixed", "discount_minor": 100,
  "paid_cash_minor": 1000, "paid_app_minor": 0,
  "customer_id": 10,               // or "customer_client_uuid" for a customer created offline
  "currency": "USD", "exchange_rate": "3.62", "cash_foreign_minor": 500,   // optional, cash handed in dollars
  "owner_pin": "1234",             // only when over the credit limit
  "items": [{"product_id": 1, "qty": "2.000", "unit_price_minor": 650}, {"product_id": 2, "qty": "1.250", "unit_price_minor": 800}]
}
```
The server recomputes all totals (line = qty × price, half-up), takes the cost from the product, computes `debt = total − cash − app`, and applies the credit-limit rule (see ARCHITECTURE.md).

## Examples
```bash
TOKEN=$(curl -s -X POST localhost:8000/api/v1/auth/login -H 'Accept: application/json' \
  -d phone=0590000002 -d password=password | php -r 'echo json_decode(stream_get_contents(STDIN))->token;')
curl -s localhost:8000/api/v1/sync/catalog -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' | head -c 400
curl -s -X POST localhost:8000/api/v1/customers/1/payments -H "Authorization: Bearer $TOKEN" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' -d '{"amount_minor":2000,"client_uuid":"11111111-2222-4333-8444-555555555555"}'
```

## Public web
- `GET /s/{token}` — customer statement page (noindex, throttled 30/min/IP).
- Owner-only (session): `/admin-exports/report.pdf?from=&to=`, `/admin-exports/report.xlsx?from=&to=`, `/admin-exports/labels?ids=1,2&copies=2`.
