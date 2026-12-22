# PRD: CoPlan MMTCTV (Telegram Bot)

Nov 29, 2026 · @mndaa

Versi 0.1 (draft) · Pemilik: Kepala Divisi PR. Konvensi: **\[OPEN-n\]** menandai hal yang belum diputuskan; daftar lengkap ada di bagian 10.

## 1. Problem Statement

**Masalah 1: referensi viral sulit dikembangkan.** Staf PR sering menemukan referensi TikTok/Reels yang bagus, tetapi bingung mengubahnya menjadi ide dan script yang orisinal. Akibatnya perencanaan lambat, hasilnya cenderung meniru referensi, atau konten tidak jadi dibuat.

**Masalah 2: SOP tidak dipahami merata.** SOP PR dan panduan editing (±20 halaman PDF) ada, tetapi crew tidak membacanya atau tidak menemukan bagian yang relevan. Akibatnya prosedur dijalankan tidak konsisten dan kepala divisi PR sering menjawab pertanyaan yang sama berulang.

**Yang dirugikan:**

- Staf PR (13 orang): waktu ideasi terbuang dan kualitas ide tidak konsisten.
- Manager (11 orang): output konten tidak seragam dan sulit dikontrol.
- Crew (±92 orang): salah prosedur, revisi berulang, dan ketergantungan pada senior.
- Kepala divisi PR: menjadi bottleneck untuk pertanyaan SOP.

## 2. Target User dan Persona

**Pengguna:** anggota UKM MMTC TV saja (whitelist). Jumlah: PR 13, manager 11, crew total 92 **\[OPEN-1: apakah 13 dan 11 sudah termasuk dalam 92, atau 116 user terpisah?\]**. Admin bot: kepala divisi PR.

**Persona A: Raka, staf PR**

- Merencanakan konten TikTok/Reels mingguan.
- Pain: menemukan referensi bagus tetapi tidak tahu cara mengadaptasinya, dan sering mulai dari halaman kosong.
- Kebutuhan: ide cepat, kerangka script siap edit, dan saran agar konten tidak terlihat jiplakan.
- Konteks pakai: Telegram di HP, sesi singkat, saat ada deadline.

**Persona B: Sinta, crew anggota baru**

- Belum hafal SOP dan malas membuka PDF 20 halaman.
- Pain: ragu soal prosedur (misalnya format penamaan file, alur approval, standar editing) dan segan bertanya ke senior.
- Kebutuhan: jawaban singkat dan jelas dengan rujukan ke bagian SOP.
- Konteks pakai: bertanya cepat di sela pekerjaan.

## 3. Goals dan Non-Goals

**Goals**

1. Staf PR mendapat ide konten, kerangka script, dan saran modifikasi dari satu referensi dalam satu percakapan.
2. Crew mendapat jawaban SOP singkat yang bersumber dari dokumen resmi, dengan sitasi bagian/halaman.
3. Akses hanya untuk anggota UKM terdaftar.
4. Tidak ada penyimpanan riwayat lintas sesi (sesuai keputusan).
5. Admin dapat memperbarui SOP tanpa bantuan developer.

**Non-goals (MVP)**

- Menonton atau menganalisis video dari link TikTok/Reels secara otomatis.
- Mengunggah atau memposting konten ke platform sosial media.
- Riwayat ide permanen dan pencarian arsip lintas sesi.
- Analitik performa konten (views, engagement).
- Editing video atau pembuatan aset visual.
- Akses untuk pihak di luar UKM.
- Aplikasi web atau platform selain Telegram, di luar dashboard F10 (lihat OPEN-16).

## 4. User Stories

**Staf PR**

1. Sebagai staf PR, saya ingin memasukkan tema atau referensi dan mendapatkan ide konten, supaya tidak bingung saat merencanakan konten.
2. Sebagai staf PR, saya ingin referensi diubah jadi kerangka script, supaya saya tidak mulai dari nol.
3. Sebagai staf PR, saya ingin saran modifikasi, supaya konten tidak sekadar meniru referensi.

**Crew**

4. Sebagai crew, saya ingin bertanya soal SOP dan mendapat jawaban singkat, supaya saya paham prosedur kerja.

**Stories tambahan** (tidak ada di brief; ditambahkan karena semua fitur wajib di MVP dan peran planner serta manager/admin butuh dasar)

5. Sebagai staf PR, saya ingin menyusun rencana konten dari ide-ide yang dihasilkan dalam sesi, supaya ide tidak berserakan. **\[OPEN-4\]**
6. Sebagai kepala divisi PR (admin), saya ingin mengelola daftar anggota dan memperbarui dokumen SOP, supaya bot selalu akurat dan aman. **\[OPEN-5\]**

## 5. Daftar Fitur

Semua fitur F1-F10 masuk MVP sesuai keputusan Anda; v2 dan Nanti berisi hal di luar scope tersebut.

| Prioritas | Fitur |
| --- | --- |
| MVP | F1 Akses whitelist dan peran (admin/user) |
| MVP | F2 Generator ide dari tema atau referensi |
| MVP | F3 Kerangka script dari referensi |
| MVP | F4 Saran modifikasi (diferensiasi dari referensi) |
| MVP | F5 Tanya jawab SOP (berbasis dokumen PDF, dengan sitasi) |
| MVP | F6 Memori sesi sementara |
| MVP | F7 Content planner dalam sesi (format minimal, lihat OPEN-4) |
| MVP | F8 Panel admin: kelola whitelist dan unggah/ganti SOP |
| MVP | F9 Fitur manager (definisi belum ada, lihat OPEN-5) |
| MVP | F10 Dashboard web (pengguna, isi, dan login belum ditentukan, lihat OPEN-16 s.d. OPEN-18) |
| v2 | Riwayat ide permanen per user (butuh keputusan kebijakan data) |
| v2 | Ekspor rencana ke Google Sheets/Docs |
| v2 | Template script per format (edukasi, behind the scene, announcement) |
| v2 | Analisis referensi dari video (transkrip/vision) |
| v2 | Notifikasi atau pengingat jadwal posting |
| Nanti | Integrasi analitik TikTok/Instagram |
| Nanti | Alur approval konten oleh manager di dalam bot |
| Nanti | Multi-bahasa |

## 6. Functional Requirements (MVP)

### F1. Akses whitelist dan peran

- FR1.1: Bot hanya merespons user yang terdaftar. User tak terdaftar menerima pesan penolakan standar tanpa fungsi apa pun.
- FR1.2: Verifikasi berdasarkan Telegram user ID, bukan username **\[OPEN-2: cara pendaftaran awal, apakah admin input ID manual atau user mengirim kode undangan?\]**.
- FR1.3: Peran: admin, manager, staf\_pr, crew. Satu user punya satu peran **\[OPEN-3: apakah akses fitur dibedakan per peran, mis. crew hanya F5?\]**.
- FR1.4: Admin dapat menonaktifkan user kapan saja, berlaku segera.

### F2. Generator ide

- FR2.1: Input berupa teks bebas (tema) atau teks referensi (deskripsi video, caption, transkrip yang ditempel). Link boleh disertakan sebagai catatan, tetapi bot tidak mengambil isi link.
- FR2.2: Bot membalas 3-5 ide, masing-masing berisi judul, hook (kalimat pembuka), ringkasan konsep, dan format (Reels/TikTok).
- FR2.3: Jika input terlalu minim (di bawah batas karakter yang ditetapkan), bot mengajukan maksimal 2 pertanyaan klarifikasi sebelum menghasilkan ide.
- FR2.4: Bot menyatakan secara eksplisit bahwa ia tidak membuka link dan hanya memakai teks yang diberikan.
- FR2.5: Panjang respons dibatasi agar muat dalam batas pesan Telegram (4096 karakter); jika lebih, dipecah otomatis.

### F3. Kerangka script

- FR3.1: User memilih satu ide (via tombol inline) atau mengirim referensi langsung untuk dibuatkan kerangka.
- FR3.2: Output terstruktur: hook (0-3 detik), isi (per adegan: visual + narasi/teks), CTA, estimasi durasi, dan catatan audio/musik opsional.
- FR3.3: User dapat meminta revisi dengan instruksi teks (mis. "lebih santai", "durasi 30 detik"), dan bot memperbarui kerangka dalam sesi yang sama.

### F4. Saran modifikasi

- FR4.1: Untuk setiap referensi/ide, bot memberi 3 saran modifikasi yang menjelaskan apa yang dipertahankan dari referensi dan apa yang diubah.
- FR4.2: Modifikasi minimal mencakup angle/sudut pandang, konteks khas MMTC TV/kampus, dan format penyajian.
- FR4.3: Bot tidak menyalin teks/narasi referensi secara verbatim ke dalam script.
- FR4.4: Dimensi konteks "khas MMTC TV" berasal dari profil brand **\[OPEN-6: apakah ada brand guideline/tone of voice tertulis?\]**.

### F5. Tanya jawab SOP

- FR5.1: Jawaban hanya bersumber dari dokumen SOP PR dan panduan editing yang diunggah admin (±20 halaman PDF).
- FR5.2: Setiap jawaban memuat rujukan bagian atau nomor halaman sumber.
- FR5.3: Jawaban singkat (target maksimal ±120 kata), dengan opsi tombol "Detail lengkap".
- FR5.4: Jika jawaban tidak ditemukan di dokumen, bot menolak menjawab dengan kalimat standar dan menyarankan bertanya ke kepala divisi PR. Bot tidak menjawab dari pengetahuan umum **\[OPEN-7: konfirmasi perilaku ini; bagian ini belum Anda jawab\]**.
- FR5.5: Bot tidak mengarang prosedur. Jika dokumen ambigu atau saling bertentangan, bot menampilkan kedua bagian dan menandainya.

### F6. Memori sesi sementara

- FR6.1: Konteks percakapan (ide, script, referensi) disimpan hanya selama sesi aktif.
- FR6.2: Sesi berakhir setelah X menit tidak aktif atau saat user mengirim /reset; data sesi dihapus permanen **\[OPEN-8: nilai X; usulan 60 menit, perlu konfirmasi\]**.
- FR6.3: Tidak ada konten percakapan yang disimpan setelah sesi berakhir. Metadata operasional (tanpa isi pesan) boleh dicatat untuk metrik, lihat bagian 7 dan OPEN-14.

### F7. Content planner dalam sesi

- FR7.1: User dapat menandai ide/script sebagai "masuk rencana"; bot menampilkan daftar rencana sesi (judul, format, tanggal target opsional).
- FR7.2: User dapat mengubah atau menghapus item dalam rencana sesi.
- FR7.3: Karena riwayat hanya sementara, rencana hilang saat sesi berakhir. Bot mengingatkan hal ini dan menyediakan perintah "kirim ringkasan" (pesan teks yang bisa disalin user).
- Catatan: ada ketegangan antara "planner" dan "tanpa riwayat". Lihat OPEN-4.

### F8. Panel admin

- FR8.1: Hanya admin yang dapat mengakses perintah admin.
- FR8.2: Tambah/hapus/nonaktifkan user dan ubah peran.
- FR8.3: Unggah PDF SOP baru; sistem mengindeks ulang dan mengganti versi lama. Bot menampilkan tanggal versi SOP aktif.
- FR8.4: Admin melihat statistik penggunaan agregat (jumlah pertanyaan per fitur), tanpa isi pesan.

### F9. Fitur manager

Belum didefinisikan. Tidak ada user story yang menjelaskan kebutuhan manager di luar penggunaan fitur F2-F5. Requirement sengaja tidak ditulis agar tidak mengarang. Lihat OPEN-5.

### F10. Dashboard web

Dashboard ditambahkan atas permintaan Anda setelah PRD v0.1. Pengguna, isi, dan metode login belum Anda tentukan, jadi requirement di bawah hanya yang sudah pasti dari keputusan sebelumnya. Sisanya open question.

- FR10.1: Dashboard adalah antarmuka web tambahan. Bot Telegram tetap menjadi antarmuka utama untuk F2-F5. Hubungan dashboard dengan perintah admin F8 (menggantikan atau melengkapi) **\[OPEN-18\]**.
- FR10.2: Akses hanya untuk anggota UKM terdaftar. Siapa yang boleh membuka dashboard (admin saja atau manager juga) **\[OPEN-16\]**; metode login **\[OPEN-17\]**.
- FR10.3: Isi dashboard belum diputuskan. Kandidat dari fitur yang sudah ada: statistik penggunaan agregat (sumber: UsageEvent), kelola user dan peran, kelola dokumen SOP **\[OPEN-16\]**.
- FR10.4: Dashboard tidak menampilkan isi percakapan, ide, atau script user, konsisten dengan keputusan tanpa riwayat lintas sesi (F6).
- FR10.5: Hosting dan kepatuhan terhadap kebijakan data **\[OPEN-11, OPEN-19\]**.

## 7. Sketsa Data Model

Prinsip: konten percakapan hanya hidup di penyimpanan sementara (TTL). Hanya User, SOPDocument, SOPChunk, dan UsageEvent yang permanen.

| Entitas | Sifat | Field kunci |
| --- | --- | --- |
| User | Permanen | telegram\_user\_id (PK), display\_name, role, is\_active, created\_at, deactivated\_at |
| Session | Sementara (TTL) | session\_id, telegram\_user\_id (FK), started\_at, last\_active\_at, expires\_at, context (isi percakapan, dihapus saat expire) |
| IdeaItem | Sementara | idea\_id, session\_id, title, hook, concept\_summary, format, source\_reference\_text |
| ScriptDraft | Sementara | script\_id, idea\_id, hook, scenes\[\] (visual, narasi), cta, est\_duration\_sec, revision\_no |
| PlanItem | Sementara | plan\_id, session\_id, idea\_id, target\_date (opsional), status |
| SOPDocument | Permanen | doc\_id, title, version\_label, uploaded\_by, uploaded\_at, is\_active, file\_ref |
| SOPChunk | Permanen (hasil indeks dokumen) | chunk\_id, doc\_id, page\_no, section\_title, text, embedding |
| UsageEvent | Permanen, tanpa isi pesan | event\_id, telegram\_user\_id, feature (idea/script/modify/sop/plan), timestamp, status (ok/refused/error), latency\_ms, sop\_answer\_found (bool, khusus F5) |
| DashboardAccount | Permanen, hanya jika dashboard punya login terpisah (OPEN-17) | account\_id, telegram\_user\_id (FK), auth\_method, last\_login\_at, is\_active |

## 8. Edge Case dan Failure State

| Kasus | Perilaku yang diharapkan |
| --- | --- |
| User tidak terdaftar mengirim pesan | Pesan penolakan standar, tidak ada fitur, kejadian dicatat tanpa isi |
| User dinonaktifkan di tengah sesi | Akses langsung ditolak, sesi dihapus |
| User menempel link TikTok/Reels saja tanpa deskripsi | Bot menjelaskan tidak bisa membuka link dan meminta deskripsi/caption/transkrip |
| Input referensi sangat panjang | Dipotong atau diminta diringkas, dengan pemberitahuan |
| Input tidak relevan atau di luar konteks konten/SOP | Bot menolak sopan dan mengarahkan ke fitur yang tersedia |
| Permintaan konten melanggar SOP, SARA, atau tidak pantas | Bot menolak dan menjelaskan singkat |
| Pertanyaan SOP tidak ada jawabannya di dokumen | Penolakan standar + arahkan ke kepala divisi PR (FR5.4) |
| Isi SOP ambigu atau kontradiktif | Tampilkan kedua rujukan dan tandai |
| PDF SOP scan/gambar (tanpa teks) | Unggahan ditolak dengan pesan jelas ke admin, atau butuh OCR \[OPEN-9\] |
| Unggahan SOP baru gagal diindeks | Versi lama tetap aktif, admin diberi tahu |
| Penyedia AI down, timeout, atau kena rate limit | Pesan error ramah, saran coba lagi, tanpa kehilangan konteks sesi bila memungkinkan |
| Batas penggunaan/biaya tercapai | Bot memberi tahu keterbatasan dan admin diberi peringatan |
| Banyak user mengirim bersamaan | Antrean dengan indikator "sedang memproses"; target latensi di bagian 9 |
| Sesi kedaluwarsa saat user lanjut revisi | Bot memberi tahu konteks sudah hilang dan meminta referensi ulang |
| Output AI terlalu mirip referensi | Aturan FR4.3; kasus pelanggaran dikumpulkan lewat tombol "laporkan jawaban" |
| Output AI keliru (halusinasi) pada SOP | Jawab hanya dari chunk yang diambil, sertakan sitasi, sediakan tombol "laporkan jawaban salah" |
| Pesan Telegram melebihi batas karakter | Dipecah otomatis menjadi beberapa pesan |
| User tanpa izin membuka dashboard | Akses ditolak dengan pesan standar, kejadian dicatat tanpa isi |
| Sesi login dashboard habis | Diminta login ulang; tidak memengaruhi sesi bot Telegram |
| Dashboard tidak dapat diakses (down) | Bot Telegram tetap berfungsi mandiri; ketersediaan fungsi admin saat dashboard down mengikuti OPEN-18 |

## 9. Success Metrics

Target angka di bawah ini adalah usulan, karena belum ada angka dari Anda. Konfirmasi atau ganti lewat **\[OPEN-10\]**.

**Definisi "siap rilis" (acceptance MVP)**

- Semua fitur F1-F8 dan F10 lulus pengujian fungsional (isi F10 mengikuti OPEN-16); F9 mengikuti OPEN-5.
- Uji coba terbatas dengan 8-10 user yang mewakili persona (staf PR, crew, manager, admin) selesai tanpa bug kritis.
- Bot terbukti menolak user tak terdaftar.
- Konten sesi terbukti terhapus setelah sesi berakhir.
- Kebijakan data selesai diverifikasi (OPEN-11).

| Kategori | Metrik | Target (usulan) |
| --- | --- | --- |
| Adopsi | Aktivasi: user terdaftar yang memakai bot minimal 1 kali dalam 30 hari pertama | ≥ 70% |
| Adopsi | User aktif mingguan pada bulan kedua | ≥ 40% staf PR dan ≥ 25% seluruh user terdaftar |
| Kualitas | Rating 👍 pada output (tombol 👍/👎) | ≥ 75% |
| Kualitas | Akurasi jawaban SOP pada set uji 30 pertanyaan dari kepala divisi PR | ≥ 90%, dengan 0 sitasi salah pada pertanyaan kritis |
| Kualitas | Tingkat penolakan "tidak ditemukan di SOP" | Dipantau; angka tinggi = sinyal SOP kurang lengkap |
| Dampak | Pertanyaan SOP berulang ke kepala divisi PR | Turun (survei sebelum dan sesudah rilis) |
| Dampak | Waktu ideasi per konten | Turun (survei staf PR, baseline diambil sebelum rilis) |
| Performa | Latensi respons p90 | ≤ 20 detik untuk F2-F4; ≤ 10 detik untuk F5 |
| Performa | Ketersediaan bot pada jam kerja | ≥ 95% |

## 10. Open Questions

Prioritas yang harus diselesaikan sebelum desain teknis: OPEN-11, OPEN-4, OPEN-5, OPEN-3, OPEN-16.

| ID | Pertanyaan | Dampak |
| --- | --- | --- |
| OPEN-1 | Apakah 13 staf PR dan 11 manager termasuk dalam 92 crew, atau total 116 user? | Kapasitas dan biaya |
| OPEN-2 | Bagaimana mekanisme pendaftaran whitelist (admin input ID, atau kode undangan)? | F1, F8 |
| OPEN-3 | Apakah akses fitur dibedakan per peran (mis. crew hanya F5, staf PR semua fitur)? | F1, semua fitur |
| OPEN-4 | Planner: bentuk minimal yang dimaksud apa? Riwayat sesi sementara bertentangan dengan fungsi "planner". Apakah cukup rencana dalam sesi + ringkasan yang disalin user, atau butuh penyimpanan terbatas? | F7, kebijakan data |
| OPEN-5 | Fitur manager: kebutuhan spesifik manager apa di luar F2-F5 (mis. review ide, ringkasan penggunaan)? Semua fitur wajib di MVP, tetapi tidak ada user story untuk manager. | F9 |
| OPEN-6 | Apakah ada brand guideline/tone of voice MMTC TV tertulis untuk memandu F2-F4? | Kualitas output |
| OPEN-7 | Jika jawaban tidak ada di SOP: tolak total, atau boleh jawab dari pengetahuan umum dengan label? (Usulan: tolak total.) | F5 |
| OPEN-8 | Durasi sesi tidak aktif sebelum dihapus (usulan 60 menit)? | F6 |
| OPEN-9 | Apakah PDF SOP berbasis teks atau hasil scan? Bila scan, perlu OCR. | F5, F8 |
| OPEN-10 | Setujukah dengan target metrik pada bagian 9, atau ada angka dan tenggat sendiri (mis. siap sebelum program kerja/semester tertentu)? | Bagian 9 |
| OPEN-11 (BLOCKER) | Kebijakan data membatasi layanan pihak ketiga. Bot ini secara teknis memerlukan Telegram, penyedia LLM, dan hosting. Bagian mana yang dilarang dan data apa yang tercakup? Apakah LLM self-hosted wajib? Jawaban ini menentukan arsitektur, biaya, dan kelayakan MVP. | Seluruh MVP |
| OPEN-12 | Siapa developer/maintainer bot, dan siapa pemegang kredensial teknis (token bot, API key) selain admin PR? | Operasional |
| OPEN-13 | Anggaran bulanan (API dan server) dan batas penggunaan per user? | Biaya, edge case |
| OPEN-14 | Apakah metadata penggunaan tanpa isi pesan (UsageEvent) diizinkan oleh kebijakan data? | Metrik, bagian 7 |
| OPEN-15 | Apakah perlu kontrol anti-plagiarisme yang lebih ketat (mis. daftar sumber referensi terlarang), atau cukup aturan FR4.3? | F4 |
| OPEN-16 | Dashboard: siapa penggunanya (admin saja, atau manager juga) dan apa isinya (statistik penggunaan, kelola user dan peran, kelola SOP, atau lainnya)? | F10, F8 |
| OPEN-17 | Metode login dashboard: login lewat Telegram, email, atau lainnya? Siapa yang mengelola akunnya? | F10, F1, keamanan |
| OPEN-18 | Dashboard menggantikan perintah admin di Telegram (F8) atau melengkapinya? | F8, F10 |
| OPEN-19 | Di mana dashboard di-host, dan apakah itu diizinkan kebijakan data? Siapa yang memeliharanya? | Biaya, kebijakan data, operasional |
