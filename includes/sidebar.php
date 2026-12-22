<?php
declare(strict_types=1);
/** @var array $authUser */
?>
<aside class="w-full lg:w-[260px] shrink-0 lg:min-h-screen bg-light-surface-container-lowest border-b lg:border-b-0 lg:border-r border-light-outline-variant p-gutter-lg flex flex-col justify-between gap-gutter-lg">
  <div class="flex flex-col gap-gutter-lg">
    <!-- Brand Header -->
    <div class="flex items-center justify-between gap-gutter-sm">
      <div>
        <div class="font-headline text-title-md text-light-on-surface">CoPlan MMTCTV</div>
        <div class="font-label text-label-sm text-light-primary">ADMIN CONSOLE · F10</div>
      </div>
      <span class="px-gutter-sm py-gutter-xs rounded-full bg-light-secondary-container text-light-on-secondary-container font-label text-label-sm">Bot Aktif</span>
    </div>

    <!-- Navigation Links -->
    <nav aria-label="Navigasi Dashboard Admin" class="flex lg:flex-col gap-gutter-xs overflow-x-auto">
      <button type="button" onclick="switchTab('overview')" data-tab="overview" class="nav-tab flex items-center gap-gutter-sm px-gutter-md py-gutter-sm rounded bg-light-primary text-light-on-primary font-body text-label-lg text-left whitespace-nowrap transition duration-100">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">analytics</span>
        <span>Statistik Penggunaan</span>
      </button>
      <button type="button" onclick="switchTab('whitelist')" data-tab="whitelist" class="nav-tab flex items-center gap-gutter-sm px-gutter-md py-gutter-sm rounded text-light-on-surface-variant hover:bg-light-surface-container-low font-body text-label-lg text-left whitespace-nowrap transition duration-100">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">group</span>
        <span>Whitelist Anggota</span>
      </button>
      <button type="button" onclick="switchTab('sop')" data-tab="sop" class="nav-tab flex items-center gap-gutter-sm px-gutter-md py-gutter-sm rounded text-light-on-surface-variant hover:bg-light-surface-container-low font-body text-label-lg text-left whitespace-nowrap transition duration-100">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">description</span>
        <span>Dokumen SOP PDF</span>
      </button>
    </nav>
  </div>

  <!-- Logged-in Admin Identity -->
  <div class="flex items-center justify-between lg:flex-col lg:items-stretch gap-gutter-sm pt-gutter-md border-t border-light-outline-variant">
    <div class="flex flex-col gap-gutter-xs">
      <div class="font-label text-label-sm text-light-on-surface-variant uppercase">Login via Telegram</div>
      <div class="font-body text-body-md font-semibold text-light-on-surface"><?= e($authUser['display_name']) ?></div>
      <div class="font-label text-label-sm text-light-on-surface-variant tabular-nums">ID: <?= e((string)$authUser['telegram_user_id']) ?> · <?= e($authUser['role']) ?></div>
    </div>
    <a href="logout.php" class="inline-flex items-center justify-center gap-gutter-xs px-gutter-md py-gutter-xs rounded border border-light-outline-variant hover:bg-light-surface-container-low font-body text-label-lg text-light-on-surface transition duration-100">
      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">logout</span>
      <span>Keluar</span>
    </a>
  </div>
</aside>
