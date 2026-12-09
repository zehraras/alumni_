# Alumni System

A modern Alumni Management and Tracking System designed to manage graduate information, facilitate networking, and keep alumni connected with their institution.

## System Overview & Features
- **Alumni Management:** Directory and profiles for university graduates.
- **Networking & Communications:** Connection channels and event management.
- **Data Persistence:** Relational database storage with full integrity.

## Tech Stack
- **Back-end:** PHP (Laravel)
- **Database:** PostgreSQL
- **AI Assistant:** Antigravity

## How to Run the Project

This system strictly adheres to single-command containerized deployment via Docker.

### Prerequisites
- Docker & Docker Desktop installed.

### Quick Start
Run the following command in the root directory to build and start all required services:

```bash
docker compose up -d --build
```

## Cloud Deployment (Render.com - Free Tier)
Proje, ücretsiz bulut yayını (Free Deployment Path) için `docker-compose.yml` yapısından türetilen [render.yaml](render.yaml) Blueprint dosyası ile **Render.com** üzerinde tek tıkla deploy edilebilir:

- **Web Servisi (`alumni-system`):** [Dockerfile](Dockerfile) üzerinden `docker-entrypoint.sh` ile başlatılır; Render'ın dinamik `$PORT` değişkenini dinler ve `/api/health` sağlık kontrolünü sağlar.
- **Veritabanı (`alumni-db`):** Render Managed PostgreSQL (`plan: free`) üzerinde `DATABASE_URL` bağlantı dizesiyle otomatik bağlanır.
- **Otomatik Geçiş & Başlangıç Verisi:** Konteyner ilk açıldığında [bootstrap.php](bootstrap.php) çalışarak tüm SQL migration dosyalarını (`migrations/001`–`006`) uygular ve veritabanı boşsa başlangıç kullanıcılarını (`zehra@alumni.edu`, `admin@alumni.edu`, mezunlar, duyurular, iş ilanları) otomatik olarak yükler.

### Render.com Üzerinden Yayınlama Adımları
1. [dashboard.render.com](https://dashboard.render.com) hesabınıza giriş yapın ve **New + &rarr; Blueprint** seçeneğine tıklayın.
2. GitHub deponuzu (`zehraras/alumni_`) seçip bağlayın; Render otomatik olarak `render.yaml` dosyasını algılayacaktır.
3. İsteğe bağlı ortam değişkenlerini (`MAIL_USERNAME`, `MAIL_PASSWORD`, `AI_API_KEY`) girip **Apply** butonuna basın.

## Architecture Layers (Katmanlı Mimari)
Uygulama, sorumlulukları net biçimde ayırmak için katmanlı bir **MVC + Service + Provider** mimarisi izler:

```text
[Client / Browser / API]
         │
         ▼
   index.php (Router)
         │
         ▼
   middlewares/ (AuthMiddleware, LoggerMiddleware, GuardianMiddleware)
         │
         ▼
   controllers/ (Cont)  ──────▶  models/ (Database / PostgreSQL PDO)
         │                             │
         ▼                             ▼
   services/ (Service)           views/ (HTML UI)
         │
         ▼
   providers/ (Provider) ──────▶ External APIs / SMTP (Mailtrap, Gemini/OpenAI, Open-Meteo, QRServer)
```

- **`index.php` (Router Layer):** Gelen tüm HTTP isteklerini ayrıştırır ve uygun middleware/controller uç noktasına yönlendirir.
- **`middlewares/` (Middleware Layer):** İstek öncesi ve sonrası güvenlik/loglama katmanı (`AuthMiddleware`, `LoggerMiddleware`, `GuardianMiddleware`).
- **`controllers/` (Controller Layer):** HTTP isteğini alır, doğrulama yapar, iş mantığı için **Service** veya **Model** katmanını çağırır ve HTML/JSON yanıtı döner.
- **`services/` (Service Layer):** İş akışlarını, e-posta şablonlarını ve dış servis orkestrasyonunu yönetir (`MailService`, `AiCareerService`, `AlumniCardService`).
- **`providers/` (Provider Layer):** Dış dünya API ve protokolleri ile doğrudan haberleşen soyutlama katmanı (`MailtrapProvider`, `AiProvider`, `WeatherProvider`, `QrCodeProvider`).
- **`models/` (Model Layer):** PostgreSQL veritabanı ve JSON fallback kalıcılık işlemlerini yönetir (`UserModel`, `JobPostingModel`, `AnnouncementModel`, `ApplicationModel`).
- **`views/` (View Layer):** Modern ve duyarlı HTML arayüz şablonlarını barındırır.

## Outbound & External Services (Dış Servis Entegrasyonları)

```text
                 ┌──────────────────────┐
                 │  Mailtrap (Mail A)   │  <-- Register, Reset Password & Admin Mail Test
┌──────────┐     ├──────────────────────┤
│          │<───>│  AI Provider (AI)    │  <-- Gemini / OpenAI Kariyer & Ön Yazı Asistanı
│  Server  │     ├──────────────────────┤
│  (PHP)   │<───>│  Open-Meteo + QR     │  <-- Canlı Şehir Hava Durumu & Dijital Mezun Kartı
└──────────┘     └──────────────────────┘
```

### 1. Mailing Service (`MailService` -> `MailtrapProvider`)
- **Amaç:** Yeni kullanıcı kaydı (`register`), şifre sıfırlama (`forgot-password` / `reset-password`) ve Admin Paneli test gönderimleri için güvenilir e-posta iletimi.
- **Desteklenen Protokoller:**
  1. **Mailtrap SMTP (`sandbox.smtp.mailtrap.io:2525` / `STARTTLS`)** — saf PHP socket ile sıfır harici bağımlılık.
  2. **Mailtrap Sandbox HTTP API** (`MAILTRAP_API_TOKEN` + `MAILTRAP_INBOX_ID`).
  3. **Yerel Sandbox Outbox Fallback:** Henüz `.env` veya Admin Paneli üzerinden Mailtrap bilgisi girilmemişse e-postalar `data/mail_outbox.json` ve `logs/mail.logs` içerisine kaydedilir ve Admin Panelinde anlık önizlenir.
- **Kurulum (Mailtrap.io):**
  1. [mailtrap.io](https://mailtrap.io) adresinden ücretsiz bir hesap oluşturun ve **Email Testing &rarr; Inboxes &rarr; SMTP Settings** bölümünden `Username` ve `Password` bilgilerinizi alın.
  2. Bu bilgileri `.env` dosyasındaki `MAIL_USERNAME` / `MAIL_PASSWORD` alanlarına yazın **veya** yönetici olarak `/admin#mailtrap-panel` üzerinden doğrudan kaydedin.

### 2. AI Career Assistant (`AiCareerService` -> `AiProvider`)
- **Amaç:** Mezun profili ile hedef iş ilanını analiz ederek uyum skoru hesaplar, kişiselleştirilmiş başvuru ön yazısı (cover letter) ve kariyer tavsiyeleri üretir.
- **Sağlayıcılar:** `.env` içerisinde `AI_API_KEY` tanımlandığında **Google Gemini** veya **OpenAI API** ile canlı çalışır; anahtar tanımlanmadığında dahili akıllı kariyer motoruna (`Smart Career Engine`) düşer.

### 3. Digital Alumni Card & City Weather (`AlumniCardService` -> `QrCodeProvider` + `WeatherProvider`)
- **Amaç:** Her mezun için doğrulanabilir QR kodlu dijital mezun kimlik kartı (**QRServer API**) ve mezunun yaşadığı şehir için anlık canlı hava durumu (**Open-Meteo Geocoding & Forecast API**) sunar.

## Documentation & Architecture Guides
- 📄 **Data Design Documentation:** 👉 **[ddd.md](ddd.md)** (Varlıklar, SQL şemaları, ERD)
- 🎨 **Brand Identity & Guidelines:** 👉 **[brand.md](brand.md)** (Marka kimliği, misyon, renk paleti, tipografi, ton)
- 📐 **Design System & UI Specs:** 👉 **[DESIGN.MD](DESIGN.MD)** (Refero.design & Awesome-design-md tabanlı UI kütüphanesi ve grid)
- 🤖 **AI Assistant Usage:** 👉 **[AGENTS.md](AGENTS.md)** (Antigravity asistan kullanım kayıtları)


## Database Migrations
Migrations are located in `migrations/` and manage the database schema for PostgreSQL:
- `migrations/001_create_users_table.sql`: Schema for `users` table.
- `migrations/002_create_announcements_table.sql`: Schema for `announcements` table.

To run migrations:
```bash
./migrate.sh
```
or with PHP:
```bash
php migrate.php
```

## Database Factories & Seeders
Factories and seeders populate the database with realistic sample data:
- **Factories (`factories/`):**
  - `factories/UserFactory.php`: Generates fake alumni profiles.
  - `factories/AnnouncementFactory.php`: Generates fake department announcements.
  - `factories/JobPostingFactory.php`: Generates fake job postings.
- **Seeders (`seeders/`):**
  - `seeders/UserSeeder.php`: Seeds 10 user records.
  - `seeders/AnnouncementSeeder.php`: Seeds 5 announcement records.
  - `seeders/JobPostingSeeder.php`: Seeds job postings.
  - `seeders/DatabaseSeeder.php`: Master seeder.
  - `seeders/seed.sql`: Direct SQL seed queries for all tables.

To run seeders:
```bash
./seed.sh
```
or with PHP:
```bash
php seed.php
```

## API Routes & Direct / Nested Endpoints

### Direct Routes
- `GET/POST /api/users` & `GET/PUT/PATCH/DELETE /api/users/{id}`
- `GET/POST /api/announcements` & `GET/PUT/PATCH/DELETE /api/announcements/{id}`
- `GET/POST /api/job-postings` & `GET/PUT/PATCH/DELETE /api/job-postings/{id}`
- `GET/POST /api/applications` & `GET/PUT/PATCH/DELETE /api/applications/{id}`

### Nested Routes (Resource Relationships)
- `GET /api/users/{id}/job-postings`: Belirtilen mezunun oluşturduğu iş ilanlarını listeler.
- `POST /api/users/{id}/job-postings`: Belirtilen mezun adına yeni bir iş ilanı ekler.
- `GET /api/job-postings/{id}/applications`: Belirli bir iş ilanına yapılan başvuruları listeler.
- `POST /api/job-postings/{id}/applications`: Belirli bir iş ilanına doğrudan başvuru yapar.
- `GET /api/users/{id}/applications`: Bir mezunun/kullanıcının yaptığı tüm başvuruları listeler.

### Web UIs
- `/users`: Mezun listesi ve yönetimi
- `/announcements`: Bölüm duyuruları
- `/job-postings`: İş ve staj ilanları (ilan oluşturma & başvuru formu ile)
- `/applications`: Gelen iş başvuruları listesi ve detayları

## Middlewares & Validation Guardians

### 1. Request Validation (Postman Invalid Requests)
API isteklerinde gelen veriler katı kurallarla doğrulanır:
- **`JobPosting` Kuralları:**
  - `title`: Zorunlu (required), maksimum 120 karakter (max 120 chars).
  - `company`: Zorunlu (required).
  - `location` (city): Opsiyonel (optional).
  - `description`: Opsiyonel (optional).
  - İhlal durumunda HTTP `422 Unprocessable Entity` durum koduyla detaylı hata döner.

### 2. Logger Middleware (`middlewares/LoggerMiddleware.php`)
Tüm HTTP isteklerini gerçek zamanlı olarak terminale loglar.
- **Format:** `time method route res.type duration`
- **Örnek Çıktı:**
  ```text
  [10:20:30] POST   /api/job-postings              201 18ms
  [10:21:15] GET    /api/users                     200 12ms
  ```

### 3. 404 Guardian Middleware (`middlewares/GuardianMiddleware.php`)
- Geçersiz veya bulunamayan bir uç noktaya yapılan isteklerde `404 Not Found` yanıtı ve detaylı bir açıklama (`reason`) döner.
- **API İstekleri:** JSON formatında hata ve sebep nesnesi:
  ```json
  {
      "status": 404,
      "error": "Not Found",
      "reason": "The requested route '/api/invalid' does not exist.",
      "path": "/api/invalid"
  }
  ```
- **Web İstekleri:** Kullanıcı dostu şık Generic 404 HTML hata sayfası (`views/errors/404.php`).

### 4. 5xx Guardian Middleware
- Beklenmedik sunucu hatalarını (Unhandled Exceptions & Fatal Errors) yakalar ve kullanıcıya güvenli `500 Internal Server Error` yanıtı döner.
- Hatanın sistem çökmelerine yol açmasını engeller.

### 5. Error Logs (`logs/error.logs`)
- Tüm 404 rota hataları ve 5xx sunucu hataları zaman damgası, istek metodu, IP ve dosya/satır bilgisiyle birlikte `logs/error.logs` dosyasına kalıcı olarak kaydedilir.

---

## Authentication & Role-Based Authorization (RBAC)

Sistem; Web oturumu (PHP Session / Cookie) ve REST API belirteçleri (Bearer Token) ile tam çift yönlü kimlik doğrulama ve rol bazlı erişim denetimi (RBAC) sunar.

### 1. Kullanıcı Rolleri & Yetki Matrisi

| Rol | Tanım | Yetkiler & Sayfa Erişimleri |
|-----|-------|-----------------------------|
| `admin` | Sistem Yöneticisi | **Yönetim Paneli (`/admin`)** tam erişim, kullanıcı rolleri değiştirme, kullanıcı silme/düzenleme, sistem istatistikleri, tüm ilan ve duyuru yönetimi. |
| `alumni` | Üniversite Mezunu | **Profilim (`/profile`)**, kendi iş başvurularını izleme, ilan oluşturma, iş ilanlarına başvurma, mezunlar dizinini görüntüleme. |
| `student` | Öğrenci | **Profilim (`/profile`)**, staj ve iş ilanlarını inceleme, başvuru yapma, başvuru durumlarını takip etme. |
| `guest` | Ziyaretçi | Ana sayfa, hakkımızda, kayıt olma (`/register`) ve giriş yapma (`/login`). |

### 2. Kimlik Doğrulama Uç Noktaları

#### Web Arayüzü Rotaları
- `GET /register` & `POST /register`: Yeni mezun / öğrenci kayıt sayfası, otomatik hoş geldiniz e-postası gönderimi.
- `GET /login` & `POST /login`: Giriş sayfası, şifre doğrulama (`password_verify`) ve oturum başlatma.
- `GET /forgot-password` & `POST /forgot-password`: Şifre sıfırlama bağlantısı talep etme (Mailtrap ile e-posta gönderimi).
- `GET /reset-password` & `POST /reset-password`: Token doğrulaması ile yeni şifre belirleme.
- `GET /logout`: Güvenli oturum kapatma ve çerez temizleme.
- `GET /profile` & `POST /profile/update`: Kullanıcıya özel profil sayfası, Dijital Mezun Kartı, başvuru takibi ve bilgi güncelleme.
- `GET /services` & `POST /services/ai-advice`: AI Kariyer Asistanı, Dijital Mezun Kartı (QR) ve Canlı Şehir Hava Durumu merkezi.
- `GET /admin`: Yönetici paneli, sistem istatistikleri, kullanıcı rol manipülasyonu ve Mailtrap test paneli.
- `POST /admin/users/role` & `POST /admin/users/delete`: Kullanıcı rolü değiştirme ve silme.
- `POST /admin/mail/test` & `POST /admin/mail/config`: Admin panelinden Mailtrap test e-postası gönderme ve SMTP/API ayarlarını kaydetme.

#### REST API Rotaları
- `POST /api/auth/register`: JSON formatında yeni üyelik oluşturma (+ hoş geldiniz e-postası).
- `POST /api/auth/login`: E-posta ve şifre ile giriş yaparak API `token` elde etme.
- `POST /api/auth/forgot-password` & `POST /api/auth/reset-password`: API üzerinden şifre sıfırlama talebi ve şifre güncelleme.
- `POST /api/auth/logout`: Aktif API tokenını sonlandırma.
- `GET /api/auth/me`: `Authorization: Bearer <token>` başlığıyla giriş yapan kullanıcının profilini getirme.
- `GET /api/services/alumni-card/{id}`: Dijital Mezun Kartı (QR + Open-Meteo hava durumu) JSON yanıtı.
- `POST /api/services/ai-advice`: AI Kariyer & Ön Yazı Asistanı JSON servisi.

### 3. Auth Middleware (`middlewares/AuthMiddleware.php`)
- **`AuthMiddleware::requireAuth()`**: Yetkisiz web isteklerini `/login` sayfasına yönlendirir; API isteklerinde `401 Unauthorized` JSON yanıtı döner.
- **`AuthMiddleware::requireRole('admin')`**: Yönetici olmayan kullanıcıların `/admin` paneline erişimini engelleyerek `403 Forbidden` veya güvenli yönlendirme uygular.
- **Dinamik Navigasyon Menüsü**: Kullanıcının oturum durumuna ve rolüne göre (`Guest`, `Alumni`, `Admin`) menü ve butonları dinamik olarak render eder.

### 4. Test Hesapları ve Giriş Bilgileri

| Hesap Türü | E-posta | Şifre | Rol |
|------------|---------|-------|-----|
| **Yönetici (Zehra Aras)** | `zehra@alumni.edu` | `zehra123` | `admin` |
| **Sistem Yöneticisi** | `admin@alumni.edu` | `admin123` | `admin` |
| **Mezun Üye** | `ahmet.2@alumni.edu` | `password123` | `alumni` |





