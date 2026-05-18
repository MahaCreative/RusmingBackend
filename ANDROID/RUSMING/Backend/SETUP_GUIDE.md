# Backend API - E-Learning SMK Rangas

**Aplikasi E-Learning untuk Sekolah Menengah Kejuruan Negeri 1 Rangas**

## 📋 Overview

Backend API untuk aplikasi e-learning mobile yang dibangun menggunakan Laravel 11 dengan fitur:
- ✅ Authentication dengan Laravel Sanctum
- ✅ RESTful API endpoints
- ✅ Database seeding dengan Faker
- ✅ Role-based access control (Admin, Guru, Siswa)
- ✅ Quiz management system
- ✅ Score calculation

## 🚀 Quick Start

### Prerequisites
- PHP 8.2 atau lebih baru
- Composer
- SQLite (sudah included)

### Installation

1. **Clone Repository**
```bash
cd d:\PROGRAM\ANDROID\RUSMING\Backend
```

2. **Install Dependencies**
```bash
composer install
```

3. **Setup Environment**
```bash
# File .env sudah ada, pastikan:
APP_URL=http://localhost:8000
DB_CONNECTION=sqlite
```

4. **Generate Encryption Key** (jika belum)
```bash
php artisan key:generate
```

5. **Run Migrations & Seeding**
```bash
php artisan migrate:fresh --seed
```

Ini akan:
- Membuat database schema
- Seed sample data:
  - 1 Admin user
  - 5 Teacher (Guru) users
  - 20 Student (Siswa) users
  - 3 Jurusans (Programs)
  - 6 Kelas (Classes)
  - 12 Mapels (Subjects)
  - 30 Materis (Learning materials)
  - 15 Kuis (Quizzes) dengan soals
  - 50 Nilai (Scores)

6. **Start Development Server**
```bash
php artisan serve --port=8000
```

Server akan berjalan di: `http://localhost:8000`

## 🔐 Default Test Credentials

| Role | Username | Password |
|------|----------|----------|
| Admin | admin | password |
| Guru (Teacher) | Lihat database | password |
| Siswa (Student) | Lihat database | password |

Untuk melihat daftar users, buka file database atau gunakan:
```bash
php artisan tinker
>>> App\Models\User::all();
```

## 📚 API Documentation

Full API documentation tersedia di [API_DOCUMENTATION.md](./API_DOCUMENTATION.md)

### Base URL
```
http://localhost:8000/api/v1
```

### Main Endpoints

**Authentication:**
- `POST /auth/register` - Register user
- `POST /auth/login` - Login user
- `GET /auth/profile` - Get current user profile
- `PUT /auth/profile` - Update profile
- `POST /auth/logout` - Logout

**Data Management:**
- `GET/POST /jurusans` - Jurusan management
- `GET/POST /kelas` - Kelas management
- `GET/POST /mapels` - Mapel management
- `GET/POST /materis` - Materi management
- `GET/POST /kuis` - Kuis management
- `GET/POST /soals` - Soal management
- `GET/POST /nilais` - Nilai management

**Special:**
- `GET /kuis/{id}/soals` - Get all questions for a quiz
- `POST /kuis/{id}/submit` - Submit quiz answers and calculate score
- `GET /nilais/siswa/{id}` - Get all scores for a student

## 🧪 Testing with Postman

### Import Collection
1. Buka Postman
2. Click **Import** → **Upload Files**
3. Select `E-Learning-API.postman_collection.json`

### Set Variables
1. Buka collection settings
2. Set variables:
   - `base_url`: `http://localhost:8000/api/v1`
   - `token`: (diisi setelah login)

### Quick Test Flow
1. **Login** dengan username: `admin`, password: `password`
2. Copy token dari response
3. Paste ke collection variable `token`
4. Test other endpoints

## 🔨 Project Structure

```
Backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── Api/              # API Controllers
│   │   │       ├── AuthController.php
│   │   │       ├── JurusanController.php
│   │   │       ├── KelasController.php
│   │   │       ├── MapelController.php
│   │   │       ├── MateriController.php
│   │   │       ├── KuisController.php
│   │   │       ├── SoalController.php
│   │   │       └── NilaiController.php
│   │   └── Resources/            # API Response Resources
│   └── Models/                   # Eloquent Models
│       ├── User.php
│       ├── Jurusan.php
│       ├── Kelas.php
│       ├── Mapel.php
│       ├── Materi.php
│       ├── Kuis.php
│       ├── Soal.php
│       └── Nilai.php
├── database/
│   ├── factories/               # Model Factories
│   ├── migrations/              # Database Migrations
│   └── seeders/                 # Database Seeders
├── routes/
│   ├── api.php                  # API Routes
│   └── web.php                  # Web Routes
├── config/
│   └── sanctum.php              # Sanctum Configuration
├── API_DOCUMENTATION.md         # Full API docs
├── E-Learning-API.postman_collection.json
└── README.md                    # This file
```

## 🗄️ Database Schema

### Users Table
```sql
- id (PK)
- username (UNIQUE)
- first_name
- last_name
- tanggal_lahir
- jenis_kelamin (laki-laki, perempuan)
- avatar
- password
- role (admin, guru, siswa)
- timestamps
```

### Jurusans Table
```sql
- id (PK)
- nama_jurusan (UNIQUE)
- timestamps
```

### Kelas Table
```sql
- id (PK)
- nama_kelas (UNIQUE)
- timestamps
```

### Mapels Table
```sql
- id (PK)
- guru_id (FK to users)
- kelas_id (FK to kelas)
- kode_mapel (UNIQUE)
- nama_mapel
- timestamps
```

### Materis Table
```sql
- id (PK)
- guru_id (FK to users)
- mapel_id (FK to mapels)
- judul_materi
- isi_materi (JSON)
- tanggal_dibuat
- tanggal_diperbarui
- status (draft, published)
- thumbnail
- timestamps
```

### Kuis Table
```sql
- id (PK)
- materi_id (FK to materis)
- judul_kuis
- deskripsi_kuis
- tanggal_dibuat
- tanggal_diperbarui
- status (draft, published)
- waktu_pengerjaan (minutes)
- jumlah_soal
- passing_grade
- thumbnail
- kode_kuis (UNIQUE)
- timestamps
```

### Soals Table
```sql
- id (PK)
- kuis_id (FK to kuis)
- pertanyaan
- opsi_a, opsi_b, opsi_c, opsi_d
- jawaban_benar (A, B, C, D)
- timestamps
```

### Nilais Table
```sql
- id (PK)
- siswa_id (FK to users)
- kuis_id (FK to kuis)
- nilai (0-100)
- tanggal_pekerjaan
- durasi_pengerjaan
- grade (A, B, C, D, E)
- status (lulus, gagal)
- timestamps
```

## 🛠️ Useful Artisan Commands

```bash
# View all users
php artisan tinker
>>> App\Models\User::all();

# Fresh database with seeding
php artisan migrate:fresh --seed

# Reset migrations only
php artisan migrate:reset

# Create a new model with migration
php artisan make:model ModelName -m

# Create a new controller
php artisan make:controller ControllerName

# List all routes
php artisan route:list --path=api

# Clear all caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear

# Run tests
php artisan test
```

## 🔑 Authentication

Aplikasi menggunakan **Laravel Sanctum** untuk API authentication.

### Login Flow
1. Send POST request ke `/auth/login` dengan username dan password
2. Terima token dari response
3. Include token di setiap request: `Authorization: Bearer {token}`

### Token Management
- Token stored di `personal_access_tokens` table
- Token dapat di-revoke dengan logout
- Token tidak expire by default (bisa di-set di config)

## ✨ Features Breakdown

### 1. User Management
- Register new student
- Login authentication
- Profile view & update
- Role-based access (Admin, Guru, Siswa)

### 2. Curriculum Structure
- **Jurusan**: Program/Major (e.g., Teknik Informatika)
- **Kelas**: Class/Grade (e.g., X A, XI B)
- **Mapel**: Subject (e.g., Matematika)

### 3. Learning Materials
- **Materi**: Learning content dengan JSON structure
- Support for draft & published status
- Organized by subject

### 4. Quiz System
- **Kuis**: Quiz containers
- **Soal**: Multiple choice questions (4 options)
- Auto-score calculation
- Grade assignment (A-E)
- Pass/Fail determination

### 5. Score Tracking
- **Nilai**: Student quiz scores
- Automatic grade calculation
- Duration tracking
- Status recording

## 🚨 Important Notes

1. **Database**: Menggunakan SQLite (file: `database/database.sqlite`)
2. **Seeding**: Setiap `migrate:fresh` akan reset database & seed ulang
3. **Timestamps**: Semua table punya `created_at` dan `updated_at`
4. **Soft Deletes**: Belum diimplementasi (bisa ditambahkan)
5. **File Upload**: Belum fully implemented, ready for extension

## 📦 Dependencies

Key packages:
- **laravel/framework**: ^11.0
- **laravel/sanctum**: ^4.0 (API Authentication)
- **laravel/tinker**: Development console
- **pestphp/pest**: Testing framework
- **faker**: Data generation

## 🔄 Workflow untuk Android Developer

1. **Get Token**: Login dengan credentials
2. **Fetch Data**: Get materials, classes, subjects
3. **Display**: Show to user in UI
4. **Submit Quiz**: Send answers & get score
5. **View Results**: Show score & grade

Contoh flow untuk Quiz:
```
1. GET /kelas → Display available classes
2. GET /mapels?kelas_id=1 → Display subjects for class
3. GET /materis?mapel_id=1 → Display materials for subject
4. GET /kuis?materi_id=1 → Display quizzes for material
5. GET /kuis/1/soals → Display questions
6. POST /kuis/1/submit → Submit answers
7. GET /nilais/siswa/{id} → Display student scores
```

## 🐛 Troubleshooting

### Database Lock Error
```bash
rm database/database.sqlite
php artisan migrate:fresh --seed
```

### Token Invalid
- Pastikan token di-copy dengan benar
- Token tidak boleh ada whitespace
- Gunakan format: `Bearer {token}`

### CORS Issues
- Konfigurasi sudah default memperbolehkan semua origins
- Untuk production, update di `config/cors.php`

### 404 Not Found
- Check route dengan: `php artisan route:list --path=api`
- Pastikan URL dan method (GET/POST/PUT/DELETE) benar

## 📝 Next Steps

1. ✅ Backend API - DONE
2. ⏳ Android App Development
3. ⏳ Frontend Web Dashboard (optional)
4. ⏳ Role-based authorization middleware
5. ⏳ File upload for avatars & thumbnails
6. ⏳ Advanced filtering & search
7. ⏳ Analytics dashboard

## 📞 Support

Untuk pertanyaan atau issues, refer ke [API_DOCUMENTATION.md](./API_DOCUMENTATION.md)

---

**Created**: January 31, 2026
**Last Updated**: January 31, 2026
