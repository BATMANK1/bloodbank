# Database design (ERD)

MySQL 8, `utf8mb4`. Every table has a big-integer `id` and `created_at`/`updated_at` unless noted.
On-delete rules: **cascade** = child rows go with the parent, **restrict** = the parent can't be deleted while children exist, **set null** = the link is cleared.
Medical history (donations, screenings, units, requests) is never removed by a cascade: those foreign keys are `restrict`. Donors and hospitals use soft deletes, so in practice nothing is hard-deleted.

## 1. Table list

### users
| Column | Type | Notes |
|---|---|---|
| name | varchar(255) | |
| email | varchar(255) | **unique** |
| phone | varchar(20) null | |
| locale | varchar(2) default `en` | `en` / `ar` |
| is_active | boolean default true | **index** (login filter) |
| telegram_chat_id | varchar(32) null | **unique** |
| email_verified_at, password, remember_token | | Laravel defaults |

### blood_types (no timestamps)
| Column | Type | Notes |
|---|---|---|
| code | varchar(3) | **unique** (`A+` … `O-`) |
| abo_group | varchar(2) | `A`, `B`, `AB`, `O` |
| rh_factor | char(1) | `+` / `-` |

### blood_type_compatibility (no timestamps)
| Column | Type | Notes |
|---|---|---|
| donor_blood_type_id | FK blood_types | cascade |
| recipient_blood_type_id | FK blood_types | cascade, **index** |
| component_group | varchar(20) | enum `ComponentGroup`: `red_cells`, `plasma` |
| | | **unique (donor_blood_type_id, recipient_blood_type_id, component_group)** |

### donors (soft deletes)
| Column | Type | Notes |
|---|---|---|
| user_id | FK users | **unique**, cascade |
| donor_code | varchar(10) | **unique** (`DN-00001`) |
| national_id | char(10) | **unique** |
| blood_type_id | FK blood_types null | restrict, index; empty until the first screening |
| gender | varchar(10) | enum `Gender` |
| date_of_birth | date | |
| weight_kg | decimal(5,2) | |
| city | varchar(100) | **index** (filter) |
| address | varchar(255) null | |
| deferred_until | date null | **index** (eligibility filter) |
| deferral_reason | varchar(255) null | |

### hospitals (soft deletes)
| Column | Type | Notes |
|---|---|---|
| code | varchar(10) | **unique** (`HSP-001`) |
| name | varchar(255) | |
| city | varchar(100) | **index** |
| phone | varchar(20) | |
| email | varchar(255) null | |
| address | varchar(255) null | |
| is_active | boolean default true | **index** |

### blood_drives
| Column | Type | Notes |
|---|---|---|
| title | varchar(255) | |
| location | varchar(255) | |
| city | varchar(100) | **index** |
| starts_at | datetime | **index** |
| ends_at | datetime | |
| capacity | unsigned int | |
| description | text null | |
| status | varchar(20) | enum `BloodDriveStatus`, **index** |
| created_by | FK users | restrict |

### appointments
| Column | Type | Notes |
|---|---|---|
| donor_id | FK donors | cascade (an appointment has no medical value of its own) |
| blood_drive_id | FK blood_drives null | set null; null = main centre |
| scheduled_at | datetime | **index** |
| status | varchar(20) | enum `AppointmentStatus`, **index** |
| notes | text null | |
| handled_by | FK users null | set null |
| | | **index (donor_id, status)** for the "one open appointment" check |

### donations
| Column | Type | Notes |
|---|---|---|
| donor_id | FK donors | restrict |
| appointment_id | FK appointments null | **unique**, set null |
| technician_id | FK users | restrict |
| donated_at | datetime | **index** |
| donation_type | varchar(20) | enum `DonationType`, **index** |
| volume_ml | unsigned smallint | |
| hemoglobin | decimal(4,1) | g/dL |
| systolic, diastolic, pulse | unsigned smallint | |
| temperature | decimal(3,1) | °C |
| weight_kg | decimal(5,2) | |
| status | varchar(20) | enum `DonationStatus`, **index** |
| notes | text null | |
| | | **index (donor_id, status, donated_at)** for the interval rule |

### screenings
| Column | Type | Notes |
|---|---|---|
| donation_id | FK donations | **unique**, cascade |
| tested_by | FK users | restrict |
| tested_at | datetime | |
| blood_type_id | FK blood_types | restrict (confirmed type) |
| hiv, hbv, hcv, syphilis, malaria | boolean default false | reactive flags |
| result | varchar(10) | enum `ScreeningResult`, **index** |
| notes | text null | |

### blood_requests
| Column | Type | Notes |
|---|---|---|
| request_code | varchar(20) | **unique** (`RQ-2026-00001`) |
| hospital_id | FK hospitals | restrict |
| blood_type_id | FK blood_types | restrict (recipient type) |
| component | varchar(20) | enum `BloodComponent`, **index** |
| units_requested | unsigned smallint | |
| urgency | varchar(10) | enum `RequestUrgency`, **index** |
| status | varchar(20) | enum `BloodRequestStatus`, **index** |
| patient_reference | varchar(50) null | |
| needed_by | date | **index** |
| requested_by | FK users | restrict |
| approved_by | FK users null | set null |
| approved_at | datetime null | |
| fulfilled_at | datetime null | |
| rejection_reason | varchar(255) null | *added*, see below |
| notes | text null | |

### blood_units
| Column | Type | Notes |
|---|---|---|
| unit_number | varchar(20) | **unique** (`BU-2026-000001`) |
| donation_id | FK donations | restrict |
| blood_type_id | FK blood_types | restrict |
| component | varchar(20) | enum `BloodComponent` |
| volume_ml | unsigned smallint | |
| collected_at | datetime | |
| expires_at | datetime | **index** |
| status | varchar(20) | enum `BloodUnitStatus` |
| storage_location | varchar(50) null | |
| blood_request_id | FK blood_requests null | set null, index |
| issued_at | datetime null | |
| discarded_at | datetime null | *added*, see below |
| discard_reason | varchar(255) null | |
| | | **index (status, component, blood_type_id)** for stock counts and fulfilment |

### Also used
`notifications` (Laravel database notifications, Phase 6), `personal_access_tokens` (Sanctum), `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` (spatie), `sessions`, `cache`, `jobs`, `password_reset_tokens` (Laravel defaults).

### Changes and additions to SPEC §4
- **Enums are stored as `varchar`, not MySQL `ENUM`.** PHP backed enums in `app/Enums` define the allowed values and Eloquent casts them. Adding a value later then needs no `ALTER TABLE`, and the tests run on SQLite too.
- **`blood_requests.rejection_reason`** added: when an admin rejects a request, the hospital needs to know why, and the request page shows it.
- **`blood_units.discarded_at`** added: with `collected_at`, `issued_at` and `expires_at` it lets the unit page show a status history with dates.
- **Composite indexes** added for the queries that run most: `appointments (donor_id, status)`, `donations (donor_id, status, donated_at)` and `blood_units (status, component, blood_type_id)`.
- **"One open appointment per donor"** (no two pending/confirmed appointments) can't be a plain unique index in MySQL, because cancelled and completed appointments must be allowed many times. It is enforced in the booking service (Phase 4), helped by the `(donor_id, status)` index.
- `blood_type_compatibility` gets its own `id` (simpler for Eloquent) plus the unique index over the three columns.

## 2. Diagram

```mermaid
erDiagram
    users ||--o| donors : "has profile"
    users ||--o{ blood_drives : "created_by"
    users ||--o{ appointments : "handled_by"
    users ||--o{ donations : "technician_id"
    users ||--o{ screenings : "tested_by"
    users ||--o{ blood_requests : "requested_by / approved_by"
    blood_types ||--o{ donors : "blood_type_id"
    blood_types ||--o{ screenings : "confirmed type"
    blood_types ||--o{ blood_units : "blood_type_id"
    blood_types ||--o{ blood_requests : "recipient type"
    blood_types ||--o{ blood_type_compatibility : "donor / recipient type"
    donors ||--o{ appointments : "books"
    donors ||--o{ donations : "gives"
    blood_drives ||--o{ appointments : "at"
    appointments ||--o| donations : "ends in"
    donations ||--o| screenings : "tested by"
    donations ||--o{ blood_units : "split into"
    hospitals ||--o{ blood_requests : "sends"
    blood_requests ||--o{ blood_units : "issued"

    users {
        bigint id PK
        string name
        string email UK
        string phone
        string locale
        boolean is_active
        string telegram_chat_id UK
    }
    blood_types {
        bigint id PK
        string code UK
        string abo_group
        char rh_factor
    }
    blood_type_compatibility {
        bigint id PK
        bigint donor_blood_type_id FK
        bigint recipient_blood_type_id FK
        string component_group
    }
    donors {
        bigint id PK
        bigint user_id FK, UK
        string donor_code UK
        char national_id UK
        bigint blood_type_id FK
        string gender
        date date_of_birth
        decimal weight_kg
        string city
        date deferred_until
        string deferral_reason
        timestamp deleted_at
    }
    hospitals {
        bigint id PK
        string code UK
        string name
        string city
        string phone
        boolean is_active
        timestamp deleted_at
    }
    blood_drives {
        bigint id PK
        string title
        string city
        datetime starts_at
        datetime ends_at
        int capacity
        string status
        bigint created_by FK
    }
    appointments {
        bigint id PK
        bigint donor_id FK
        bigint blood_drive_id FK
        datetime scheduled_at
        string status
        bigint handled_by FK
    }
    donations {
        bigint id PK
        bigint donor_id FK
        bigint appointment_id FK, UK
        bigint technician_id FK
        datetime donated_at
        string donation_type
        int volume_ml
        decimal hemoglobin
        string status
    }
    screenings {
        bigint id PK
        bigint donation_id FK, UK
        bigint tested_by FK
        bigint blood_type_id FK
        boolean hiv
        boolean hbv
        boolean hcv
        boolean syphilis
        boolean malaria
        string result
    }
    blood_units {
        bigint id PK
        string unit_number UK
        bigint donation_id FK
        bigint blood_type_id FK
        string component
        datetime expires_at
        string status
        bigint blood_request_id FK
        datetime issued_at
    }
    blood_requests {
        bigint id PK
        string request_code UK
        bigint hospital_id FK
        bigint blood_type_id FK
        string component
        int units_requested
        string urgency
        string status
        date needed_by
        bigint requested_by FK
        bigint approved_by FK
    }
```

## 3. Why each table exists

**users** holds every login: admins, technicians and donors. Roles come from the spatie tables, not a column, so new roles need no schema change. `email` is unique because it is the login name. `telegram_chat_id` is unique so one Telegram chat links to one account. `is_active` is indexed because every login checks it.

**blood_types** is a lookup table of the 8 ABO/Rh types. Keeping it as a table (not an enum) lets donors, units, screenings and requests point to it with real foreign keys, and lets the compatibility table refer to it. `code` is unique.

**blood_type_compatibility** says which donor type may be given to which recipient type, separately for red cells and for plasma. Fulfilment reads it instead of hard-coding the rules. The unique index over the three columns stops the same rule being stored twice.

**donors** is the medical profile of a donor user (1:1, so `user_id` is unique, and deleting the user deletes the profile). Contact data stays on `users` to avoid duplicates. `donor_code` and `national_id` are unique because staff search by them. `blood_type_id` is nullable because the type is only known after the first passed screening. `deferred_until` is indexed for the "eligible now" filter. Soft deletes keep the history of a removed donor.

**hospitals** are the customers that request blood. `code` is unique (the SOAP service uses it), `city` and `is_active` are indexed for filters. Soft deletes, because old requests still point to the hospital (restrict FK).

**blood_drives** are donation campaigns with a time window and a capacity. Appointments may point to one. The booking service compares the open appointments with `capacity`. `created_by` records the admin who planned it.

**appointments** are donor bookings. The FK to donors cascades because an appointment has no value without its donor. Deleting a drive only clears `blood_drive_id`. The `(donor_id, status)` index supports the "only one pending or confirmed appointment" rule.

**donations** record each collection with the vitals measured that day. `appointment_id` is unique (one donation per appointment) and nullable for walk-ins. The donor and technician FKs are `restrict`, so medical history cannot disappear by accident. The `(donor_id, status, donated_at)` index serves the minimum-interval check.

**screenings** hold the lab results of one donation (`donation_id` unique, so 1:1). The confirmed `blood_type_id` here is what sets the donor's type. Only staff can see this data.

**blood_requests** are hospital orders for a number of units of one component for one recipient type. `request_code` is unique. Units issued are counted from `blood_units` instead of being stored, so the number cannot get out of sync. `rejection_reason` explains rejections.

**blood_units** are the bags in the inventory. Each comes from one donation and, once issued, points to one request. `unit_number` is unique, `expires_at` is indexed for the expiry job and the "expiring soon" lists, and the `(status, component, blood_type_id)` index serves stock counts and fulfilment.
