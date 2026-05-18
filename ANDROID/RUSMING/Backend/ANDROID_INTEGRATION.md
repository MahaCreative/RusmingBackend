# Android Developer - Quick Start Guide

Panduan cepat untuk mengintegrasikan API Backend dengan Aplikasi Android E-Learning SMK Rangas.

## 🚀 Quick Setup (Backend)

Untuk menjalankan backend API:

```bash
cd Backend
composer install
php artisan migrate:fresh --seed
php artisan serve --port=8000
```

API akan berjalan di: `http://localhost:8000/api/v1`

---

## 📱 Android Integration Steps

### 1. Add Dependencies (build.gradle)

```gradle
dependencies {
    // Retrofit for API calls
    implementation 'com.squareup.retrofit2:retrofit:2.9.0'
    implementation 'com.squareup.retrofit2:converter-gson:2.9.0'
    implementation 'com.squareup.okhttp3:logging-interceptor:4.10.0'
    
    // Coroutines for async
    implementation 'org.jetbrains.kotlinx:kotlinx-coroutines-android:1.7.1'
    
    // SharedPreferences for token storage
    implementation 'androidx.security:security-crypto:1.1.0-alpha06'
    
    // GSON
    implementation 'com.google.code.gson:gson:2.10.1'
}
```

### 2. Create API Service Interface

```kotlin
interface ELearningService {
    // Auth
    @POST("auth/register")
    suspend fun register(
        @Body request: RegisterRequest
    ): ApiResponse<LoginResponse>
    
    @POST("auth/login")
    suspend fun login(
        @Body request: LoginRequest
    ): ApiResponse<LoginResponse>
    
    @GET("auth/profile")
    suspend fun getProfile(
        @Header("Authorization") token: String
    ): ApiResponse<User>
    
    // Jurusans
    @GET("jurusans")
    suspend fun getJurusans(
        @Header("Authorization") token: String
    ): ApiResponse<List<Jurusan>>
    
    // Kelas
    @GET("kelas")
    suspend fun getKelas(
        @Header("Authorization") token: String
    ): ApiResponse<List<Kelas>>
    
    // Mapels
    @GET("mapels")
    suspend fun getMapels(
        @Header("Authorization") token: String
    ): ApiResponse<List<Mapel>>
    
    // Materis
    @GET("materis")
    suspend fun getMateris(
        @Query("mapel_id") mapelId: Int?,
        @Query("status") status: String?,
        @Query("page") page: Int,
        @Header("Authorization") token: String
    ): ApiResponse<PaginatedResponse<Materi>>
    
    @GET("materis/{id}")
    suspend fun getMateriDetail(
        @Path("id") id: Int,
        @Header("Authorization") token: String
    ): ApiResponse<Materi>
    
    // Kuis
    @GET("kuis")
    suspend fun getKuis(
        @Query("materi_id") materiId: Int?,
        @Query("status") status: String?,
        @Header("Authorization") token: String
    ): ApiResponse<PaginatedResponse<Kuis>>
    
    @GET("kuis/{id}/soals")
    suspend fun getSoals(
        @Path("id") kuisId: Int,
        @Header("Authorization") token: String
    ): ApiResponse<List<Soal>>
    
    @POST("kuis/{id}/submit")
    suspend fun submitKuis(
        @Path("id") kuisId: Int,
        @Body request: SubmitKuisRequest,
        @Header("Authorization") token: String
    ): ApiResponse<SubmitKuisResponse>
    
    // Nilai
    @GET("nilais/siswa/{id}")
    suspend fun getStudentScores(
        @Path("id") studentId: Int,
        @Header("Authorization") token: String
    ): ApiResponse<PaginatedResponse<Nilai>>
}
```

### 3. Create Request/Response Models

```kotlin
// Auth
data class RegisterRequest(
    val username: String,
    val first_name: String,
    val last_name: String,
    val tanggal_lahir: String,
    val jenis_kelamin: String,
    val password: String,
    val password_confirmation: String
)

data class LoginRequest(
    val username: String,
    val password: String
)

data class LoginResponse(
    val user: User,
    val token: String
)

// Models
data class User(
    val id: Int,
    val username: String,
    val first_name: String,
    val last_name: String,
    val tanggal_lahir: String,
    val jenis_kelamin: String,
    val avatar: String,
    val role: String
)

data class Jurusan(
    val id: Int,
    val nama_jurusan: String
)

data class Kelas(
    val id: Int,
    val nama_kelas: String
)

data class Mapel(
    val id: Int,
    val guru_id: Int,
    val kelas_id: Int,
    val kode_mapel: String,
    val nama_mapel: String,
    val guru: User?,
    val kelas: Kelas?
)

data class Materi(
    val id: Int,
    val guru_id: Int,
    val mapel_id: Int,
    val judul_materi: String,
    val isi_materi: Map<String, String>,
    val status: String,
    val tanggal_dibuat: String,
    val guru: User?,
    val mapel: Mapel?
)

data class Kuis(
    val id: Int,
    val materi_id: Int,
    val judul_kuis: String,
    val deskripsi_kuis: String?,
    val waktu_pengerjaan: Int,
    val passing_grade: Int,
    val status: String,
    val kode_kuis: String,
    val jumlah_soal: Int
)

data class Soal(
    val id: Int,
    val kuis_id: Int,
    val pertanyaan: String,
    val opsi_a: String,
    val opsi_b: String,
    val opsi_c: String,
    val opsi_d: String,
    val jawaban_benar: String? = null  // null untuk student view
)

data class Nilai(
    val id: Int,
    val siswa_id: Int,
    val kuis_id: Int,
    val nilai: Int,
    val tanggal_pekerjaan: String,
    val durasi_pengerjaan: String,
    val grade: String,
    val status: String
)

data class SubmitKuisRequest(
    val siswa_id: Int,
    val jawaban: Map<String, String>,  // soal_id -> jawaban (A/B/C/D)
    val durasi_pengerjaan: String
)

data class SubmitKuisResponse(
    val nilai: Int,
    val benar: Int,
    val total: Int,
    val grade: String,
    val status: String,
    val record: Nilai
)

// Generic Response Wrapper
data class ApiResponse<T>(
    val message: String,
    val data: T
)

data class PaginatedResponse<T>(
    val data: List<T>,
    val current_page: Int,
    val total: Int,
    val per_page: Int,
    val last_page: Int
)
```

### 4. Setup Retrofit Client

```kotlin
object RetrofitClient {
    private const val BASE_URL = "http://192.168.x.x:8000/api/v1/"  // Update dengan IP computer
    
    fun getELearningService(token: String? = null): ELearningService {
        val httpClient = OkHttpClient.Builder()
        
        // Add logging interceptor for debugging
        val loggingInterceptor = HttpLoggingInterceptor()
        loggingInterceptor.level = HttpLoggingInterceptor.Level.BODY
        httpClient.addInterceptor(loggingInterceptor)
        
        // Add token if available
        if (token != null) {
            httpClient.addInterceptor { chain ->
                val request = chain.request().newBuilder()
                    .addHeader("Authorization", "Bearer $token")
                    .build()
                chain.proceed(request)
            }
        }
        
        return Retrofit.Builder()
            .baseUrl(BASE_URL)
            .client(httpClient.build())
            .addConverterFactory(GsonConverterFactory.create())
            .build()
            .create(ELearningService::class.java)
    }
}
```

### 5. Token Management (SharedPreferences)

```kotlin
class TokenManager(context: Context) {
    private val sharedPreferences = context.getSharedPreferences("auth", Context.MODE_PRIVATE)
    
    fun saveToken(token: String) {
        sharedPreferences.edit {
            putString("token", token)
        }
    }
    
    fun getToken(): String? {
        return sharedPreferences.getString("token", null)
    }
    
    fun clearToken() {
        sharedPreferences.edit {
            remove("token")
        }
    }
    
    fun isLoggedIn(): Boolean {
        return getToken() != null
    }
}
```

### 6. Example: Login & Get Profile

```kotlin
class LoginViewModel(val context: Context) : ViewModel() {
    private val tokenManager = TokenManager(context)
    
    fun login(username: String, password: String) {
        viewModelScope.launch {
            try {
                val service = RetrofitClient.getELearningService()
                val response = service.login(LoginRequest(username, password))
                
                // Save token
                tokenManager.saveToken(response.data.token)
                
                // Use token for future requests
                val service2 = RetrofitClient.getELearningService(response.data.token)
                val profile = service2.getProfile("Bearer ${response.data.token}")
                
                // Update UI with profile
            } catch (e: Exception) {
                Log.e("LoginViewModel", "Error: ${e.message}")
            }
        }
    }
}
```

### 7. Example: Get Materis & Kuis

```kotlin
class MateriViewModel(val context: Context) : ViewModel() {
    private val tokenManager = TokenManager(context)
    
    fun getMaterials(mapelId: Int) {
        viewModelScope.launch {
            try {
                val token = "Bearer ${tokenManager.getToken()}"
                val service = RetrofitClient.getELearningService(tokenManager.getToken())
                
                val response = service.getMateris(
                    mapelId = mapelId,
                    status = "published",
                    page = 1,
                    token = token
                )
                
                // Update UI with materis
                
            } catch (e: Exception) {
                Log.e("MateriViewModel", "Error: ${e.message}")
            }
        }
    }
    
    fun getQuizzes(materiId: Int) {
        viewModelScope.launch {
            try {
                val token = "Bearer ${tokenManager.getToken()}"
                val service = RetrofitClient.getELearningService(tokenManager.getToken())
                
                val response = service.getKuis(
                    materiId = materiId,
                    status = "published",
                    token = token
                )
                
                // Update UI with kuis
                
            } catch (e: Exception) {
                Log.e("MateriViewModel", "Error: ${e.message}")
            }
        }
    }
}
```

### 8. Example: Submit Quiz

```kotlin
class QuizViewModel(val context: Context) : ViewModel() {
    private val tokenManager = TokenManager(context)
    
    fun submitQuiz(kuisId: Int, answers: Map<Int, String>, duration: String) {
        viewModelScope.launch {
            try {
                val token = "Bearer ${tokenManager.getToken()}"
                val service = RetrofitClient.getELearningService(tokenManager.getToken())
                
                val request = SubmitKuisRequest(
                    siswa_id = getCurrentStudentId(),  // Get from token or saved preference
                    jawaban = answers.mapKeys { it.key.toString() },
                    durasi_pengerjaan = duration
                )
                
                val response = service.submitKuis(kuisId, request, token)
                
                // Show result
                showResult(response.data)
                
            } catch (e: Exception) {
                Log.e("QuizViewModel", "Error: ${e.message}")
            }
        }
    }
}
```

---

## 📝 API Response Examples

### Login Response
```json
{
  "message": "Login successful",
  "data": {
    "user": {
      "id": 1,
      "username": "admin",
      "first_name": "Admin",
      "last_name": "Aplikasi",
      "role": "admin"
    },
    "token": "24|abc123xyz..."
  }
}
```

### Get Materis Response
```json
{
  "message": "Materis retrieved successfully",
  "data": {
    "data": [
      {
        "id": 1,
        "judul_materi": "Pengenalan Algebra",
        "status": "published",
        "guru": { "id": 2, "first_name": "Budi" }
      }
    ],
    "current_page": 1,
    "total": 30,
    "per_page": 15,
    "last_page": 2
  }
}
```

### Submit Quiz Response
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
      "nilai": 80,
      "tanggal_pekerjaan": "2026-01-31",
      "grade": "B",
      "status": "lulus"
    }
  }
}
```

---

## 🔑 Test Credentials

| Role | Username | Password |
|------|----------|----------|
| Admin | admin | password |
| Any Teacher | [check database] | password |
| Any Student | [check database] | password |

All passwords are: `password`

---

## ⚠️ Important Notes

1. **IP Address**: Update `BASE_URL` dengan IP komputer yang menjalankan backend
2. **Port**: Default port adalah 8000
3. **Emulator**: Jika menggunakan emulator, gunakan IP `10.0.2.2` instead of `localhost`
4. **Real Device**: Pastikan device dan komputer dalam 1 network
5. **Token Storage**: Simpan token di secure storage (encrypted SharedPreferences)
6. **Error Handling**: Implement proper error handling untuk network errors

---

## 📚 Useful API Endpoints

```
Base URL: http://localhost:8000/api/v1

PUBLIC:
- POST   /auth/register              Register new user
- POST   /auth/login                 Login user

PROTECTED (require token):
- GET    /auth/profile               Get current user
- GET    /jurusans                   Get all programs
- GET    /kelas                      Get all classes
- GET    /mapels                     Get all subjects
- GET    /materis?mapel_id=1&status=published    Get materials
- GET    /materis/{id}               Get material detail
- GET    /kuis?materi_id=1&status=published      Get quizzes
- GET    /kuis/{id}/soals            Get questions for quiz
- POST   /kuis/{id}/submit           Submit quiz answers
- GET    /nilais/siswa/{id}          Get student scores
```

---

## 🚀 Next Steps

1. Setup backend dengan panduan di SETUP_GUIDE.md
2. Implement API integration di Android
3. Create UI for each feature
4. Test all endpoints with real data
5. Handle error cases
6. Add caching & offline support
7. Deploy to production

---

**For detailed API documentation, see: API_DOCUMENTATION.md**
**For Postman testing, import: E-Learning-API.postman_collection.json**

Good luck with your Android development! 🎉
