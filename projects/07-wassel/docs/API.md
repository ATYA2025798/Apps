# API — Wassel v1

Base URL: `https://your-domain/api/v1` · OpenAPI: [`openapi.json`](openapi.json) (also served at `/docs/api` by Scramble in non-production).

- **Auth:** `POST /auth/login {phone, password, device_name?}` → `{token, user}`; send `Authorization: Bearer <token>`. Drivers and merchants only.
- **Language:** `Accept-Language: ar` (default) or `en` — messages and labels follow it.
- **Errors:** `{message, errors: {field: [..]}}` — 422 validation/business rule, 403 forbidden, 404 not found, 409 location refused, 429 rate limit.
- **Money:** integer agorot (`5000` = 50.00 ₪), currency ILS.
- **Idempotency:** `client_uuid` on merchant order creation (201 then 200 with the same order) and on driver status updates (`replayed: true`).
- **Sync:** list endpoints are paginated (`meta.current_page/last_page`) and accept `updated_since` (ISO-8601).

## Endpoints
| Method | Path | Who | Notes |
|---|---|---|---|
| POST | `/auth/login` | public | throttled 10/min per IP, 5/min per phone |
| POST | `/auth/logout` · GET `/me` | any token | |
| GET | `/zones` | any token | active zones + fee |
| GET | `/realtime` | public | Reverb host/key, events, poll + location intervals |
| GET | `/track/{token}` | public | whitelisted tracking data (no customer phone/address) |
| GET | `/driver/orders?scope=active\|today\|history` | driver | own orders; active = on_the_way first |
| GET | `/driver/orders/{id}` | driver | with `events`, `proof` |
| POST | `/orders/{id}/status` | driver (own order) | `status` = picked_up\|on_the_way\|delivered\|failed; `client_uuid`, `happened_at`, `lat`, `lng`, `note`; delivered: `recipient_name`, `collected_amount`, `photo` (multipart image ≤ 6 MB); failed: `reason` |
| POST | `/driver/availability` | driver | `{available: bool}` → status |
| POST | `/driver/location` | driver | `{lat, lng, accuracy?, recorded_at?}` → 200 `{tracking: true, interval: 30}` or **409** `{tracking: false}` outside on_the_way; 20/min |
| GET | `/driver/settlement/today` | driver | cash on hand, commission, to hand over, open settlement + orders, closed today |
| GET | `/driver/settlements` | driver | history |
| POST | `/push-devices` | driver | `{installation_id}` registers this phone for push; it stops with the session. Push data: `kind` = order_assigned\|order_unassigned\|order_cancelled, `order_id` |
| GET/POST | `/merchant/orders` | merchant | list (filters `status`, `updated_since`) / create |
| GET | `/merchant/orders/{id}` | merchant (own) | includes `tracking_url` |
| GET | `/merchant/customers/lookup?phone=` | merchant | saved addresses of own customers only |
| GET | `/merchant/settlements` | merchant | own settlements |

## Examples
```bash
# sign in (driver)
curl -s -X POST $API/auth/login -H 'Accept: application/json' -d phone=0590000004 -d password=password

# merchant: create an order with a new descriptive address (fee and payer come from the merchant settings)
curl -s -X POST $API/merchant/orders -H "Authorization: Bearer $T" -H 'Accept: application/json' -H 'Content-Type: application/json' -d '{
  "client_uuid": "6f1c1f0e-8a1b-4a8e-9a55-2d7b3c1e9f00",
  "customer_phone": "0597101010", "customer_name": "أم يوسف",
  "zone_id": 1, "address_description": "قرب دوار الكويت، عمارة 4، الطابق الثالث",
  "cod_amount": 7500 }'

# driver: deliver with proof
curl -s -X POST $API/orders/42/status -H "Authorization: Bearer $T" -H 'Accept: application/json' \
  -F status=delivered -F client_uuid=$(uuidgen) -F recipient_name='أبو خالد' -F collected_amount=8500 -F photo=@proof.jpg

# driver: location ping (only accepted while an order is on the way)
curl -s -X POST $API/driver/location -H "Authorization: Bearer $T" -H 'Accept: application/json' -d lat=31.52 -d lng=34.45
```

## Realtime (optional)
`GET /realtime` returns `{enabled, key, host, port, scheme, events: [order.changed, driver.moved], poll_seconds}`.
Public channel `track.{token}`: `order.changed {id, number, status, driver_id, at}`, `driver.moved {driver_id, lat, lng, at}`.
Private channel `dispatch` (dashboard session, staff only) carries the same events for all orders.
