# Blood Bank REST API (v1) and SOAP service

Base URL: `http://bloodbank.test/api/v1` (on Laragon). Everything is JSON. The SOAP web service is described at the end: [SOAP web service](#soap-web-service).

- **Auth**: Laravel Sanctum personal access tokens, sent as `Authorization: Bearer <token>`.
- **Permissions**: the same permissions and policies as the web app (SPEC §3). The "Permission" column below is the permission the route checks. Some endpoints also check the record itself (e.g. a donor can only cancel *their own* appointment).
- **Language**: send `Accept-Language: ar` to get Arabic messages, validation errors and enum labels. The default is English.
- **Rate limits**: 60 requests per minute per token; login 5 attempts per minute per e-mail + IP. Over the limit you get `429` with a `Retry-After` header.
- **Dates**: moments are ISO 8601 in Saudi time (`Asia/Riyadh`, `APP_TIMEZONE`), e.g. `2026-12-02T09:30:00+03:00`; calendar dates are `YYYY-MM-DD`. When you send a date-time, `2026-12-05 10:00` (read as Riyadh time) and ISO 8601 with any offset both work; it is stored in Riyadh time.
- **Enums** are objects with the stored value and a translated label: `"status": {"value": "approved", "label": "Approved"}`.
- **Lists** are paginated: `data`, `links` (first/last/prev/next) and `meta` (current_page, per_page, total...). Add `?page=2`. Some lists accept `per_page` (1–100).

A Postman collection is in [`docs/postman/BloodBank.postman_collection.json`](postman/BloodBank.postman_collection.json). Import it, set the `base_url` variable if needed, run **Login**, and its test script saves the token into the `token` variable for every other request.

Test accounts (password `password`): `admin@bloodbank.test`, `tech@bloodbank.test`, `donor@bloodbank.test`, `donor2@bloodbank.test`.

## Errors

Every error has the same shape: `{"message": "...", "errors": {...}}`. `errors` lists the fields for `422` and is empty otherwise.

| Status | When | Example `message` |
|---|---|---|
| 401 | No token, a wrong or revoked token, or a deactivated user | You are not logged in, or your token is invalid or revoked. |
| 403 | The user lacks the permission, or the record is not theirs | You do not have permission to do this. |
| 404 | The record (or URL) does not exist | The requested record was not found. |
| 422 | Validation failed, or a business rule refused the action | The scheduled at field is required. (and 1 more error) |
| 429 | Rate limit reached | Too many requests. Please wait a minute and try again. |

Business rules (for example "already has an open appointment", "no compatible units") come back as `422` with the rule's message under a field name such as `scheduled_at`, `appointment` or `request`.

```json
HTTP/1.1 422 Unprocessable Content
{
  "message": "You already have a pending or confirmed appointment. Cancel it first to book another one.",
  "errors": { "scheduled_at": ["You already have a pending or confirmed appointment. Cancel it first to book another one."] }
}
```

## Authentication flow

1. `POST /auth/login` with e-mail, password and a `device_name` → you get a `token`.
2. Send `Authorization: Bearer <token>` with every other request.
3. `GET /auth/me` tells you who you are and what you may do (`roles`, `permissions`): a client uses it to choose which screens to show.
4. `POST /auth/logout` revokes the token. Users can also see and revoke their tokens on the web profile page ("API tokens"), and create a token there for the SOAP demo or MCP.

Inactive (deactivated) users cannot log in, and their existing tokens stop working.

### POST /auth/login

Public. Body: `email`, `password`, `device_name` (any label, e.g. "Desktop app").

```bash
curl -X POST http://bloodbank.test/api/v1/auth/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"tech@bloodbank.test","password":"password","device_name":"curl"}'
```

```json
{
  "token": "3|kq3bQ0yQ0m5v1t...",
  "token_type": "Bearer",
  "user": {
    "id": 2, "name": "Main Technician", "email": "tech@bloodbank.test", "phone": "0500000002",
    "locale": "en", "is_active": true,
    "roles": ["technician"],
    "permissions": ["appointments.manage", "appointments.view-all", "dashboard.view", "donations.record", "..."]
  }
}
```

Wrong password → `422` with `errors.email` = "These credentials do not match our records." A deactivated account → `422` "This account has been deactivated…".

### POST /auth/logout

Auth. Revokes the token used for this request (your other tokens keep working).

```bash
curl -X POST http://bloodbank.test/api/v1/auth/logout -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

```json
{ "message": "The token was revoked. You are logged out." }
```

### GET /auth/me

Auth. The user, roles, permissions and the donor profile (`null` for staff).

```bash
curl http://bloodbank.test/api/v1/auth/me -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

```json
{
  "data": {
    "id": 3, "name": "Ahmed Alharbi", "email": "donor@bloodbank.test", "phone": "0500000003",
    "locale": "en", "is_active": true, "roles": ["donor"],
    "permissions": ["appointments.book-own", "dashboard.view", "donations.view-own", "drives.view", "profile.manage-own"],
    "donor": {
      "id": 1, "donor_code": "DN-00001", "national_id": "1000000001", "blood_type": "O+",
      "gender": {"value": "male", "label": "Male"}, "date_of_birth": "1990-05-14", "weight_kg": 78,
      "city": "Yanbu", "address": "Al Nakheel district", "deferred_until": null, "deferral_reason": null,
      "created_at": "2026-12-02T09:35:10+03:00"
    }
  }
}
```

## Reference data

### GET /blood-types

Auth (any role). The 8 types with compatibility per component group (`red_cells` is also used for whole blood, `plasma` also for platelets).

```bash
curl http://bloodbank.test/api/v1/blood-types -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

```json
{
  "data": [
    {
      "id": 1, "code": "A+", "abo_group": "A", "rh_factor": "+",
      "can_donate_to":    { "red_cells": ["A+", "AB+"], "plasma": ["A+", "A-", "O+", "O-"] },
      "can_receive_from": { "red_cells": ["A+", "A-", "O+", "O-"], "plasma": ["A+", "A-", "AB+", "AB-"] }
    }
  ]
}
```

### GET /blood-drives

Permission `drives.view`. Planned and active drives that have not ended, earliest first, with free places.

```bash
curl http://bloodbank.test/api/v1/blood-drives -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

```json
{
  "data": [
    {
      "id": 2, "title": "Yanbu University blood drive", "location": "Main hall", "city": "Yanbu",
      "starts_at": "2026-12-03T08:00:00+03:00", "ends_at": "2026-12-03T14:00:00+03:00",
      "capacity": 30, "booked": 4, "places_left": 26,
      "status": {"value": "active", "label": "Active"}, "description": null
    }
  ]
}
```

### GET /hospitals

Permission `hospitals.view`. Active hospitals, for the `hospital_id` of a new request. (Not in the SPEC §6 table; added so API clients can find hospital ids.)

```bash
curl http://bloodbank.test/api/v1/hospitals -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

```json
{ "data": [ { "id": 2, "code": "HSP-002", "name": "Royal Commission Hospital", "city": "Yanbu", "phone": "0138972039", "email": "bloodbank@hsp2.example.com", "is_active": true } ] }
```

## The donor's own data (`/me`)

These endpoints never take a donor id: they always use the logged-in user's donor profile. Staff (no donor profile) get `403`.

### GET /me/eligibility

A donor (`profile.manage-own` with a donor profile). The EligibilityService result for today.

```bash
curl http://bloodbank.test/api/v1/me/eligibility -H "Accept: application/json" -H "Authorization: Bearer $DONOR_TOKEN"
```

```json
{
  "data": {
    "donor_code": "DN-00002",
    "eligible": false,
    "reasons": ["Last Whole blood donation was on 2026-11-12; 90 days must pass between donations."],
    "next_eligible_date": "2027-02-10"
  }
}
```

`next_eligible_date` is `null` when no date can be given (over 65, under 50 kg).

### GET /me/donations

Permission `donations.view-own`. Own history, newest first. No vitals or lab results; `message` is the text shown to donors (a rejected donation only says "Please contact the blood bank").

```bash
curl http://bloodbank.test/api/v1/me/donations -H "Accept: application/json" -H "Authorization: Bearer $DONOR_TOKEN"
```

```json
{
  "data": [
    {
      "id": 48, "donated_at": "2026-11-12T10:00:00+03:00",
      "donation_type": {"value": "whole_blood", "label": "Whole blood"}, "volume_ml": 450,
      "status": {"value": "approved", "label": "Approved"}, "message": "Approved, thank you!"
    }
  ],
  "links": { "first": "...", "last": "...", "prev": null, "next": null },
  "meta": { "current_page": 1, "per_page": 20, "total": 1 }
}
```

### GET /me/appointments

Permission `appointments.book-own`. Own appointments, newest first.

```bash
curl http://bloodbank.test/api/v1/me/appointments -H "Accept: application/json" -H "Authorization: Bearer $DONOR_TOKEN"
```

```json
{
  "data": [
    {
      "id": 61, "scheduled_at": "2026-12-05T10:00:00+03:00",
      "status": {"value": "confirmed", "label": "Confirmed"},
      "place": "Main centre", "blood_drive": null, "notes": null, "created_at": "2026-12-02T09:35:11+03:00"
    }
  ],
  "links": {}, "meta": {}
}
```

### POST /me/appointments

Permission `appointments.book-own`. Body: `scheduled_at` (future date-time, required), `blood_drive_id` (optional; an active drive with free places, and the time must be inside the drive), `notes` (optional). The donor must be eligible on that date and have no other pending/confirmed appointment.

```bash
curl -X POST http://bloodbank.test/api/v1/me/appointments \
  -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $DONOR_TOKEN" \
  -d '{"scheduled_at":"2027-03-01 10:00","blood_drive_id":null}'
```

```json
HTTP/1.1 201 Created
{ "data": { "id": 62, "scheduled_at": "2027-03-01T10:00:00+03:00", "status": {"value": "pending", "label": "Pending"}, "place": "Main centre", "blood_drive": null, "notes": null, "created_at": "..." } }
```

### DELETE /me/appointments/{id}

Permission `appointments.book-own`, and the appointment must be yours (`403` otherwise). Only pending or confirmed future appointments can be cancelled (`422` otherwise).

```bash
curl -X DELETE http://bloodbank.test/api/v1/me/appointments/62 -H "Accept: application/json" -H "Authorization: Bearer $DONOR_TOKEN"
```

```json
{ "data": { "id": 62, "status": {"value": "cancelled", "label": "Cancelled"}, "...": "..." }, "message": "The appointment was cancelled." }
```

## Donors (staff)

### GET /donors

Permission `donors.view`. Filters: `blood_type` (a code such as `A+`, URL-encoded as `A%2B`, or `unknown`), `city`, `eligible` (`1`/`0` or `true`/`false`, eligible today), `search` (code, national id or name), `per_page`.

```bash
curl "http://bloodbank.test/api/v1/donors?blood_type=O%2B&city=Yanbu&eligible=1" -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

```json
{
  "data": [
    {
      "id": 1, "donor_code": "DN-00001", "name": "Ahmed Alharbi", "email": "donor@bloodbank.test", "phone": "0500000003",
      "national_id": "1000000001", "blood_type": "O+", "gender": {"value": "male", "label": "Male"},
      "date_of_birth": "1990-05-14", "weight_kg": 78, "city": "Yanbu", "address": "Al Nakheel district",
      "deferred_until": null, "deferral_reason": null, "created_at": "2026-12-02T09:35:10+03:00"
    }
  ],
  "links": {}, "meta": { "current_page": 1, "per_page": 15, "total": 9 }
}
```

### POST /donors

Permission `donors.create`. Registers a walk-in donor (a login is created with a random password; the donor uses "Forgot your password?"). Body: `name`, `email`, `phone`, `national_id` (10 digits, unique), `gender` (`male`/`female`), `date_of_birth`, `weight_kg`, `city` (one of the Saudi cities in config), `address` (optional).

```bash
curl -X POST http://bloodbank.test/api/v1/donors \
  -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $TOKEN" \
  -d '{"name":"Walk In","email":"walkin@example.com","phone":"0551234567","national_id":"1098765432","gender":"female","date_of_birth":"1995-05-05","weight_kg":60,"city":"Yanbu"}'
```

```json
HTTP/1.1 201 Created
{ "data": { "id": 43, "donor_code": "DN-00043", "name": "Walk In", "blood_type": null, "...": "..." } }
```

### GET /donors/{id}

Permission `donors.view`. One donor, with today's eligibility.

```bash
curl http://bloodbank.test/api/v1/donors/2 -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

```json
{ "data": { "id": 2, "donor_code": "DN-00002", "name": "Sara Alqahtani", "...": "...", "eligibility": { "eligible": false, "reasons": ["..."], "next_eligible_date": "2027-02-10" } } }
```

### PUT /donors/{id}

Permission `donors.update`. The same body as POST (all fields).

```bash
curl -X PUT http://bloodbank.test/api/v1/donors/43 \
  -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $TOKEN" \
  -d '{"name":"Walk In","email":"walkin@example.com","phone":"0551234567","national_id":"1098765432","gender":"female","date_of_birth":"1995-05-05","weight_kg":62,"city":"Taif"}'
```

```json
{ "data": { "id": 43, "city": "Taif", "weight_kg": 62, "...": "..." } }
```

## Appointments (staff)

### GET /appointments

Permission `appointments.view-all`. Filters: `date` (`YYYY-MM-DD`), or `from`/`to`, and `status` (`pending`, `confirmed`, `completed`, `cancelled`, `no_show`). Ordered by time.

```bash
curl "http://bloodbank.test/api/v1/appointments?date=2026-12-02&status=confirmed" -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

```json
{ "data": [ { "id": 12, "scheduled_at": "2026-12-02T11:00:00+03:00", "status": {"value": "confirmed", "label": "Confirmed"}, "place": "Main centre", "donor": { "donor_code": "DN-00017", "name": "...", "...": "..." }, "has_donation": false } ], "links": {}, "meta": {} }
```

### PATCH /appointments/{id}/status

Permission `appointments.manage`. Body: `status` = `confirmed`, `cancelled` or `no_show`. Confirm works on pending appointments, cancel on pending/confirmed ones, no-show only after the time has passed. The donor gets a notification for confirm and cancel.

```bash
curl -X PATCH http://bloodbank.test/api/v1/appointments/12/status \
  -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $TOKEN" \
  -d '{"status":"confirmed"}'
```

```json
{ "data": { "id": 12, "status": {"value": "confirmed", "label": "Confirmed"}, "...": "..." } }
```

## Donations and screening (staff)

### GET /donations

Permission `donations.view-all`. Newest first; filter `status` (`collected`, `approved`, `rejected`). Staff see vitals and the screening.

```bash
curl "http://bloodbank.test/api/v1/donations?status=collected" -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

```json
{
  "data": [
    {
      "id": 50, "donated_at": "2026-12-01T09:10:00+03:00",
      "donation_type": {"value": "whole_blood", "label": "Whole blood"}, "volume_ml": 450,
      "status": {"value": "collected", "label": "Collected"},
      "donor": { "donor_code": "DN-00021", "...": "..." }, "appointment_id": null,
      "vitals": { "hemoglobin": 14.2, "systolic": 120, "diastolic": 80, "pulse": 72, "temperature": 36.8, "weight_kg": 70 },
      "notes": null, "screening": null
    }
  ],
  "links": {}, "meta": {}
}
```

### POST /donations

Permission `donations.record`. Body: `donor_id`, `appointment_id` (optional, a confirmed appointment of that donor), `donation_type` (`whole_blood`, `plasma`, `platelets`), `volume_ml` (optional), `hemoglobin`, `systolic`, `diastolic`, `pulse`, `temperature`, `weight_kg`, `notes`.

```bash
curl -X POST http://bloodbank.test/api/v1/donations \
  -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $TOKEN" \
  -d '{"donor_id":21,"donation_type":"whole_blood","hemoglobin":14.2,"systolic":120,"diastolic":80,"pulse":72,"temperature":36.8,"weight_kg":70}'
```

```json
HTTP/1.1 201 Created
{ "data": { "id": 51, "status": {"value": "collected", "label": "Collected"}, "...": "..." } }
```

If the donor cannot donate (for example low hemoglobin), nothing is stored:

```json
HTTP/1.1 422 Unprocessable Content
{ "message": "The donation cannot be taken.", "errors": { "donor": ["Hemoglobin 11.0 g/dL is below the minimum of 12.5 g/dL."] }, "deferred": true }
```

### POST /donations/{id}/screening

Permission `screenings.record`. Body: `blood_type_id` (confirmed type), the reactive markers `hiv`, `hbv`, `hcv`, `syphilis`, `malaria` (booleans, default false), `separate` (whole blood only: `true` = red cells + plasma + platelets, `false` = one whole-blood unit), `notes`. Passed → the donation is approved and units are created; any reactive marker → rejected, no units, donor deferred.

```bash
curl -X POST http://bloodbank.test/api/v1/donations/51/screening \
  -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $TOKEN" \
  -d '{"blood_type_id":3,"separate":true}'
```

```json
HTTP/1.1 201 Created
{
  "data": {
    "id": 51, "status": {"value": "approved", "label": "Approved"},
    "screening": { "result": {"value": "passed", "label": "Passed"}, "blood_type": "B+", "reactive_markers": { "hiv": false, "hbv": false, "hcv": false, "syphilis": false, "malaria": false } },
    "units": [ { "unit_number": "BU-2026-000101", "blood_type": "B+", "component": {"value": "red_cells", "label": "Red cells"}, "expires_at": "2027-01-12T09:10:00+03:00", "status": {"value": "available", "label": "Available"} } ]
  }
}
```

## Inventory (staff)

### GET /inventory/summary

Permission `inventory.view`. Available, unexpired units per blood type × component; `low` is true below the threshold (5).

```bash
curl http://bloodbank.test/api/v1/inventory/summary -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

```json
{
  "data": [
    {
      "blood_type": "A+",
      "components": [
        { "component": {"value": "whole_blood", "label": "Whole blood"}, "available": 2, "low": true },
        { "component": {"value": "red_cells", "label": "Red cells"}, "available": 3, "low": true }
      ]
    }
  ],
  "meta": { "low_stock_threshold": 5 }
}
```

### GET /blood-units

Permission `inventory.view`. Filters: `status` (`available`, `reserved`, `issued`, `expired`, `discarded`), `blood_type` (code), `component`, `expiring_within` (days, available units only). Earliest expiry first.

```bash
curl "http://bloodbank.test/api/v1/blood-units?status=available&expiring_within=7" -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

```json
{
  "data": [
    {
      "id": 77, "unit_number": "BU-2026-000077", "blood_type": "A+", "component": {"value": "platelets", "label": "Platelets"},
      "volume_ml": 50, "collected_at": "2026-11-29T10:00:00+03:00", "expires_at": "2026-12-04T10:00:00+03:00",
      "status": {"value": "available", "label": "Available"}, "storage_location": "Fridge 2",
      "donation_id": 33, "blood_request_id": null, "issued_at": null, "discard_reason": null
    }
  ],
  "links": {}, "meta": {}
}
```

## Hospital blood requests (staff)

### GET /blood-requests

Permission `requests.view`. Newest first; filter `status` (`pending`, `approved`, `partially_fulfilled`, `fulfilled`, `rejected`, `cancelled`).

```bash
curl "http://bloodbank.test/api/v1/blood-requests?status=approved" -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

```json
{
  "data": [
    {
      "id": 30, "request_code": "RQ-2026-00030",
      "hospital": { "id": 8, "code": "HSP-008", "name": "Eastern Province Medical City", "city": "Dammam", "...": "..." },
      "blood_type": "O+", "component": {"value": "plasma", "label": "Plasma"},
      "units_requested": 1, "units_issued": 0,
      "urgency": {"value": "normal", "label": "Normal"}, "status": {"value": "approved", "label": "Approved"},
      "patient_reference": "PT-4331", "needed_by": "2026-12-04", "approved_at": "2026-12-01T22:35:11+03:00",
      "fulfilled_at": null, "rejection_reason": null, "notes": null, "created_at": "2026-12-01T15:35:11+03:00"
    }
  ],
  "links": {}, "meta": {}
}
```

### POST /blood-requests

Permission `requests.create`. Body: `hospital_id` (active hospital), `blood_type_id` (recipient type), `component`, `units_requested` (1–50), `urgency` (`normal`, `urgent`, `emergency`), `needed_by` (today or later), `patient_reference`, `notes`. An emergency request notifies everyone with `requests.fulfil`.

```bash
curl -X POST http://bloodbank.test/api/v1/blood-requests \
  -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $TOKEN" \
  -d '{"hospital_id":2,"blood_type_id":7,"component":"red_cells","units_requested":2,"urgency":"emergency","needed_by":"2026-12-03"}'
```

```json
HTTP/1.1 201 Created
{ "data": { "id": 31, "request_code": "RQ-2026-00031", "status": {"value": "pending", "label": "Pending"}, "units_issued": 0, "units": [], "...": "..." } }
```

### GET /blood-requests/{id}

Permission `requests.view`. One request with the units issued to it.

```bash
curl http://bloodbank.test/api/v1/blood-requests/31 -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

```json
{ "data": { "id": 31, "request_code": "RQ-2026-00031", "requested_by": "Main Technician", "approved_by": null, "units": [], "...": "..." } }
```

### POST /blood-requests/{id}/approve and /reject

Permission `requests.approve` (admin), and the request must be pending. Reject needs `rejection_reason`.

```bash
curl -X POST http://bloodbank.test/api/v1/blood-requests/31/reject \
  -H "Accept: application/json" -H "Content-Type: application/json" -H "Authorization: Bearer $ADMIN_TOKEN" \
  -d '{"rejection_reason":"Duplicate request"}'
```

```json
{ "data": { "id": 31, "status": {"value": "rejected", "label": "Rejected"}, "rejection_reason": "Duplicate request", "approved_by": "System Admin", "...": "..." } }
```

### POST /blood-requests/{id}/fulfil

Permission `requests.fulfil`. Issues compatible available units (exact type first, then earliest expiry) to an approved / partially fulfilled request, or straight away to a pending *emergency* request (approval recorded automatically). Returns the units issued by this call.

```bash
curl -X POST http://bloodbank.test/api/v1/blood-requests/31/fulfil -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

```json
{
  "message": "2 units have been issued.",
  "issued_units": [
    { "unit_number": "BU-2026-000012", "blood_type": "O+", "component": {"value": "red_cells", "label": "Red cells"}, "status": {"value": "issued", "label": "Issued"}, "issued_at": "2026-12-02T10:01:00+03:00", "...": "..." }
  ],
  "data": { "id": 31, "status": {"value": "fulfilled", "label": "Fulfilled"}, "units_issued": 2, "...": "..." }
}
```

No matching unit → `422` with `errors.request` = "No compatible units are available for this request."

## Dashboard

### GET /dashboard

Permission `dashboard.view`. The same numbers as the user's web dashboard. `type` is `admin`, `technician`, `donor` or `basic` (chosen by permission, like the web).

```bash
curl http://bloodbank.test/api/v1/dashboard -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```

```json
{
  "type": "technician",
  "data": {
    "cards": [ { "label": "Appointments today", "value": 3, "icon": "calendar-check", "url": "http://bloodbank.test/appointments?period=today" } ],
    "today_appointments": [], "requests_to_fulfil": [], "expiring_units": [],
    "charts": { "stock": { "type": "bar", "labels": ["A+", "A-", "..."], "datasets": [], "stacked": true, "summary": "..." } },
    "low_stock": [ { "blood_type": "AB-", "component": "Red cells", "count": 0 } ]
  }
}
```

---

## SOAP web service

The same blood bank as a SOAP 1.1 service (SPEC §7). It calls the same services as the website and the REST API, so the rules and results are identical.

| | |
|---|---|
| **WSDL** | `GET http://bloodbank.test/soap/bloodbank?wsdl` (file: `resources/soap/bloodbank.wsdl`, address filled from `APP_URL`) |
| **Endpoint** | `POST http://bloodbank.test/soap/bloodbank`, `Content-Type: text/xml; charset=utf-8` |
| **Style** | document/literal, namespace `urn:bloodbank` |
| **Authentication** | a Sanctum token (the same tokens as REST: login or **My profile → API tokens**) in the SOAP header `AuthHeader` |
| **Language** | `Accept-Language: ar` returns Arabic fault messages and eligibility reasons |
| **Code** | `app/Http/Controllers/SoapController.php` (runs `SoapServer`), `app/Soap/BloodBankSoapHandler.php` (the operations), `app/Soap/BloodBankSoapClient.php` (client used by `soap:demo` and the demo page) |

Try it: `php artisan soap:demo` prints every request and response envelope, and the **Web Services Demo** page (`/webservices-demo`, admins and technicians) sends the same question as REST and as SOAP side by side.

### SOAP in simple words

- **SOAP** is a way for two programs to talk by sending XML messages, usually with HTTP POST to one URL. REST uses many URLs and the HTTP methods instead, and usually JSON.
- **WSDL** (Web Services Description Language) is the service's *menu*, or contract, written in XML. It lists every operation, the exact type of each input and output (for example "a date", or "one of A+, A-, …"), and the address. Tools like PHP's `SoapClient` or SoapUI read it and can call the service without a human reading any docs. Ours has five parts: `types` (the XML Schema), `message`, `portType` (the operations), `binding` (SOAP over HTTP, document/literal, with the AuthHeader) and `service` (the address).
- **SOAP envelope**: every message, request and response, is one XML document wrapped in `<Envelope>`, like a letter in an envelope. It has an optional `<Header>` and a `<Body>`. The server knows which operation you want from the element name inside the Body (`<GetBloodStock>`), not from the URL.
- **SOAP header**: the `<Header>` carries information *about* the message rather than the operation's own data. Ours carries `<AuthHeader><token>…</token></AuthHeader>`, the caller's identity, so the operations don't each need a token parameter. It plays the role of REST's `Authorization: Bearer` HTTP header.
- **SoapFault**: SOAP's error message. Instead of a normal answer, the Body holds a `<Fault>` with a `faultcode` (machine-readable, e.g. `SOAP-ENV:Client.NotFound`) and a `faultstring` (human-readable), sent with HTTP 500. `Client.*` means the caller made a mistake; `Server` means the server failed. In PHP the handler does `throw new SoapFault(...)`, and on the client `SoapClient` throws a `SoapFault` exception you can catch.
- **document/literal**: the Body contains exactly the XML element the WSDL schema describes ("document"), with no extra type attributes ("literal"). It is the most common and most interoperable SOAP style.

### Fault codes

| faultcode | When | REST equivalent |
|---|---|---|
| `SOAP-ENV:Client.Authentication` | No `AuthHeader`, unknown or revoked token, or deactivated user | 401 |
| `SOAP-ENV:Client.Forbidden` | The user lacks the operation's permission | 403 |
| `SOAP-ENV:Client.NotFound` | No donor, request or hospital with that code | 404 |
| `SOAP-ENV:Client.Validation` | Invalid input (same rules as the web form); `faultstring` lists the problems | 422 |
| `SOAP-ENV:Server` | Unexpected error (logged on the server) | 500 |

Permissions are checked before the record is looked up, so a user without the permission can't find out which codes exist.

### Operations

| Operation | Input | Output | Permission |
|---|---|---|---|
| `GetBloodStock` | `bloodType?`, `component?` | list of `item { bloodType, component, availableUnits, expiringIn7Days }` | `inventory.view` |
| `CheckDonorEligibility` | `donorCode` | `eligible`, `reasons { reason* }`, `nextEligibleDate` | `donors.view` |
| `GetRequestStatus` | `requestCode` | `status`, `unitsRequested`, `unitsIssued`, `urgency`, `neededBy` | `requests.view` |
| `CreateBloodRequest` | `hospitalCode`, `bloodType`, `component`, `units`, `urgency`, `neededBy` | `requestCode`, `status` | `requests.create` |

Values: `bloodType` is one of `A+ A- B+ B- AB+ AB- O+ O-`; `component` is `whole_blood`, `red_cells`, `plasma` or `platelets`; `urgency` is `normal`, `urgent` or `emergency`; dates are `YYYY-MM-DD`.

Every request is a POST with these HTTP headers (the `SOAPAction` names the operation):

```http
POST /soap/bloodbank HTTP/1.1
Host: bloodbank.test
Content-Type: text/xml; charset=utf-8
SOAPAction: "urn:bloodbank#GetBloodStock"
Accept-Language: en
```

With curl: `curl -X POST http://bloodbank.test/soap/bloodbank -H "Content-Type: text/xml; charset=utf-8" --data @request.xml`

#### GetBloodStock

Request (the full envelope; the other operations below show only the Body content):

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="urn:bloodbank">
  <SOAP-ENV:Header>
    <ns1:AuthHeader>
      <ns1:token>5|YOUR-TOKEN</ns1:token>
    </ns1:AuthHeader>
  </SOAP-ENV:Header>
  <SOAP-ENV:Body>
    <ns1:GetBloodStock>
      <ns1:bloodType>O-</ns1:bloodType>
      <ns1:component>red_cells</ns1:component>
    </ns1:GetBloodStock>
  </SOAP-ENV:Body>
</SOAP-ENV:Envelope>
```

Response (`200`). Without filters there is one `item` per blood type × component (32):

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="urn:bloodbank">
  <SOAP-ENV:Body>
    <ns1:GetBloodStockResponse>
      <ns1:item>
        <ns1:bloodType>O-</ns1:bloodType>
        <ns1:component>red_cells</ns1:component>
        <ns1:availableUnits>6</ns1:availableUnits>
        <ns1:expiringIn7Days>1</ns1:expiringIn7Days>
      </ns1:item>
    </ns1:GetBloodStockResponse>
  </SOAP-ENV:Body>
</SOAP-ENV:Envelope>
```

#### CheckDonorEligibility

Request Body:

```xml
<ns1:CheckDonorEligibility>
  <ns1:donorCode>DN-00001</ns1:donorCode>
</ns1:CheckDonorEligibility>
```

Response (`200`) for a donor who gave whole blood recently:

```xml
<ns1:CheckDonorEligibilityResponse>
  <ns1:eligible>false</ns1:eligible>
  <ns1:reasons>
    <ns1:reason>Last Whole blood donation was on 2026-11-10; 90 days must pass between donations.</ns1:reason>
  </ns1:reasons>
  <ns1:nextEligibleDate>2027-02-08</ns1:nextEligibleDate>
</ns1:CheckDonorEligibilityResponse>
```

An eligible donor gets `<ns1:eligible>true</ns1:eligible>`, an empty `<ns1:reasons/>` and today's date. When no date can be given (too old, too light), `nextEligibleDate` is `xsi:nil="true"`.

#### GetRequestStatus

Request Body:

```xml
<ns1:GetRequestStatus>
  <ns1:requestCode>RQ-2026-00030</ns1:requestCode>
</ns1:GetRequestStatus>
```

Response (`200`):

```xml
<ns1:GetRequestStatusResponse>
  <ns1:status>partially_fulfilled</ns1:status>
  <ns1:unitsRequested>4</ns1:unitsRequested>
  <ns1:unitsIssued>2</ns1:unitsIssued>
  <ns1:urgency>urgent</ns1:urgency>
  <ns1:neededBy>2026-12-05</ns1:neededBy>
</ns1:GetRequestStatusResponse>
```

#### CreateBloodRequest

Request Body. The web form's rules apply (active hospital, 1–50 units, `neededBy` today or later), and an `emergency` request notifies the technicians.

```xml
<ns1:CreateBloodRequest>
  <ns1:hospitalCode>HSP-001</ns1:hospitalCode>
  <ns1:bloodType>O-</ns1:bloodType>
  <ns1:component>red_cells</ns1:component>
  <ns1:units>2</ns1:units>
  <ns1:urgency>normal</ns1:urgency>
  <ns1:neededBy>2026-12-03</ns1:neededBy>
</ns1:CreateBloodRequest>
```

Response (`200`):

```xml
<ns1:CreateBloodRequestResponse>
  <ns1:requestCode>RQ-2026-00031</ns1:requestCode>
  <ns1:status>pending</ns1:status>
</ns1:CreateBloodRequestResponse>
```

#### A fault

Any operation without the `AuthHeader` (`500`):

```xml
<?xml version="1.0" encoding="UTF-8"?>
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/">
  <SOAP-ENV:Body>
    <SOAP-ENV:Fault>
      <faultcode>SOAP-ENV:Client.Authentication</faultcode>
      <faultstring>Missing or invalid API token in the AuthHeader.</faultstring>
    </SOAP-ENV:Fault>
  </SOAP-ENV:Body>
</SOAP-ENV:Envelope>
```

A validation fault lists every problem in `faultstring`, for example: `The units requested field must be between 1 and 50. The needed by field must be a date after or equal to today.`

### Calling it from PHP

```php
$client = new SoapClient('http://bloodbank.test/soap/bloodbank?wsdl', ['trace' => true]);
$client->__setSoapHeaders(new SoapHeader('urn:bloodbank', 'AuthHeader', ['token' => $token]));

try {
    $result = $client->CheckDonorEligibility(['donorCode' => 'DN-00001']);
    echo $result->eligible ? 'Eligible' : 'Not eligible';
} catch (SoapFault $fault) {
    echo $fault->faultcode.': '.$fault->getMessage(); // e.g. SOAP-ENV:Client.NotFound
}
```
