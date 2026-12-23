# API — كفالة v1

- Base URL: `http://<host>/api/v1` · JSON · OpenAPI: [`openapi.json`](openapi.json) (also served at `/docs/api` in local env via Scramble).
- Auth: `POST /auth/login` → `token`; send `Authorization: Bearer <token>`.
- Language: `Accept-Language: ar` (default) or `en` — validation and business messages follow it.
- Errors: `{ "message": "...", "errors": { "field": ["..."] } }` — 401 unauthenticated, 403 wrong role / not yours, 404, 409 (tus offset), 412/413/415 (tus), 422 validation or business rule, 429 rate limit.
- Lists are paginated (`data`, `links`, `meta`) and accept `updated_since` (ISO-8601) and `per_page` (≤100) where noted.
- Create endpoints used offline are **idempotent by `client_uuid`**: first call → 201, repeat → 200 with the same record.
- Rate limits: login 10/min/IP and 5/min/phone · API 120/min/user · uploads 600/min/user.

## Endpoints (28)
| Method | Path | Role | Notes |
|---|---|---|---|
| POST | `/auth/login` | — | `{phone, password, device_name?}` → `{token, user}` |
| POST | `/auth/logout` | any | revokes the current token |
| GET | `/me` | any | current user + roles |
| GET | `/agent/due-deliveries?month=YYYY-MM` | agent | payments of the month for assigned orphans not yet delivered |
| GET | `/agent/orphans` | agent | assigned orphans (paginated, `updated_since`) |
| GET | `/agent/orphans/{id}` | agent | 403 if not assigned |
| POST | `/agent/orphans/{id}/updates` | agent | `{client_uuid, type: academic|health|general, body, visible_to_sponsor?}` idempotent |
| POST | `/agent/sessions` | agent | `{client_uuid, date, region}` idempotent |
| GET | `/agent/deliveries` | agent | own deliveries (paginated, `updated_since`) |
| POST | `/agent/deliveries` | agent | `{client_uuid, session_uuid, payment_id, delivered_at, signature_png (base64), photo_jpeg?, lat?, lng?}` idempotent |
| PATCH | `/agent/deliveries/{client_uuid}/video` | agent | `{upload_id}` of a completed tus upload → status `uploaded` |
| GET | `/sync/changes?since=` | agent | `{server_time, orphans, sessions, deliveries, due_payments}` |
| OPTIONS | `/uploads/tus` | agent | `Tus-Version: 1.0.0`, `Tus-Extension: creation,termination`, `Tus-Max-Size` |
| POST | `/uploads/tus` | agent | headers `Tus-Resumable`, `Upload-Length`, `Upload-Metadata` → 201 `Location` |
| HEAD | `/uploads/tus/{id}` | agent (owner) | `Upload-Offset`, `Upload-Length` |
| PATCH | `/uploads/tus/{id}` | agent (owner) | `Content-Type: application/offset+octet-stream`, `Upload-Offset` → 204 new offset, 409 on mismatch |
| DELETE | `/uploads/tus/{id}` | agent (owner) | terminate an unattached upload |
| GET | `/sponsor/sponsorships` | sponsor | own sponsorships, orphan filtered by privacy level |
| GET | `/sponsor/sponsorships/{id}` | sponsor | 403 if not yours |
| GET | `/sponsor/sponsorships/{id}/deliveries` | sponsor | approved deliveries only, with `video_url`, `viewed` |
| GET | `/sponsor/deliveries/{id}/video` | sponsor | video stream (HTTP Range supported) |
| POST | `/sponsor/deliveries/{id}/viewed` | sponsor | records first_viewed_at / views (same counter as the public link) |
| GET | `/sponsor/payments` | sponsor | own payments + `receipt_url` |
| GET | `/sponsor/receipts/{id}.pdf` | sponsor | Arabic PDF receipt |
| GET | `/sponsor/orphans/{id}/updates` | sponsor | updates with `visible_to_sponsor = true` |
| GET | `/sponsor/reports` | sponsor | quarterly reports of own orphans |
| GET | `/sponsor/reports/{id}.pdf` | sponsor | PDF |
| POST | `/push-devices` | sponsor | `{installation_id}` registers this phone for push; it stops with the session. Push data: `kind` = video_ready, `sponsorship_id` (nothing about the child) |

Public (web, not API): `GET /v/{token}` sponsor page, `GET /v/{token}/video` — throttled 60/min, 404 for unknown/malformed tokens, 410 after expiry.

## Examples
```bash
# login
curl -s -X POST http://localhost:8000/api/v1/auth/login -H 'Accept: application/json' \
  -d phone=0590000003 -d password=password
# due deliveries (agent)
curl -s http://localhost:8000/api/v1/agent/due-deliveries -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'
# tus: create, then upload the first 2MB chunk
curl -si -X POST http://localhost:8000/api/v1/uploads/tus -H "Authorization: Bearer $TOKEN" \
  -H 'Tus-Resumable: 1.0.0' -H "Upload-Length: $(stat -c%s video.mp4)" \
  -H "Upload-Metadata: filename $(echo -n video.mp4 | base64),filetype $(echo -n video/mp4 | base64)"
head -c 2097152 video.mp4 | curl -si -X PATCH "$LOCATION" -H "Authorization: Bearer $TOKEN" \
  -H 'Tus-Resumable: 1.0.0' -H 'Upload-Offset: 0' -H 'Content-Type: application/offset+octet-stream' --data-binary @-
```
The same flows are exercised in `backend/tests/Feature/Api/*` and `tests/Feature/Acceptance/AcceptanceCriteriaTest.php`. The curl commands above were not run literally in the build environment; the equivalent HTTP calls are covered by the Pest suite.
