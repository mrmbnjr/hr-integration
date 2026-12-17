# RAM-YUM WMS subsystem API

The WMS API is read-only and uses a separate `wms_api_clients` table in the
WMS database. It does not share the HR1 database or use HR1's `api_clients`
table.

## Setup

1. Configure `.env` using `.env.example`. For deployed systems, set
   `WMS_BASE_URL` to the HTTPS base URL for this WMS installation.
2. Apply `database/migrations/20261217_add_wms_api_clients.sql` to the WMS
   database.
3. Generate one API key per consuming subsystem:

   ```powershell
   php tools\make_api_key.php team1 attendance_summary attendance_details leave_balances leave_requests schedules
   ```

4. Send the generated key privately. Only its SHA-256 hash is stored in WMS.
   The caller sends it in the `X-API-Key` header.

## Endpoints

All endpoints require an active API key and use `GET`.

| Endpoint | Required scope |
| --- | --- |
| `/api/v1/health` | Any active key |
| `/api/v1/attendance-summary?start=YYYY-MM-DD&end=YYYY-MM-DD` | `attendance_summary` |
| `/api/v1/attendance-details?start=YYYY-MM-DD&end=YYYY-MM-DD` | `attendance_details` |
| `/api/v1/leave-balances?year=YYYY` | `leave_balances` |
| `/api/v1/leave-requests?after_id=0&limit=100` | `leave_requests` |
| `/api/v1/schedules?start=YYYY-MM-DD&end=YYYY-MM-DD` | `schedules` |

Date filters default to the most recent 30 days and are limited to 366 days.
The list endpoints accept `employee_number` to filter to one WMS employee.
List endpoints accept `limit` (1-100) and `offset` for pagination; the
leave-request feed uses `after_id` and returns `next_after_id`.
Responses that contain employee records return the WMS `employee_number`;
it is not an HR1 employee ID and must not be used to join to HR1 records
without an explicit, verified mapping.

## Calling peer systems

Set `INTEGRATION_PEERS` in `.env` to the systems WMS should call. Example:

```env
INTEGRATION_PEERS={"team1":{"url":"https://hr1.example.com/api/v1","key":"PRIVATE_KEY"}}
```

Test configured peer health endpoints with:

```powershell
php tools\test_connections.php
php tools\test_connections.php team1 employees
```

Use HTTPS for non-local peer URLs. Never put real API keys in `.env.example`
or source control.