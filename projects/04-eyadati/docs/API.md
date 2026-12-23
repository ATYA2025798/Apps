# API — Eyadati v1

Base URL: `/api/v1` · JSON · Arabic messages by default (`Accept-Language: en` for English) · errors `{message, errors}` · OpenAPI: [`openapi.json`](openapi.json) (also served at `/docs/api` by Scramble in local).

## Authentication
- **Doctors**: `POST /auth/login {phone, password}` → `{token, user}`.
- **Patients**: `POST /auth/otp/request {phone}` → `{demo_code}` (always `123456` outside production; `null` in production) then `POST /auth/otp/verify {phone, code, name?}` → `{token, user}`. 5 wrong attempts lock the code; codes expire after 5 minutes; rate-limited 5/min per phone.
- Send `Authorization: Bearer <token>`. `POST /auth/logout`, `GET /me`.

## Endpoints
| Method | Path | Role | Notes |
|---|---|---|---|
| GET | `/realtime` | public | Reverb settings `{enabled,key,host,port,scheme,event,poll_seconds}` |
| GET | `/clinics` | any | |
| GET | `/clinics/{id}/doctors` | any | active doctors with fee (minor units) and working days |
| GET | `/doctors/{id}/slots?date=Y-m-d` | any | `[{time, available}]` |
| GET | `/appointments?scope=upcoming\|past\|all&updated_since=` | patient | own, paginated |
| POST | `/appointments {doctor_id,date,time,client_uuid}` | patient | 201 created / 200 repeat (idempotent) / 422 `time` when taken |
| GET | `/appointments/{id}` | patient | own only (403) |
| DELETE | `/appointments/{id}` | patient | cancels while `booked` |
| GET | `/me/queue` | patient | today's tickets: `number, current_number, ahead, eta_minutes, progress, status, channel` + `awaiting_check_in` |
| GET | `/doctor/queue` | doctor | current ticket, waiting list in serving order, counts |
| POST | `/doctor/queue/next` | doctor | finish current + call next; 422 if a called patient has not come in |
| POST | `/doctor/queue/tickets/{id}/start\|skip\|recall\|finish` | doctor | own tickets only (404) |
| GET | `/notifications`, POST `/notifications/{id}/read`, `/notifications/read-all` | any | `turn_approaching` alerts |
| POST | `/push-devices {installation_id}` | any | registers this phone for push for the signed-in user; it stops with the session. Push data: `type`, `ticket_id` |

## Realtime
Channel `queue.{doctor}.{Y-m-d}` (and `clinic.{id}.display` for the TV), event `queue.changed`, payload `{snapshot:{doctor, current, next[], waiting_count, done_count, avg_visit_minutes}, announce:{number, doctor, text}|null}`. Public channels — numbers only. When the socket is unavailable clients poll every 15 s.

## Examples
```bash
curl -X POST http://localhost:8000/api/v1/auth/otp/request -H 'Accept: application/json' -d phone=0590000004
curl -X POST http://localhost:8000/api/v1/auth/otp/verify -H 'Accept: application/json' -d phone=0590000004 -d code=123456
curl http://localhost:8000/api/v1/doctors/1/slots?date=2026-12-20 -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'
curl -X POST http://localhost:8000/api/v1/appointments -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' \
  -d doctor_id=1 -d date=2026-12-20 -d time=09:15 -d client_uuid=$(uuidgen)
curl http://localhost:8000/api/v1/me/queue -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json'
```
The curl examples were not executed in the build environment; the same calls are covered by the Pest feature tests.
