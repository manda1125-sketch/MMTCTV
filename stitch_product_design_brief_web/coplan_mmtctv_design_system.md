---
name: "CoPlan MMTCTV — Broadcast Studio"
description: "Dual-surface design system for CoPlan MMTCTV (Telegram Bot & Web Admin Dashboard F10), pairing broadcast control-room precision with warm editorial readability."
---

## Overview

CoPlan MMTCTV adalah sistem asisten produksi konten dan SOP resmi untuk 116 anggota UKM MMTC TV. Sistem desain ini menggabungkan **presisi ruang kendali siaran** (hierarki status yang tegas, sitasi monospaced, indikator TTL sesi) dengan **kenyamanan meja editorial studio** (kanvas kertas hangat anti-silau untuk audit SOP dan tabel whitelist).

Kepribadian visualnya terasa **cekatan, terpercaya, dan praktis**—dibuat untuk staf PR yang merencanakan konten TikTok/Reels di bawah tenggat waktu, crew baru yang butuh jawaban SOP akurat di lokasi produksi, serta Kepala Divisi PR yang mengelola tata kelola tanpa mengintip isi percakapan. Gaya ini menolak estetika AI generik (gradien ungu/biru) demi identitas media penyiaran kampus yang fungsional.

## Colors

Palet CoPlan MMTCTV berakar pada **Signal Terracotta** (`#9B2F00` / `#C2410C`) yang terinspirasi lampu *ON-AIR / REC* di studio MMTC TV, dipadukan dengan **Broadcast Teal** (`#006A63`) khusus untuk penandaan sitasi resmi SOP dan status validasi. Latar belakang **Warm Paper** (`#FAF9F5`) dipilih untuk mencegah kelelahan mata saat membaca dokumen SOP dan tabel 116 anggota, sementara **Studio Ink** (`#1B1C1A`) menjaga rasio kontras maksimal.

- **Primary (`#9B2F00` / container `#C2410C`):** Aksi utama, CTA unggah SOP, dan penanda navigasi aktif. Terpisah rona secara jelas dari `error` (`#BA1A1A`).
- **Secondary (`#006A63`):** Sitasi dokumen SOP (`[Bab · Hal]`), indikator indeks aktif, dan status keberhasilan.
- **Tertiary (`#0051AF`):** Tautan rujukan eksternal dan aksen informasi netral.
- **Neutral (`#FAF9F5` & `#1B1C1A`):** Permukaan bertingkat hangat dan teks utama kontras tinggi.

```yaml
colors:
  accent: "#C2410C"
  success: "#006A63"
  warning: "#B45309"
  light:
    primary: "#9B2F00"
    on-primary: "#FFFFFF"
    primary-container: "#C2410C"
    on-primary-container: "#FFECE7"
    secondary: "#006A63"
    on-secondary: "#FFFFFF"
    secondary-container: "#99EFE5"
    on-secondary-container: "#006F67"
    tertiary: "#0051AF"
    on-tertiary: "#FFFFFF"
    tertiary-container: "#0069DE"
    on-tertiary-container: "#ECF0FF"
    error: "#BA1A1A"
    on-error: "#FFFFFF"
    error-container: "#FFDAD6"
    on-error-container: "#93000A"
    background: "#FAF9F5"
    on-background: "#1B1C1A"
    surface: "#FAF9F5"
    surface-dim: "#DBDAD6"
    surface-bright: "#FAF9F5"
    surface-container-lowest: "#FFFFFF"
    surface-container-low: "#F5F4F0"
    surface-container: "#EFEEEA"
    surface-container-high: "#E9E8E4"
    surface-container-highest: "#E3E2DF"
    on-surface: "#1B1C1A"
    surface-variant: "#FFDBD0"
    on-surface-variant: "#59413A"
    outline: "#8D7168"
    outline-variant: "#E1BFB5"
    inverse-surface: "#30312E"
    inverse-on-surface: "#F2F1ED"
    inverse-primary: "#FFB59D"
  dark:
    primary: "#FFB59D"
    on-primary: "#5D1800"
    primary-container: "#C2410C"
    on-primary-container: "#FFECE7"
    secondary: "#80D5CB"
    on-secondary: "#003733"
    secondary-container: "#007068"
    on-secondary-container: "#9AF0E5"
    tertiary: "#ADC6FF"
    on-tertiary: "#002E69"
    tertiary-container: "#0069DE"
    on-tertiary-container: "#ECF0FF"
    error: "#FFB4AB"
    on-error: "#690005"
    error-container: "#93000A"
    on-error-container: "#FFDAD6"
    background: "#121412"
    on-background: "#E3E2DF"
    surface: "#121412"
    surface-dim: "#121412"
    surface-bright: "#383937"
    surface-container-lowest: "#0D0F0D"
    surface-container-low: "#1B1C1A"
    surface-container: "#1F201E"
    surface-container-high: "#292A28"
    surface-container-highest: "#343533"
    on-surface: "#E3E2DF"
    surface-variant: "#59413A"
    on-surface-variant: "#E1BFB5"
    outline: "#A88A81"
    outline-variant: "#59413A"
    inverse-surface: "#E3E2DF"
    inverse-on-surface: "#30312E"
    inverse-primary: "#AC3400"
```

## Typography

Sistem tipografi memadukan tiga keluarga font Google Fonts untuk memisahkan hierarki judul, isi bacaan Bahasa Indonesia, dan metadata teknis:

- **Display & Headline (`Space Grotesk`):** Geometris dan berkarakter studio siaran untuk judul layar dan angka KPI.
- **Body & UI (`Plus Jakarta Sans`):** Dirancang dengan keterbacaan tinggi untuk imbuhan panjang Bahasa Indonesia pada jawaban SOP dan tabel admin.
- **Monospace (`JetBrains Mono`):** Wajib digunakan pada Telegram User ID, sitasi halaman SOP (`[Bab 3 · Hal. 12]`), perintah bot (`/ide`, `/sop`), dan penghitung waktu TTL sesi (`54:12`).

```yaml
typography:
  display-lg:
    fontFamily: "Space Grotesk"
    fontSize: 40px
    fontWeight: 700
    lineHeight: 48px
    letterSpacing: -0.5px
  display-lg-mobile:
    fontFamily: "Space Grotesk"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-lg:
    fontFamily: "Space Grotesk"
    fontSize: 28px
    fontWeight: 700
    lineHeight: 34px
    letterSpacing: -0.25px
  headline-md:
    fontFamily: "Space Grotesk"
    fontSize: 20px
    fontWeight: 600
    lineHeight: 28px
    letterSpacing: -0.1px
  title-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 16px
    fontWeight: 600
    lineHeight: 24px
    letterSpacing: 0px
  body-md:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 22px
    letterSpacing: 0px
  label-lg:
    fontFamily: "Plus Jakarta Sans"
    fontSize: 13px
    fontWeight: 600
    lineHeight: 18px
    letterSpacing: 0.1px
  label-sm:
    fontFamily: "JetBrains Mono"
    fontSize: 11px
    fontWeight: 500
    lineHeight: 16px
    letterSpacing: 0.2px
```

## Layout & Spacing

Web Dashboard F10 menggunakan **Fixed-Max-Width Grid (1200px)** di desktop dengan sidebar navigasi tetap `260px`, dan **Fluid Grid** 1 kolom di mobile (`< 640px`). Ritme jarak mengikuti kelipatan dasar **4px** (`4px`, `8px`, `12px`, `16px`, `24px`, `32px`, `48px`) untuk memisahkan padding internal komponen (`8px–16px`) dari jarak antar-seksi halaman (`24px–48px`).

```yaml
spacing:
  gutter-xs: 4px
  gutter-sm: 8px
  gutter-md: 16px
  gutter-lg: 24px
  gutter-xl: 32px
  section: 48px
  page-margin: 24px
```

## Elevation & Depth

Hierarki kedalaman mengutamakan **Tonal Layers + Hairline Outlines** (`1px solid #E1BFB5` atau `outline-variant`) daripada bayangan tebal, sehingga tabel whitelist 116 anggota dan kartu metrik tetap tajam dan ringan di layar laptop mahasiswa. Modal dan popover menggunakan bayangan ambient lembut (`0 8px 24px rgba(27, 28, 26, 0.08)`).

## Shapes

Bahasa bentuk memadukan ketegasan teknis dengan sudut yang ramah sentuhan: input dan badge menggunakan radius kecil (`6px`), kartu dan modal menggunakan radius sedang (`12px`), sedangkan pill status role dan sitasi SOP menggunakan radius penuh (`9999px`).

```yaml
rounded:
  sm: 6px
  DEFAULT: 8px
  md: 12px
  lg: 16px
  xl: 24px
  full: 9999px
```

## Motion & Micro-interaction

Gerakan bersifat cepat, fungsional, dan bebas dekorasi berlebih. Perubahan status tombol dan toggle whitelist selesai dalam `100ms` agar terasa responsif; panel atau modal masuk dengan perlambatan halus (`220ms`) dan keluar lebih cepat (`140ms`). Hormati `prefers-reduced-motion` dan hindari animasi pada properti tata letak.

```yaml
motion:
  state-change:
    duration: 100ms
    delay: 0ms
    timingFunction: ease-out
  surface-enter:
    duration: 220ms
    delay: 0ms
    timingFunction: cubic-bezier(0.2, 0, 0, 1)
  surface-exit:
    duration: 140ms
    delay: 0ms
    timingFunction: cubic-bezier(0.3, 0, 1, 1)
```

## Voice & Content Strategy

- **Tone of Voice:** Kasual-profesional, langsung ke inti, dan jujur terhadap batasan sistem (misalnya menyatakan secara eksplisit bahwa bot tidak membuka link dan sesi berakhir dalam 60 menit).
- **Capitalisation:** Gunakan *Sentence case* untuk judul, label tombol, dan menu navigasi; gunakan huruf kapital hanya untuk akronim resmi (`SOP`, `PR`, `MMTC TV`, `ID`, `PDF`).
- **Button Labels:** Gunakan frasa kata kerja yang menyebut hasil spesifik (`Unggah & Indeks SOP`, `Tambah Anggota`, `Salin Ringkasan Sesi`), hindari label generik seperti `OK` atau `Submit`.
- **State Copy:** Pesan error wajib menyebut penyebab dan langkah pemulihan (contoh: *"PDF terdeteksi sebagai hasil scan tanpa teks — ekspor ulang sebagai PDF teks dan unggah kembali"*).

## Components

Component implementations live as individual HTML sticker sheet files in
`components/`. Each file contains the canonical, styled HTML components with
`<!-- COMPONENT: name -->` comment markers. Read each file before use.

- **Badge** → `@components/badge.html` — `badge-numeric`, `badge-dot`
- **Button** → `@components/button.html` — `button-primary`, `button-icon`, `button-with-icon`
- **Card** → `@components/card.html` — `card-elevated`, `card-action`, `card-interactive`, `card-interactive-2`
- **Table** → `@components/table.html` — `table-standard`, `table-interactive`, `table-selectable`
- **Typography** → `@components/typography.html` — `typography-display`, `typography-body`, `typography-label`
