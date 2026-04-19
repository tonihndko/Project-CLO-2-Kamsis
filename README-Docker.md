# 🐳 Panduan Kontenerisasi — Project CLO 2 Kamsis

## Prasyarat

Pastikan di VM (atau mesin host) sudah terinstal:

- **Docker Engine** (versi 20.10+)
- **Docker Compose** (versi 2.0+ / sudah termasuk di Docker Desktop)

### Instalasi Docker di Ubuntu VM

```bash
# Update packages
sudo apt update && sudo apt upgrade -y

# Install Docker
sudo apt install -y docker.io docker-compose-v2

# Tambahkan user ke grup docker (agar tidak perlu sudo)
sudo usermod -aG docker $USER

# Logout & login kembali, lalu verifikasi
docker --version
docker compose version
```

---

## Cara Menjalankan

### 1. Copy Project ke VM

Transfer folder project ke VM menggunakan salah satu cara:

```bash
# Opsi A: SCP dari host ke VM
scp -r "Project CLO 2 - Kamsis" user@vm-ip:/home/user/kamsis

# Opsi B: Clone dari Git (jika sudah di-push)
git clone <repository-url> kamsis
```

### 2. Masuk ke Folder Project

```bash
cd kamsis   # atau path tempat folder project berada
```

### 3. Build & Jalankan Container

```bash
docker compose up -d --build
```

Perintah ini akan:
- Build image PHP + Apache dari `Dockerfile`
- Pull image MySQL 8.0 dan phpMyAdmin
- Membuat network `kamsis-network`
- Menjalankan semua container di background

### 4. Akses Aplikasi

| Service     | URL                          | Keterangan              |
|-------------|------------------------------|-------------------------|
| Web App     | `http://localhost:8080`      | Halaman Login/Register  |
| phpMyAdmin  | `http://localhost:8081`      | Kelola database MySQL   |
| MySQL       | `localhost:3307`             | Akses via MySQL client  |

> **Note:** Jika mengakses dari luar VM, ganti `localhost` dengan IP address VM.

### 5. Login phpMyAdmin

- **Server:** `db`
- **Username:** `root`
- **Password:** `kamsis_password`

---

## Perintah Berguna

```bash
# Lihat status container
docker compose ps

# Lihat log container
docker compose logs -f

# Lihat log service tertentu
docker compose logs -f web
docker compose logs -f db

# Stop semua container
docker compose down

# Stop & hapus volume database (reset data)
docker compose down -v

# Rebuild setelah perubahan kode
docker compose up -d --build

# Masuk ke shell container web
docker exec -it kamsis-web bash

# Masuk ke MySQL CLI
docker exec -it kamsis-db mysql -u root -pkamsis_password login_db
```

---

## Struktur Container

```
┌─────────────────────────────────────────────────────┐
│                 kamsis-network                       │
│                                                     │
│  ┌──────────────┐  ┌──────────┐  ┌──────────────┐  │
│  │  kamsis-web   │  │ kamsis-db │  │kamsis-phpma  │  │
│  │  PHP + Apache │  │ MySQL 8  │  │  phpMyAdmin  │  │
│  │  Port: 8080   │  │Port: 3307│  │  Port: 8081  │  │
│  └──────┬───────┘  └────┬─────┘  └──────┬───────┘  │
│         │               │               │           │
│         └───────────────┼───────────────┘           │
│                         │                           │
│              Volume: kamsis-db-data                  │
└─────────────────────────────────────────────────────┘
```

---

## Troubleshooting

### Container web tidak bisa konek ke database
```bash
# Pastikan container db sudah healthy
docker compose ps

# Restart semua container
docker compose down && docker compose up -d
```

### Port sudah dipakai
Edit `docker-compose.yml`, ubah port mapping:
```yaml
ports:
  - "9090:80"   # Ganti 8080 ke 9090 (atau port lain yang tersedia)
```

### Reset database dari awal
```bash
docker compose down -v
docker compose up -d --build
```
