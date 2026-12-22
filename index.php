<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$authUser = require_auth();
$isAdmin = is_admin();
$pdo = db();

// 1. KPI & Statistik Agregat dari database (FR10.3 & FR10.4)
$totalMembers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$activeMembers30d = (int)$pdo->query(
    'SELECT COUNT(DISTINCT telegram_user_id) FROM usage_events WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)'
)->fetchColumn();
$activationPct = $totalMembers > 0 ? round(($activeMembers30d / $totalMembers) * 100, 1) : 0.0;

$ratingRow = $pdo->query(
    "SELECT SUM(rating = 'up') AS up_cnt, COUNT(rating) AS total_rated FROM usage_events WHERE rating IS NOT NULL"
)->fetch();
$ratingPct = ((int)($ratingRow['total_rated'] ?? 0)) > 0
    ? round(((int)$ratingRow['up_cnt'] / (int)$ratingRow['total_rated']) * 100, 1)
    : 0.0;

// Latensi p90 SOP (dalam detik)
$latencies = $pdo->query(
    "SELECT latency_ms FROM usage_events WHERE feature = 'sop' ORDER BY latency_ms ASC"
)->fetchAll(PDO::FETCH_COLUMN);
$p90Sec = 0.0;
if (count($latencies) > 0) {
    $idx = (int)ceil(0.9 * count($latencies)) - 1;
    $p90Sec = round(((int)$latencies[max(0, $idx)]) / 1000, 1);
}

$sopNotFoundCount = (int)$pdo->query(
    "SELECT COUNT(*) FROM usage_events WHERE feature = 'sop' AND status IN ('refused', 'ambiguous')"
)->fetchColumn();

// Distribusi penggunaan per fitur
$featureRows = $pdo->query(
    'SELECT feature, COUNT(*) AS cnt FROM usage_events GROUP BY feature'
)->fetchAll();
$featureCounts = ['sop' => 0, 'idea' => 0, 'script' => 0, 'modify' => 0, 'plan' => 0];
foreach ($featureRows as $fr) {
    $featureCounts[$fr['feature']] = (int)$fr['cnt'];
}
$maxFeatureCount = max(1, max($featureCounts));
$scriptModifyCount = $featureCounts['script'] + $featureCounts['modify'];

// Celah Dokumen SOP (refused / ambiguous)
$sopGaps = $pdo->query(
    "SELECT gap_topic, status, COUNT(*) AS cnt
     FROM usage_events
     WHERE feature = 'sop' AND gap_topic IS NOT NULL AND status IN ('refused', 'ambiguous')
     GROUP BY gap_topic, status
     ORDER BY cnt DESC
     LIMIT 5"
)->fetchAll();

// 2. Daftar Whitelist Anggota
$usersList = $pdo->query(
    'SELECT telegram_user_id, display_name, role, is_active, created_at FROM users ORDER BY FIELD(role, "Admin", "Manager", "Staf PR", "Crew"), display_name ASC'
)->fetchAll();

// 3. Dokumen SOP Aktif & Riwayat
$activeSop = $pdo->query(
    'SELECT * FROM sop_documents WHERE is_active = 1 ORDER BY uploaded_at DESC LIMIT 1'
)->fetch();
$sopHistory = $pdo->query(
    'SELECT d.*, u.display_name AS uploader_name
     FROM sop_documents d
     LEFT JOIN users u ON u.telegram_user_id = d.uploaded_by
     ORDER BY d.uploaded_at DESC'
)->fetchAll();

$csrfToken = csrf_token();
$pageTitle = 'Web Admin & Dashboard F10 — CoPlan MMTCTV';
require __DIR__ . '/includes/header.php';
?>

<div class="min-h-screen flex flex-col lg:flex-row">
  <?php require __DIR__ . '/includes/sidebar.php'; ?>

  <!-- Main Content Workspace -->
  <main class="flex-1 p-gutter-lg lg:p-gutter-xl max-w-[1200px] flex flex-col gap-gutter-lg">
    <!-- Global Topbar -->
    <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md pb-gutter-md border-b border-light-outline-variant">
      <div>
        <h1 id="pageTitle" class="font-headline text-headline-lg text-light-on-surface">Statistik Penggunaan Agregat</h1>
        <p id="pageSubtitle" class="font-body text-body-md text-light-on-surface-variant mt-gutter-xs">
          Metrik operasional dari UsageEvent tanpa menyimpan atau menampilkan isi percakapan user.
        </p>
      </div>
      <div class="flex items-center gap-gutter-sm shrink-0">
        <span id="topbarSopBadge" class="px-gutter-sm py-gutter-xs rounded-full bg-light-secondary-container text-light-on-secondary-container font-label text-label-sm">
          <?php if ($activeSop): ?>
            SOP Aktif: <?= e($activeSop['version_label']) ?> (<?= (int)$activeSop['chunk_count'] ?> chunks)
          <?php else: ?>
            SOP Belum Diunggah
          <?php endif; ?>
        </span>
      </div>
    </header>

    <!-- TAB 1: OVERVIEW & ANALYTICS (WEB-02) -->
    <section id="tab-overview" class="tab-panel flex flex-col gap-gutter-lg">
      <!-- Privacy Notice -->
      <div class="rounded-md bg-light-surface-container-low border border-light-outline-variant px-gutter-md py-gutter-sm flex items-center gap-gutter-sm">
        <span class="material-symbols-outlined text-[20px] text-light-secondary shrink-0" aria-hidden="true">shield_lock</span>
        <p class="font-body text-body-md text-light-on-surface-variant">
          <strong class="text-light-on-surface">Privasi Terjaga (FR10.4):</strong> Dashboard ini hanya menghitung frekuensi fitur, latensi, dan rating 👍/👎. Isi ide, script, dan riwayat chat staf PR dihapus otomatis setiap 60 menit.
        </p>
      </div>

      <!-- 4 KPI Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter-md items-stretch">
        <article class="h-full rounded-md bg-light-surface-container-lowest border border-light-outline-variant p-gutter-lg flex flex-col justify-between gap-gutter-sm">
          <div class="font-label text-label-sm text-light-on-surface-variant uppercase">Aktivasi 30 Hari</div>
          <div class="font-headline text-headline-lg text-light-on-surface tabular-nums"><?= e((string)$activationPct) ?>%</div>
          <div class="font-body text-body-md text-light-secondary"><?= $activeMembers30d ?> dari <?= $totalMembers ?> anggota aktif</div>
        </article>

        <article class="h-full rounded-md bg-light-surface-container-lowest border border-light-outline-variant p-gutter-lg flex flex-col justify-between gap-gutter-sm">
          <div class="font-label text-label-sm text-light-on-surface-variant uppercase">Rating Positif (👍)</div>
          <div class="font-headline text-headline-lg text-light-on-surface tabular-nums"><?= e((string)$ratingPct) ?>%</div>
          <div class="font-body text-body-md text-light-secondary"><?= $ratingPct >= 75 ? 'Melampaui target ≥ 75%' : 'Di bawah target ≥ 75%' ?></div>
        </article>

        <article class="h-full rounded-md bg-light-surface-container-lowest border border-light-outline-variant p-gutter-lg flex flex-col justify-between gap-gutter-sm">
          <div class="font-label text-label-sm text-light-on-surface-variant uppercase">Latensi p90 SOP</div>
          <div class="font-headline text-headline-lg text-light-on-surface tabular-nums"><?= e((string)$p90Sec) ?> dtk</div>
          <div class="font-body text-body-md text-light-secondary">Target p90 ≤ 10 detik</div>
        </article>

        <article class="h-full rounded-md bg-light-surface-container-lowest border border-light-outline-variant p-gutter-lg flex flex-col justify-between gap-gutter-sm">
          <div class="font-label text-label-sm text-light-on-surface-variant uppercase">SOP Tidak Ditemukan</div>
          <div class="font-headline text-headline-lg text-light-primary tabular-nums"><?= $sopNotFoundCount ?></div>
          <div class="font-body text-body-md text-light-on-surface-variant">Sinyal perlu update PDF</div>
        </article>
      </div>

      <!-- Feature Distribution & SOP Gaps -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter-lg">
        <div class="rounded-md bg-light-surface-container-lowest border border-light-outline-variant p-gutter-lg flex flex-col gap-gutter-md">
          <h2 class="font-headline text-headline-md text-light-on-surface">Penggunaan per Fitur</h2>
          <div class="flex flex-col gap-gutter-md">
            <div>
              <div class="flex justify-between font-body text-body-md mb-1">
                <span>F5 · Tanya Jawab SOP (Crew &amp; PR)</span>
                <span class="font-label text-label-sm tabular-nums"><?= $featureCounts['sop'] ?> sesi</span>
              </div>
              <div class="w-full h-2.5 rounded-full bg-light-surface-container-high overflow-hidden">
                <div class="h-full bg-light-secondary rounded-full" style="width: <?= round(($featureCounts['sop'] / $maxFeatureCount) * 100) ?>%"></div>
              </div>
            </div>
            <div>
              <div class="flex justify-between font-body text-body-md mb-1">
                <span>F2 · Generator Ide Konten (PR)</span>
                <span class="font-label text-label-sm tabular-nums"><?= $featureCounts['idea'] ?> sesi</span>
              </div>
              <div class="w-full h-2.5 rounded-full bg-light-surface-container-high overflow-hidden">
                <div class="h-full bg-light-primary rounded-full" style="width: <?= round(($featureCounts['idea'] / $maxFeatureCount) * 100) ?>%"></div>
              </div>
            </div>
            <div>
              <div class="flex justify-between font-body text-body-md mb-1">
                <span>F3/F4 · Kerangka Script &amp; Modifikasi</span>
                <span class="font-label text-label-sm tabular-nums"><?= $scriptModifyCount ?> sesi</span>
              </div>
              <div class="w-full h-2.5 rounded-full bg-light-surface-container-high overflow-hidden">
                <div class="h-full bg-light-primary-container rounded-full" style="width: <?= min(100, round(($scriptModifyCount / $maxFeatureCount) * 100)) ?>%"></div>
              </div>
            </div>
            <div>
              <div class="flex justify-between font-body text-body-md mb-1">
                <span>F7 · Ekspor Ringkasan Planner</span>
                <span class="font-label text-label-sm tabular-nums"><?= $featureCounts['plan'] ?> sesi</span>
              </div>
              <div class="w-full h-2.5 rounded-full bg-light-surface-container-high overflow-hidden">
                <div class="h-full bg-light-tertiary rounded-full" style="width: <?= round(($featureCounts['plan'] / $maxFeatureCount) * 100) ?>%"></div>
              </div>
            </div>
          </div>
        </div>

        <div class="rounded-md bg-light-surface-container-lowest border border-light-outline-variant p-gutter-lg flex flex-col gap-gutter-md">
          <div class="flex items-center justify-between gap-2">
            <h2 class="font-headline text-headline-md text-light-on-surface">Celah Dokumen SOP</h2>
            <button type="button" onclick="switchTab('sop')" class="font-label text-label-sm text-light-primary hover:underline shrink-0">Perbarui SOP →</button>
          </div>
          <div class="divide-y divide-light-outline-variant">
            <?php if (empty($sopGaps)): ?>
              <div class="py-gutter-md font-body text-body-md text-light-on-surface-variant">Belum ada celah SOP yang tercatat.</div>
            <?php else: ?>
              <?php foreach ($sopGaps as $gap): ?>
                <div class="py-gutter-sm flex items-center justify-between gap-2">
                  <div>
                    <div class="font-body text-body-md font-semibold text-light-on-surface">Kategori: <?= e($gap['gap_topic']) ?></div>
                    <div class="font-label text-label-sm text-light-on-surface-variant">Status: <?= e($gap['status']) ?> · <?= (int)$gap['cnt'] ?> kali tercatat</div>
                  </div>
                  <?php if ($gap['status'] === 'refused'): ?>
                    <span class="px-gutter-sm py-gutter-xs rounded-full bg-light-error-container text-light-on-error-container font-label text-label-sm">Perlu Revisi</span>
                  <?php else: ?>
                    <span class="px-gutter-sm py-gutter-xs rounded-full bg-light-surface-variant text-light-on-surface-variant font-label text-label-sm">Ambigu</span>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>

    <!-- TAB 2: WHITELIST & ROLE MANAGER (WEB-03) -->
    <section id="tab-whitelist" class="tab-panel hidden flex-col gap-gutter-lg">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-md">
        <div class="flex flex-wrap items-center gap-gutter-sm">
          <div class="relative">
            <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2" aria-hidden="true">search</span>
            <input id="searchInput" type="text" oninput="filterTable()" placeholder="Cari nama atau ID Telegram..." class="pl-9 pr-gutter-md py-gutter-sm rounded border border-light-outline-variant bg-light-surface-container-lowest font-body text-body-md text-light-on-surface w-64">
          </div>
          <select id="roleFilter" onchange="filterTable()" aria-label="Filter role anggota" class="px-gutter-md py-gutter-sm rounded border border-light-outline-variant bg-light-surface-container-lowest font-body text-body-md text-light-on-surface">
            <option value="all">Semua Role (<?= $totalMembers ?>)</option>
            <option value="Admin">Admin</option>
            <option value="Manager">Manager</option>
            <option value="Staf PR">Staf PR</option>
            <option value="Crew">Crew</option>
          </select>
        </div>
        <?php if ($isAdmin): ?>
          <button type="button" onclick="toggleModal(true)" class="inline-flex items-center justify-center gap-gutter-sm px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary font-body text-label-lg hover:bg-light-primary-container transition duration-100">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_add</span>
            <span>Tambah Anggota</span>
          </button>
        <?php endif; ?>
      </div>

      <div class="w-full overflow-x-auto rounded-md border border-light-outline-variant bg-light-surface-container-lowest">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="border-b border-light-outline-variant bg-light-surface-container-low">
              <th scope="col" class="px-gutter-md py-gutter-sm font-label text-label-sm text-light-on-surface-variant uppercase">Anggota</th>
              <th scope="col" class="px-gutter-md py-gutter-sm font-label text-label-sm text-light-on-surface-variant uppercase">Telegram ID</th>
              <th scope="col" class="px-gutter-md py-gutter-sm font-label text-label-sm text-light-on-surface-variant uppercase">Role</th>
              <th scope="col" class="px-gutter-md py-gutter-sm font-label text-label-sm text-light-on-surface-variant uppercase">Akses Bot</th>
              <?php if ($isAdmin): ?>
                <th scope="col" class="px-gutter-md py-gutter-sm font-label text-label-sm text-light-on-surface-variant uppercase text-right">Aksi</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody id="whitelistBody" class="divide-y divide-light-outline-variant">
            <?php foreach ($usersList as $member): ?>
              <?php
                $badgeClass = match ($member['role']) {
                    'Admin' => 'bg-light-primary text-light-on-primary',
                    'Manager' => 'bg-light-tertiary-container text-light-on-tertiary-container',
                    'Staf PR' => 'bg-light-surface-variant text-light-on-surface-variant',
                    default => 'bg-light-surface-container-high text-light-on-surface',
                };
                $isSelf = ((int)$member['telegram_user_id'] === (int)$authUser['telegram_user_id']);
              ?>
              <tr data-role="<?= e($member['role']) ?>" data-id="<?= (int)$member['telegram_user_id'] ?>" class="wl-row hover:bg-light-surface-container-low">
                <td class="px-gutter-md py-gutter-sm font-body text-body-md font-semibold text-light-on-surface"><?= e($member['display_name']) ?></td>
                <td class="px-gutter-md py-gutter-sm font-label text-label-sm text-light-on-surface-variant tabular-nums"><?= e((string)$member['telegram_user_id']) ?></td>
                <td class="px-gutter-md py-gutter-sm">
                  <?php if ($isAdmin && !$isSelf): ?>
                    <select onchange="updateRole(<?= (int)$member['telegram_user_id'] ?>, this.value, this)" aria-label="Ubah role <?= e($member['display_name']) ?>" class="px-gutter-sm py-gutter-xs rounded-full border border-light-outline-variant bg-light-surface-container-low font-label text-label-sm text-light-on-surface">
                      <?php foreach (['Admin', 'Manager', 'Staf PR', 'Crew'] as $rOpt): ?>
                        <option value="<?= e($rOpt) ?>" <?= $member['role'] === $rOpt ? 'selected' : '' ?>><?= e($rOpt) ?></option>
                      <?php endforeach; ?>
                    </select>
                  <?php else: ?>
                    <span class="px-gutter-sm py-gutter-xs rounded-full <?= $badgeClass ?> font-label text-label-sm"><?= e($member['role']) ?></span>
                  <?php endif; ?>
                </td>
                <td class="px-gutter-md py-gutter-sm">
                  <button
                    type="button"
                    role="switch"
                    aria-checked="<?= $member['is_active'] ? 'true' : 'false' ?>"
                    <?= (!$isAdmin || $isSelf) ? 'disabled' : '' ?>
                    onclick="toggleSwitch(this, <?= (int)$member['telegram_user_id'] ?>)"
                    class="px-gutter-sm py-gutter-xs rounded-full font-label text-label-sm <?= $member['is_active'] ? 'bg-light-secondary-container text-light-on-secondary-container' : 'bg-light-error-container text-light-on-error-container' ?> disabled:opacity-60">
                    <?= $member['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                  </button>
                </td>
                <?php if ($isAdmin): ?>
                  <td class="px-gutter-md py-gutter-sm text-right">
                    <?php if (!$isSelf): ?>
                      <button type="button" onclick="deleteMember(<?= (int)$member['telegram_user_id'] ?>, this)" class="text-light-error hover:underline font-label text-label-sm">Hapus</button>
                    <?php else: ?>
                      <span class="font-label text-label-sm text-light-on-surface-variant">Anda</span>
                    <?php endif; ?>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- TAB 3: DOKUMEN SOP PDF (WEB-04) -->
    <section id="tab-sop" class="tab-panel hidden flex-col gap-gutter-lg">
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter-lg">
        <!-- Active SOP Card -->
        <article class="rounded-md bg-light-surface-container-lowest border border-light-outline-variant p-gutter-lg flex flex-col justify-between gap-gutter-md">
          <?php if ($activeSop): ?>
            <div>
              <div class="flex items-center justify-between gap-2 mb-gutter-sm">
                <span class="px-gutter-sm py-gutter-xs rounded-full bg-light-secondary-container text-light-on-secondary-container font-label text-label-sm">Aktif di Bot</span>
                <span class="font-label text-label-sm text-light-on-surface-variant"><?= e(date('d M Y', strtotime($activeSop['uploaded_at']))) ?></span>
              </div>
              <h2 class="font-headline text-headline-md text-light-on-surface"><?= e($activeSop['title']) ?></h2>
              <p class="font-body text-body-md text-light-on-surface-variant mt-gutter-xs">
                <?= (int)$activeSop['page_count'] ?> halaman · <?= (int)$activeSop['chunk_count'] ?> chunks terindeks. Menjadi satu-satunya sumber jawaban fitur F5 di Telegram.
              </p>
            </div>
            <div class="pt-gutter-md border-t border-light-outline-variant flex items-center gap-gutter-sm font-label text-label-sm text-light-secondary">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>
              <span>Terverifikasi berbasis teks (bukan scan)</span>
            </div>
          <?php else: ?>
            <div class="font-body text-body-md text-light-on-surface-variant">Belum ada dokumen SOP aktif.</div>
          <?php endif; ?>
        </article>

        <!-- Upload Form -->
        <div class="rounded-md bg-light-surface-container-lowest border border-light-outline-variant p-gutter-lg flex flex-col gap-gutter-md">
          <h2 class="font-headline text-headline-md text-light-on-surface">Unggah &amp; Indeks Ulang</h2>
          <?php if ($isAdmin): ?>
            <form id="sopUploadForm" onsubmit="uploadSop(event)" class="flex flex-col gap-gutter-md">
              <div class="flex flex-col gap-gutter-xs">
                <label for="sopVersionInput" class="font-label text-label-sm text-light-on-surface-variant uppercase">Label Versi</label>
                <input id="sopVersionInput" name="version_label" type="text" placeholder="Contoh: v2.5" class="px-gutter-md py-gutter-sm rounded border border-light-outline-variant bg-light-surface-container-low font-label text-label-sm text-light-on-surface">
              </div>
              <div id="sopDropBox" class="rounded-md border-2 border-dashed border-light-outline-variant bg-light-surface-container-low p-gutter-lg text-center flex flex-col items-center gap-gutter-sm">
                <span class="material-symbols-outlined text-[28px] text-light-primary" aria-hidden="true">upload_file</span>
                <div class="font-title text-title-md text-light-on-surface">Pilih file PDF SOP baru (maks. 15 MB)</div>
                <p class="font-body text-body-md text-light-on-surface-variant">Jika indexing gagal atau PDF hasil scan, versi aktif sebelumnya tetap dipertahankan.</p>
                <input id="sopFileInput" name="sop_pdf" type="file" accept=".pdf,application/pdf" required class="text-xs font-body text-light-on-surface-variant">
                <button type="submit" class="mt-gutter-xs px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary font-body text-label-lg hover:bg-light-primary-container transition duration-100">
                  Unggah &amp; Indeks SOP
                </button>
              </div>
            </form>
          <?php else: ?>
            <div class="rounded-md bg-light-surface-container-low p-gutter-md font-body text-body-md text-light-on-surface-variant">
              Hanya Admin (Kepala Divisi PR) yang dapat mengunggah atau mengganti dokumen SOP.
            </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Riwayat Versi SOP -->
      <div class="rounded-md bg-light-surface-container-lowest border border-light-outline-variant p-gutter-lg flex flex-col gap-gutter-md">
        <h2 class="font-headline text-headline-md text-light-on-surface">Riwayat Versi Dokumen SOP</h2>
        <div class="divide-y divide-light-outline-variant">
          <?php foreach ($sopHistory as $doc): ?>
            <?php
    $pdfRef = str_replace('\\', '/', (string)($doc['file_ref'] ?? ''));

    $pdfRefValid = preg_match(
        '#^uploads/sop/[a-zA-Z0-9._-]+\.pdf$#i',
        $pdfRef
    );

    $pdfExists = $pdfRefValid &&
        is_file(__DIR__ . '/' . $pdfRef);
?>
            <div class="py-gutter-sm flex flex-col sm:flex-row sm:items-center justify-between gap-gutter-sm">
              <div>
                <div class="font-body text-body-md font-semibold text-light-on-surface">
                  <?= e($doc['title']) ?> <span class="font-label text-label-sm text-light-primary">(<?= e($doc['version_label']) ?>)</span>
                </div>
                <div class="font-label text-label-sm text-light-on-surface-variant">
                  <?= (int)$doc['page_count'] ?> hal · <?= (int)$doc['chunk_count'] ?> chunks · Diunggah oleh <?= e($doc['uploader_name'] ?? 'Admin') ?>
                </div>
              </div>
              <div class="flex items-center gap-gutter-sm">
                <?php if ($doc['is_active']): ?>
                  <span class="px-gutter-sm py-gutter-xs rounded-full bg-light-secondary-container text-light-on-secondary-container font-label text-label-sm">Aktif</span>
                <?php elseif ($isAdmin): ?>
                  <button type="button" onclick="activateSop(<?= (int)$doc['doc_id'] ?>)" class="px-gutter-sm py-gutter-xs rounded border border-light-outline-variant font-label text-label-sm hover:bg-light-surface-container-low">
                    Aktifkan Versi Ini
                  </button>
                <?php endif; ?>
                <?php if ($pdfExists): ?>
    <a href="<?= e($pdfRef) ?>"
       target="_blank"
       rel="noopener"
       class="px-gutter-sm py-2 rounded-md bg-primary text-white text-sm">
        Lihat PDF
    </a>

    <a href="<?= e($pdfRef) ?>"
       download
       class="px-gutter-sm py-2 rounded-md bg-light-surface-container text-sm">
        Download PDF
    </a>
<?php else: ?>
    <span class="text-label-sm text-red-500">
        File PDF belum tersedia
    </span>
<?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  </main>
</div>

<?php if ($isAdmin): ?>
<!-- Add User Modal -->
<div id="addModal" class="hidden fixed inset-0 z-50 bg-light-on-surface/50 flex items-center justify-center p-gutter-md" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
  <form onsubmit="submitAddMember(event)" class="w-full max-w-md rounded-md bg-light-surface-container-lowest border border-light-outline-variant p-gutter-lg flex flex-col gap-gutter-md">
    <div class="flex items-center justify-between">
      <h2 id="modalTitle" class="font-headline text-headline-md text-light-on-surface">Tambah Anggota Whitelist</h2>
      <button type="button" onclick="toggleModal(false)" aria-label="Tutup modal" class="w-8 h-8 rounded flex items-center justify-center hover:bg-light-surface-container-low">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
      </button>
    </div>
    <div class="flex flex-col gap-gutter-xs">
      <label for="newDisplayName" class="font-label text-label-sm text-light-on-surface-variant uppercase">Nama Lengkap</label>
      <input id="newDisplayName" type="text" required placeholder="Contoh: Raka Pratama" class="px-gutter-md py-gutter-sm rounded border border-light-outline-variant bg-light-surface-container-low font-body text-body-md text-light-on-surface">
    </div>
    <div class="flex flex-col gap-gutter-xs">
      <label for="newTgId" class="font-label text-label-sm text-light-on-surface-variant uppercase">Telegram User ID (Numerik)</label>
      <input id="newTgId" type="text" required pattern="\d{5,15}" placeholder="Contoh: 849201923" class="px-gutter-md py-gutter-sm rounded border border-light-outline-variant bg-light-surface-container-low font-label text-label-sm text-light-on-surface">
    </div>
    <div class="flex flex-col gap-gutter-xs">
      <label for="newRole" class="font-label text-label-sm text-light-on-surface-variant uppercase">Role Akses</label>
      <select id="newRole" class="px-gutter-md py-gutter-sm rounded border border-light-outline-variant bg-light-surface-container-low font-body text-body-md text-light-on-surface">
        <option value="Crew">Crew (Hanya F5 SOP)</option>
        <option value="Staf PR">Staf PR (F2–F7)</option>
        <option value="Manager">Manager (F2–F7 + Analytics)</option>
        <option value="Admin">Admin (Akses Penuh)</option>
      </select>
    </div>
    <div class="flex justify-end gap-gutter-sm pt-gutter-sm border-t border-light-outline-variant">
      <button type="button" onclick="toggleModal(false)" class="px-gutter-md py-gutter-sm rounded border border-light-outline-variant font-body text-label-lg text-light-on-surface">Batal</button>
      <button type="submit" class="px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary font-body text-label-lg">Simpan ke Whitelist</button>
    </div>
  </form>
</div>
<?php endif; ?>

<script>
  const CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
  const tabMeta = {
    overview: {
      title: 'Statistik Penggunaan Agregat',
      sub: 'Metrik operasional dari UsageEvent tanpa menyimpan atau menampilkan isi percakapan user.'
    },
    whitelist: {
      title: 'Whitelist & Role Anggota',
      sub: 'Kelola kursi anggota UKM MMTC TV berdasarkan Telegram User ID.'
    },
    sop: {
      title: 'Dokumen SOP PDF & Indexer',
      sub: 'Unggah PDF berbasis teks untuk memperbarui basis pengetahuan fitur Tanya Jawab SOP (F5).'
    }
  };

  function switchTab(tab) {
    document.querySelectorAll('.nav-tab').forEach((btn) => {
      if (btn.dataset.tab === tab) {
        btn.classList.add('bg-light-primary', 'text-light-on-primary');
        btn.classList.remove('text-light-on-surface-variant', 'hover:bg-light-surface-container-low');
      } else {
        btn.classList.remove('bg-light-primary', 'text-light-on-primary');
        btn.classList.add('text-light-on-surface-variant', 'hover:bg-light-surface-container-low');
      }
    });
    document.querySelectorAll('.tab-panel').forEach((p) => {
      const isTarget = p.id === 'tab-' + tab;
      p.classList.toggle('hidden', !isTarget);
      p.classList.toggle('flex', isTarget);
    });
    document.getElementById('pageTitle').textContent = tabMeta[tab].title;
    document.getElementById('pageSubtitle').textContent = tabMeta[tab].sub;
  }

  function filterTable() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    const role = document.getElementById('roleFilter').value;
    document.querySelectorAll('.wl-row').forEach((row) => {
      const text = row.textContent.toLowerCase();
      const matchText = text.includes(q);
      const matchRole = role === 'all' || row.dataset.role === role;
      row.style.display = (matchText && matchRole) ? '' : 'none';
    });
  }

  function toggleModal(open) {
    const modal = document.getElementById('addModal');
    if (modal) modal.classList.toggle('hidden', !open);
  }

  async function postForm(url, formData) {
    formData.append('csrf_token', CSRF_TOKEN);
    const res = await fetch(url, { method: 'POST', body: formData });
    return await res.json();
  }

  async function submitAddMember(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('action', 'add');
    fd.append('display_name', document.getElementById('newDisplayName').value.trim());
    fd.append('telegram_user_id', document.getElementById('newTgId').value.trim());
    fd.append('role', document.getElementById('newRole').value);

    const data = await postForm('actions/whitelist_action.php', fd);
    if (data.ok) {
      showToast(data.message, 'success');
      toggleModal(false);
      setTimeout(() => location.reload(), 600);
    } else {
      showToast(data.message || 'Gagal menambah anggota.', 'error');
    }
  }

  async function toggleSwitch(btn, tgId) {
    const fd = new FormData();
    fd.append('action', 'toggle_status');
    fd.append('telegram_user_id', String(tgId));

    const data = await postForm('actions/whitelist_action.php', fd);
    if (data.ok) {
      const active = Boolean(data.is_active);
      btn.setAttribute('aria-checked', String(active));
      btn.textContent = active ? 'Aktif' : 'Nonaktif';
      btn.className = active
        ? 'px-gutter-sm py-gutter-xs rounded-full font-label text-label-sm bg-light-secondary-container text-light-on-secondary-container'
        : 'px-gutter-sm py-gutter-xs rounded-full font-label text-label-sm bg-light-error-container text-light-on-error-container';
      showToast(data.message, 'success');
    } else {
      showToast(data.message || 'Gagal mengubah status.', 'error');
    }
  }

  async function updateRole(tgId, role, selectEl) {
    const fd = new FormData();
    fd.append('action', 'update_role');
    fd.append('telegram_user_id', String(tgId));
    fd.append('role', role);

    const data = await postForm('actions/whitelist_action.php', fd);
    if (data.ok) {
      selectEl.closest('tr').dataset.role = role;
      showToast(data.message, 'success');
    } else {
      showToast(data.message || 'Gagal memperbarui role.', 'error');
    }
  }

  async function deleteMember(tgId, btn) {
    if (!confirm('Hapus anggota ini dari whitelist?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('telegram_user_id', String(tgId));

    const data = await postForm('actions/whitelist_action.php', fd);
    if (data.ok) {
      btn.closest('tr').remove();
      showToast(data.message, 'success');
    } else {
      showToast(data.message || 'Gagal menghapus anggota.', 'error');
    }
  }

  async function uploadSop(e) {
    e.preventDefault();
    const fileInput = document.getElementById('sopFileInput');
    if (!fileInput.files.length) return;

    const fd = new FormData();
    fd.append('action', 'upload');
    fd.append('version_label', document.getElementById('sopVersionInput').value.trim());
    fd.append('sop_pdf', fileInput.files[0]);

    const data = await postForm('actions/sop_action.php', fd);
    if (data.ok) {
      showToast(data.message, 'success');
      setTimeout(() => location.reload(), 700);
    } else {
      showToast(data.message || 'Gagal mengunggah SOP.', 'error');
    }
  }

  async function activateSop(docId) {
    const fd = new FormData();
    fd.append('action', 'activate');
    fd.append('doc_id', String(docId));

    const data = await postForm('actions/sop_action.php', fd);
    if (data.ok) {
      showToast(data.message, 'success');
      setTimeout(() => location.reload(), 600);
    } else {
      showToast(data.message || 'Gagal mengaktifkan SOP.', 'error');
    }
  }
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
