# API E-Learning SMK Rangas Documentation

## Base URL
```
http://localhost:8000/api/v1
```

## Authentication
All endpoints except `/auth/register` dan `/auth/login` require Sanctum token authentication.

Include token in header:
```
Authorization: Bearer {token}
```

---

## Authentication Endpoints

### 1. Register User
**POST** `/auth/register`

Request:
```json
{
  "username": "student1",
  "first_name": "John",
  "last_name": "Doe",
  "tanggal_lahir": "2006-01-15",
  "jenis_kelamin": "laki-laki",
  "password": "password123",
  "password_confirmation": "password123"
}
```

Response (201):
```json
{
  "message": "User registered successfully",
  "data": {
    "user": {
      "id": 21,
      "username": "student1",
      "first_name": "John",
      "last_name": "Doe",
      "tanggal_lahir": "2006-01-15",
      "jenis_kelamin": "laki-laki",
      "avatar": "avatar_default.png",
      "role": "siswa",
      "created_at": "2026-01-31T10:10:00Z",
      "updated_at": "2026-01-31T10:10:00Z"
    },
    "token": "24|abc123xyz..."
  }
}
```

### 2. Login
**POST** `/auth/login`

Request:
```json
{
  "username": "admin",
  "password": "password"
}
```

Response (200):
```json
{
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "username": "admin",
      "first_name": "Admin",
      "last_name": "Aplikasi",
      "role": "admin",
      ...
    },
    "token": "1|abc123xyz..."
  }
}
```

### 3. Get Profile
**GET** `/auth/profile`

Response (200):
```json
{
  "message": "Profile retrieved successfully",
  "data": { /* user object */ }
}
```

### 4. Update Profile
**PUT** `/auth/profile`

Request:
```json
{
  "first_name": "Johnny",
  "avatar": "https://..."
}
```

### 5. Logout
**POST** `/auth/logout`

Response (200):
```json
{
  "message": "Logout successful"
}
```

---

## Jurusan (Program/Major) Endpoints

### 1. Get All Jurusans
**GET** `/jurusans`

Response (200):
```json
{
  "message": "Jurusans retrieved successfully",
  "data": [
    {
      "id": 1,
      "nama_jurusan": "Teknik Informatika",
      "created_at": "...",
      "updated_at": "..."
    }
  ]
}
```

### 2. Create Jurusan
**POST** `/jurusans`

Request (Admin only):
```json
{
  "nama_jurusan": "Teknik Mesin"
}
```

### 3. Get Single Jurusan
**GET** `/jurusans/{id}`

### 4. Update Jurusan
**PUT** `/jurusans/{id}`

Request:
```json
{
  "nama_jurusan": "Teknik Mesin Updated"
}
```

### 5. Delete Jurusan
**DELETE** `/jurusans/{id}`

---

## Kelas (Class) Endpoints

### 1. Get All Kelas
**GET** `/kelas`

Response:
```json
{
  "message": "Kelas retrieved successfully",
  "data": [
    {
      "id": 1,
      "nama_kelas": "X A",
      "created_at": "...",
      "updated_at": "..."
    }
  ]
}
```

### 2. Get Kelas with Mapels
**GET** `/kelas/{id}`

Response:
```json
{
  "message": "Kelas retrieved successfully",
  "data": {
    "id": 1,
    "nama_kelas": "X A",
    "mapels": [
      {
        "id": 1,
        "nama_mapel": "Matematika",
        ...
      }
    ]
  }
}
```

---

## Mapel (Subject) Endpoints

### 1. Get All Mapels
**GET** `/mapels`

Response:
```json
{
  "message": "Mapels retrieved successfully",
  "data": [
    {
      "id": 1,
      "guru_id": 2,
      "kelas_id": 1,
      "kode_mapel": "MTH0001",
      "nama_mapel": "Matematika",
      "guru": { /* user object */ },
      "kelas": { /* kelas object */ }
    }
  ]
}
```

### 2. Get Mapel with Materis
**GET** `/mapels/{id}`

### 3. Create Mapel
**POST** `/mapels` (Guru/Admin only)

Request:
```json
{
  "guru_id": 2,
  "kelas_id": 1,
  "kode_mapel": "BIO0001",
  "nama_mapel": "Biologi"
}
```

---

## Materi (Learning Material) Endpoints

### 1. Get All Materis
**GET** `/materis?mapel_id=1&status=published&page=1`

Query Parameters:
- `mapel_id` (optional): Filter by subject ID
- `status` (optional): 'draft' or 'published'
- `page` (optional): Pagination

Response:
```json
{
  "message": "Materis retrieved successfully",
  "data": {
    "data": [
      {
        "id": 1,
        "guru_id": 2,
        "mapel_id": 1,
        "judul_materi": "Introduction to Algebra",
        "isi_materi": {
          "paragraf_1": "...",
          "paragraf_2": "..."
        },
        "status": "published",
        "tanggal_dibuat": "2026-01-31",
        "guru": { /* user object */ },
        "mapel": { /* mapel object */ }
      }
    ],
    "current_page": 1,
    "total": 30,
    "per_page": 15,
    "last_page": 2
  }
}
```

### 2. Create Materi
**POST** `/materis` (Guru/Admin only)

Request:
```json
{
  "guru_id": 2,
  "mapel_id": 1,
  "judul_materi": "Introduction to Algebra",
  "isi_materi": {
    "paragraf_1": "First section content...",
    "paragraf_2": "Second section content..."
  },
  "status": "published"
}
```

### 3. Update Materi
**PUT** `/materis/{id}`

### 4. Delete Materi
**DELETE** `/materis/{id}`

---

## Kuis (Quiz) Endpoints

### 1. Get All Kuis
**GET** `/kuis?materi_id=1&status=published&page=1`

Query Parameters:
- `materi_id` (optional): Filter by material ID
- `status` (optional): 'draft' or 'published'
- `page` (optional): Pagination

### 2. Create Kuis
**POST** `/kuis` (Guru/Admin only)

Request:
```json
{
  "materi_id": 1,
  "judul_kuis": "Algebra Basics Quiz",
  "deskripsi_kuis": "Test your understanding of basic algebra",
  "waktu_pengerjaan": 45,
  "passing_grade": 70,
  "status": "published"
}
```

### 3. Get Kuis with Soals and Nilais
**GET** `/kuis/{id}`

### 4. Get Soals for Kuis
**GET** `/kuis/{id}/soals`

Response:
```json
{
  "message": "Soals retrieved successfully",
  "data": [
    {
      "id": 1,
      "kuis_id": 1,
      "pertanyaan": "What is 2+2?",
      "opsi_a": "3",
      "opsi_b": "4",
      "opsi_c": "5",
      "opsi_d": "6",
      "jawaban_benar": "B",
      "created_at": "..."
    }
  ]
}
```

### 5. Update Kuis
**PUT** `/kuis/{id}`

### 6. Delete Kuis
**DELETE** `/kuis/{id}`

---

## Soal (Question) Endpoints

### 1. Get All Soals
**GET** `/soals?kuis_id=1&page=1`

### 2. Create Soal
**POST** `/soals` (Guru/Admin only)

Request:
```json
{
  "kuis_id": 1,
  "pertanyaan": "What is the capital of Indonesia?",
  "opsi_a": "Bandung",
  "opsi_b": "Jakarta",
  "opsi_c": "Surabaya",
  "opsi_d": "Medan",
  "jawaban_benar": "B"
}
```

### 3. Update Soal
**PUT** `/soals/{id}`

### 4. Delete Soal
**DELETE** `/soals/{id}`

---

## Nilai (Score) Endpoints

### 1. Get All Nilais
**GET** `/nilais?siswa_id=5&kuis_id=1&page=1`

### 2. Get Nilais by Student
**GET** `/nilais/siswa/{student_id}`

Response:
```json
{
  "message": "Nilais retrieved successfully",
  "data": [
    {
      "id": 1,
      "siswa_id": 5,
      "kuis_id": 1,
      "nilai": 85,
      "tanggal_pekerjaan": "2026-01-31",
      "durasi_pengerjaan": "35 menit",
      "grade": "B",
      "status": "lulus",
      "siswa": { /* user object */ },
      "kuis": { /* kuis object */ }
    }
  ]
}
```

### 3. Submit Kuis (Calculate Score)
**POST** `/kuis/{quiz_id}/submit`

Request:
```json
{
  "siswa_id": 5,
  "jawaban": {
    "1": "B",
    "2": "C",
    "3": "A",
    "4": "D",
    "5": "B"
  },
  "durasi_pengerjaan": "38 menit"
}
```

Response (200):
```json
{
  "message": "Kuis submitted successfully",
  "data": {
    "nilai": 80,
    "benar": 4,
    "total": 5,
    "grade": "B",
    "status": "lulus",
    "record": {
      "id": 51,
      "siswa_id": 5,
      "kuis_id": 1,
      "nilai": 80,
      "tanggal_pekerjaan": "2026-01-31",
      "durasi_pengerjaan": "38 menit",
      "grade": "B",
      "status": "lulus"
    }
  }
}
```

---

## Response Format

### Success Response
```json
{
  "message": "Operation successful",
  "data": { /* data */ }
}
```

### Error Response (Validation)
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "username": ["The username field is required."],
    "password": ["The password must be at least 6 characters."]
  }
}
```

### Error Response (Unauthorized)
```json
{
  "message": "Unauthenticated."
}
```

Status Code: 401

---

## Default Test Credentials

**Admin User:**
- Username: `admin`
- Password: `password`
- Role: `admin`

**Test Teacher (Guru):**
- Username: Refer to seed data
- Password: `password`
- Role: `guru`

**Test Student (Siswa):**
- Username: Refer to seed data
- Password: `password`
- Role: `siswa`

---

## Testing with cURL

### Register
```bash
curl -X POST http://localhost:8000/api/v1/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "username": "newuser",
    "first_name": "New",
    "last_name": "User",
    "tanggal_lahir": "2005-05-15",
    "jenis_kelamin": "perempuan",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

### Login
```bash
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "username": "admin",
    "password": "password"
  }'
```

### Get Jurusans (with token)
```bash
curl -X GET http://localhost:8000/api/v1/jurusans \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Accept: application/json"
```

### Get All Materis with Filter
```bash
curl -X GET "http://localhost:8000/api/v1/materis?mapel_id=1&status=published" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -H "Accept: application/json"
```

---

## Common Status Codes

- **200**: OK - Request successful
- **201**: Created - Resource created successfully
- **400**: Bad Request - Invalid input
- **401**: Unauthorized - Missing or invalid token
- **403**: Forbidden - User not authorized for this action
- **404**: Not Found - Resource not found
- **422**: Unprocessable Entity - Validation failed
- **500**: Internal Server Error

---

## Next Steps

1. Test all endpoints using Postman or cURL
2. Implement role-based authorization middleware
3. Add file upload for avatar and thumbnail
4. Implement pagination for all list endpoints
5. Add filtering and sorting options
6. Create Android app to consume this API
