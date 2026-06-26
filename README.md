<div align="center">

# 🎰 65 JudolSim — Online Gambling System Simulator

![Python](https://img.shields.io/badge/Python-3.x-3776AB?style=for-the-badge&logo=python&logoColor=white)
![Simulation](https://img.shields.io/badge/Category-Simulator-F7931E?style=for-the-badge&logo=python&logoColor=white)
![Data](https://img.shields.io/badge/Data-JSON_File-green?style=for-the-badge)
![Repo Size](https://img.shields.io/github/repo-size/useripx/65-judolsim?style=for-the-badge&color=blue)
![Version](https://img.shields.io/badge/Version-1.0-blue?style=for-the-badge)
![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)
![Status](https://img.shields.io/badge/Status-Selesai-brightgreen?style=for-the-badge)
![Semester](https://img.shields.io/badge/Semester-1-blueviolet?style=for-the-badge)

**Skrip simulasi sistem *backend* perjudian online (Judi Online / Judol). Proyek ini merangkum logika dasar seperti registrasi pengguna, enkripsi password, manajemen mata uang virtual (Cash & Chip), sistem paket VIP, metode pembayaran fiktif, hingga pencatatan *history* permainan.**

*Dibuat oleh Yogi Ario Pratama — NPM: 2313020004 — Proyek Semester 1*

---

> [!NOTE]
> **PEMBERITAHUAN:** Proyek ini dibuat murni untuk tujuan **edukasi dan pembelajaran logika pemrograman** (OOP, File Handling, Algoritma Hashing). Tidak ada transaksi uang asli yang terjadi dalam aplikasi ini. 

</div>

## 📖 Deskripsi

**Proyek 65 (JudolSim)** adalah sebuah simulator berbasis *Command Line Interface (CLI)* yang memodelkan bagaimana sebuah sistem situs kasino atau perjudian online bekerja di sisi server (*backend*). 

Program utama `judols.py` menggunakan pendekatan *Object-Oriented Programming (OOP)* untuk mendefinisikan *class* `User` dan `UserManager`. Data akun dan aktivitas pengguna disimpan secara persisten (permanen) di dalam file teks (`akun.txt` dan `akun_emergency_backup.txt`) menggunakan format JSON. Skrip ini melacak berbagai matriks yang mengerikan namun realistis dari perjudian, seperti: total deposit, total kekalahan, total kemenangan, hingga "rating kecanduan" (*addiction rating*).

## ✨ Fitur

- 👤 **User Management** — Sistem registrasi dan login lengkap dengan *hashing* password menggunakan algoritma `SHA-256`.
- 💰 **Virtual Currency** — Memiliki dua jenis saldo: *Cash* (Uang tunai) dan *Chip* (Koin untuk bermain).
- 📦 **VIP Packages** — Tersedia simulasi pembelian paket *Chip* dengan berbagai tier (Bronze, Silver, Gold, Platinum, Diamond) beserta sistem bonus.
- 💳 **Mock Payment Gateway** — Simulasi deposit menggunakan *Payment Method* yang bervariasi (GoPay, OVO, DANA, BCA, Pulsa, dll).
- 📊 **Player Statistics & History** — Merekam rekam jejak pemain ke dalam JSON (tanggal daftar, deposit history, purchase history, dan game history).
- 💾 **Auto-Save & Backup** — Mengamankan integritas data pemain secara otomatis ke file `akun.txt`.

## 🚀 Cara Menjalankan

### Prasyarat

- **Python 3.x** terinstal.
- Hanya menggunakan *built-in module* Python (seperti `os`, `json`, `hashlib`, `random`, `datetime`), sehingga tidak perlu menjalankan `pip install`.

### Eksekusi

Jalankan perintah ini di terminal Anda:
```bash
python judols.py
```

## 🛠️ Teknologi

| Komponen | Detail |
|----------|--------|
| Bahasa | Python 3.x |
| Penyimpanan Data| JSON / TXT (`akun.txt`) |
| Keamanan | `hashlib.sha256` |
| Konsep Utama | Object-Oriented Programming (OOP), Data Serialization |

---

## 👤 Author & Kontak

**Yogi Ario Pratama**

Jika Anda memiliki pertanyaan seputar kode ini atau ingin berdiskusi, silakan hubungi saya melalui WhatsApp:
📱 **[Chat via WhatsApp (wa.me/6281358113087)](https://wa.me/6281358113087)**

---

### 💖 Donasi

Dukungan Anda sangat berarti agar saya dapat terus semangat belajar dan mengembangkan proyek-proyek open-source lainnya. Jika berkenan memberikan donasi/apresiasi, Anda dapat menyalurkannya melalui:

💳 **Bank Seabank**

- No Rekening: **901497113744**
- Atas Nama: **Yogi Ario Pratama**

---

<div align="center">

*Proyek Mata Kuliah — Semester 1 — Teknik Informatika UNP*

</div>
