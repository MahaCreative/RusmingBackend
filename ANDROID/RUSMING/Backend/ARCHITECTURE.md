# 🎨 Backend Project Architecture Overview

## System Architecture Diagram

```
┌─────────────────────────────────────────────────────────────┐
│                      ANDROID CLIENT                          │
│  (akan dikembangkan - menggunakan API di bawah)             │
└─────────────────────────────────────────────────────────────┘
                              ↑
                              │ HTTP/REST
                              ↓
┌─────────────────────────────────────────────────────────────┐
│                     LARAVEL API (Backend)                    │
│                                                              │
│  ┌─────────────────────────────────────────────────────┐   │
│  │           Routes (routes/api.php)                    │   │
│  │  ┌──────────────────────────────────────────────┐   │   │
│  │  │ /api/v1/auth/*           [Public Routes]    │   │   │
│  │  │ /api/v1/*                [Protected Routes] │   │   │
│  │  └──────────────────────────────────────────────┘   │   │
│  └─────────────────────────────────────────────────────┘   │
│                            ↓                                │
│  ┌─────────────────────────────────────────────────────┐   │
│  │       API Controllers (app/Http/Controllers/Api/)   │   │
│  │  ┌──────────┬──────────┬──────────┬──────────────┐  │   │
│  │  │ Auth     │ Jurusan  │ Kelas    │ Mapel        │  │   │
│  │  │ Materi   │ Kuis     │ Soal     │ Nilai        │  │   │
│  │  └──────────┴──────────┴──────────┴──────────────┘  │   │
│  └─────────────────────────────────────────────────────┘   │
│                            ↓                                │
│  ┌─────────────────────────────────────────────────────┐   │
│  │         Models (app/Models/)                        │   │
│  │  ┌──────────┬──────────┬──────────┬──────────────┐  │   │
│  │  │ User     │ Jurusan  │ Kelas    │ Mapel        │  │   │
│  │  │ Materi   │ Kuis     │ Soal     │ Nilai        │  │   │
│  │  └──────────┴──────────┴──────────┴──────────────┘  │   │
│  └─────────────────────────────────────────────────────┘   │
│                            ↓                                │
│  ┌─────────────────────────────────────────────────────┐   │
│  │         Sanctum (Authentication)                    │   │
│  │         Token-based API Authentication              │   │
│  └─────────────────────────────────────────────────────┘   │
│                            ↓                                │
│  ┌─────────────────────────────────────────────────────┐   │
│  │       Database Layer (SQLite)                       │   │
│  │  ┌──────────┬──────────┬──────────┬──────────────┐  │   │
│  │  │ users    │ jurusans │ kelas    │ mapels       │  │   │
│  │  │ materis  │ kuis     │ soals    │ nilais       │  │   │
│  │  │ personal_access_tokens (Sanctum)              │  │   │
│  │  └──────────┴──────────┴──────────┴──────────────┘  │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

---

## Data Flow Diagram

### 1. Authentication Flow
```
┌────────────┐          POST /auth/login          ┌──────────────┐
│   Client   │ ──────────────────────────────────→ │ AuthController│
│            │                                     │              │
│            │ ←────────────────────────────────── │              │
│            │      {token, user}                  │              │
│ (token)    │                                     └──────────────┘
└────────────┘
     ↓
[Store in SharedPreferences]
     ↓
┌────────────┐    GET /auth/profile    ┌──────────────┐
│   Client   │ ──────────────────────→ │ AuthController│
│ (with token)                         │              │
│            │ ←────────────────────── │              │
│            │    {user profile}       │              │
└────────────┘                         └──────────────┘
```

### 2. Quiz Submission Flow
```
┌────────────┐  GET /kuis/1/soals  ┌──────────────┐
│   Client   │ ──────────────────→ │ KuisController│ → Database
│            │ ←──────────────────  │              │
│ [Display   │  {[soal1,soal2...]} │              │
│  Questions]│                      └──────────────┘
└────────────┘
     ↓
[Student answers questions]
     ↓
┌────────────┐  POST /kuis/1/submit  ┌──────────────┐
│   Client   │ ──────────────────────→ │ NilaiController│ → Database
│            │                         │              │
│            │ ←────────────────────── │              │
│ [Show      │ {nilai, grade, status} │ [Calculate] │
│  Results]  │                         └──────────────┘
└────────────┘
```

### 3. Get Materials Flow
```
┌────────────┐  GET /materis?mapel_id=1  ┌──────────────┐
│   Client   │ ────────────────────────→ │ MateriController
│            │                           │
│            │ ←──────────────────────── │
│ [Display   │ {[materi1, materi2...]}   │ [Query from
│  Materials]│                           │  Database]
└────────────┘                           └──────────────┘
```

---

## Database Relationship Diagram

```
┌─────────────┐
│   USERS     │  (1 Admin + 5 Guru + 20 Siswa)
├─────────────┤
│ id (PK)     │
│ username    │
│ password    │
│ role        │ ───────┐
│ first_name  │        │
│ last_name   │        │
│ avatar      │        │
└─────────────┘        │
        │              │
        │ (Guru)       │ (Siswa)
        │              │
        ↓              │
┌──────────────┐       │
│   MAPELS     │       │
├──────────────┤       │
│ id (PK)      │       │
│ guru_id (FK) │───────┴─(teaches)
│ kelas_id (FK)│
│ nama_mapel   │
└──────────────┘
        ↓
     (has)
        ↓
┌──────────────┐
│   MATERIS    │  (30 materials)
├──────────────┤
│ id (PK)      │
│ guru_id (FK) │─────────(written by)───→ Users
│ mapel_id (FK)│
│ judul_materi │
│ isi_materi   │
│ status       │ (draft/published)
└──────────────┘
        ↓
     (has)
        ↓
┌──────────────┐
│    KUIS      │  (15 quizzes)
├──────────────┤
│ id (PK)      │
│ materi_id(FK)│
│ judul_kuis   │
│ waktu        │
│ passing_grad │
│ status       │ (draft/published)
└──────────────┘
        │
        ├──(has)──→ ┌──────────────┐
        │           │    SOALS     │  (75-150 questions)
        │           ├──────────────┤
        │           │ id (PK)      │
        │           │ kuis_id (FK) │
        │           │ pertanyaan   │
        │           │ opsi_a/b/c/d │
        │           │ jawaban_benar│
        │           └──────────────┘
        │
        └──(has)──→ ┌──────────────┐
                    │   NILAIS     │  (50 scores)
                    ├──────────────┤
                    │ id (PK)      │
                    │ siswa_id (FK)│─(student)──→ Users
                    │ kuis_id (FK) │
                    │ nilai        │
                    │ grade        │
                    │ status       │ (lulus/gagal)
                    └──────────────┘

┌─────────────┐
│  JURUSANS   │  (3 programs)
├─────────────┤
│ id (PK)     │
│ nama_jurusan│
└─────────────┘
        ↓
     (has)
        ↓
┌─────────────┐
│   KELAS     │  (6 classes)
├─────────────┤
│ id (PK)     │
│ nama_kelas  │
└─────────────┘
        ↓
     (has)
        ↓
    MAPELS (shown above)
```

---

## API Endpoint Tree

```
/api/v1/
├── Authentication
│   ├── POST   /auth/register        (public)
│   ├── POST   /auth/login           (public)
│   ├── GET    /auth/profile         (protected)
│   ├── PUT    /auth/profile         (protected)
│   └── POST   /auth/logout          (protected)
│
├── Jurusans (Programs)
│   ├── GET    /jurusans             (list all)
│   ├── POST   /jurusans             (create)
│   ├── GET    /jurusans/{id}        (show)
│   ├── PUT    /jurusans/{id}        (update)
│   └── DELETE /jurusans/{id}        (delete)
│
├── Kelas (Classes)
│   ├── GET    /kelas
│   ├── POST   /kelas
│   ├── GET    /kelas/{id}
│   ├── PUT    /kelas/{id}
│   └── DELETE /kelas/{id}
│
├── Mapels (Subjects)
│   ├── GET    /mapels
│   ├── POST   /mapels
│   ├── GET    /mapels/{id}
│   ├── PUT    /mapels/{id}
│   └── DELETE /mapels/{id}
│
├── Materis (Materials)
│   ├── GET    /materis              (with filters: mapel_id, status, page)
│   ├── POST   /materis              (create)
│   ├── GET    /materis/{id}         (with relations)
│   ├── PUT    /materis/{id}         (update)
│   └── DELETE /materis/{id}         (delete)
│
├── Kuis (Quizzes)
│   ├── GET    /kuis                 (with filters: materi_id, status)
│   ├── POST   /kuis                 (create)
│   ├── GET    /kuis/{id}            (with soals & nilais)
│   ├── PUT    /kuis/{id}            (update)
│   ├── DELETE /kuis/{id}            (delete)
│   └── GET    /kuis/{id}/soals      (get questions)
│
├── Soals (Questions)
│   ├── GET    /soals                (with kuis filter)
│   ├── POST   /soals                (create)
│   ├── GET    /soals/{id}           (show)
│   ├── PUT    /soals/{id}           (update)
│   └── DELETE /soals/{id}           (delete)
│
├── Nilais (Scores)
│   ├── GET    /nilais               (list all scores)
│   ├── POST   /nilais               (create)
│   ├── GET    /nilais/{id}          (show)
│   ├── PUT    /nilais/{id}          (update)
│   ├── DELETE /nilais/{id}          (delete)
│   ├── GET    /nilais/siswa/{id}    (student's scores)
│   └── POST   /kuis/{id}/submit     (submit quiz & calculate)
│
└── Status Codes
    ├── 200 - OK
    ├── 201 - Created
    ├── 400 - Bad Request
    ├── 401 - Unauthorized
    ├── 403 - Forbidden
    ├── 404 - Not Found
    ├── 422 - Unprocessable Entity
    └── 500 - Internal Error
```

---

## File Structure

```
Backend/
├── app/
│   ├── Http/
│   │   └── Controllers/
│   │       └── Api/
│   │           ├── AuthController.php        (5 endpoints)
│   │           ├── JurusanController.php     (5 endpoints)
│   │           ├── KelasController.php       (5 endpoints)
│   │           ├── MapelController.php       (5 endpoints)
│   │           ├── MateriController.php      (5 endpoints)
│   │           ├── KuisController.php        (6 endpoints)
│   │           ├── SoalController.php        (5 endpoints)
│   │           └── NilaiController.php       (7 endpoints)
│   │
│   └── Models/
│       ├── User.php          (hasMany: mapels, materis, nilais)
│       ├── Jurusan.php       (hasMany: kelas)
│       ├── Kelas.php         (hasMany: mapels)
│       ├── Mapel.php         (belongsTo: guru, kelas | hasMany: materis)
│       ├── Materi.php        (belongsTo: guru, mapel | hasMany: kuis)
│       ├── Kuis.php          (belongsTo: materi | hasMany: soals, nilais)
│       ├── Soal.php          (belongsTo: kuis)
│       └── Nilai.php         (belongsTo: siswa, kuis)
│
├── database/
│   ├── factories/
│   │   ├── UserFactory.php
│   │   ├── JurusanFactory.php
│   │   ├── KelasFactory.php
│   │   ├── MapelFactory.php
│   │   ├── MateriFactory.php
│   │   ├── KuisFactory.php
│   │   ├── SoalFactory.php
│   │   └── NilaiFactory.php
│   │
│   ├── migrations/
│   │   ├── *_create_users_table.php
│   │   ├── *_create_jurusans_table.php
│   │   ├── *_create_kelas_table.php
│   │   ├── *_create_mapels_table.php
│   │   ├── *_create_materis_table.php
│   │   ├── *_create_kuis_table.php
│   │   ├── *_create_soals_table.php
│   │   ├── *_create_nilais_table.php
│   │   └── *_create_personal_access_tokens_table.php
│   │
│   └── seeders/
│       └── DatabaseSeeder.php
│
├── routes/
│   ├── api.php               (API routes definition)
│   └── web.php               (web routes)
│
├── config/
│   ├── app.php
│   ├── auth.php
│   ├── database.php
│   └── sanctum.php           (API authentication config)
│
├── storage/
│   └── database.sqlite       (SQLite database file)
│
├── Documentation/
│   ├── DOCUMENTATION.md              (this document - overview)
│   ├── SETUP_GUIDE.md                (installation guide)
│   ├── API_DOCUMENTATION.md          (API reference)
│   ├── COMPLETION_SUMMARY.md         (project checklist)
│   ├── ENDPOINTS_CHECKLIST.md        (verification)
│   ├── ANDROID_INTEGRATION.md        (Android dev guide)
│   └── E-Learning-API.postman_collection.json
│
└── README.md
```

---

## Development Workflow

```
1. Database Design
   └─→ 8 Tables with relationships

2. Model Creation
   └─→ 8 Models with relationships & factories

3. API Routes
   └─→ 26 endpoints organized by resource

4. Controllers
   └─→ 8 Controllers with CRUD + custom actions

5. Authentication
   └─→ Sanctum token-based auth

6. Seeding
   └─→ 26 users + 30 materials + 15 quizzes

7. Documentation
   └─→ Complete API docs + guides

8. Testing
   └─→ Postman collection ready
```

---

## Technology Stack

```
Backend:
  - Framework: Laravel 11
  - Language: PHP 8.2+
  - Database: SQLite
  - Authentication: Sanctum
  - Testing: Pest

Frontend (Future):
  - Android: Kotlin/Java with Retrofit
  - or Web: React/Vue/Laravel Blade

Deployment:
  - Server: Any PHP 8.2+ compatible hosting
  - Database: MySQL/PostgreSQL (for production)
  - Docker: Can be containerized
```

---

## Security Architecture

```
┌──────────────┐
│    Client    │
└──────────────┘
       ↓
   [Request]
       ↓
┌──────────────────────────────┐
│  1. Validate Input           │
│  - Required fields           │
│  - Data types                │
│  - Format validation         │
└──────────────────────────────┘
       ↓
┌──────────────────────────────┐
│  2. Authentication (Sanctum) │
│  - Check token valid         │
│  - Verify user identity      │
│  - Return 401 if invalid     │
└──────────────────────────────┘
       ↓
┌──────────────────────────────┐
│  3. Authorization            │
│  - Check user role           │
│  - Verify permissions        │
│  - Return 403 if denied      │
└──────────────────────────────┘
       ↓
┌──────────────────────────────┐
│  4. Business Logic           │
│  - Process request           │
│  - Update database           │
│  - Return data               │
└──────────────────────────────┘
       ↓
   [Response]
       ↓
┌──────────────┐
│    Client    │
└──────────────┘
```

---

**Architecture Overview | E-Learning SMK Rangas Backend | 2026**
