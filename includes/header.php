<?php
declare(strict_types=1);
$pageTitle = $pageTitle ?? 'Web Admin & Dashboard F10 — CoPlan MMTCTV';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">
    globalThis.tailwind = globalThis.tailwind || {};
    globalThis.tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            'accent': '#C2410C',
            'success': '#006A63',
            'warning': '#B45309',
            'light-primary': '#9B2F00',
            'light-on-primary': '#FFFFFF',
            'light-primary-container': '#C2410C',
            'light-on-primary-container': '#FFECE7',
            'light-secondary': '#006A63',
            'light-on-secondary': '#FFFFFF',
            'light-secondary-container': '#99EFE5',
            'light-on-secondary-container': '#006F67',
            'light-tertiary': '#0051AF',
            'light-on-tertiary': '#FFFFFF',
            'light-tertiary-container': '#0069DE',
            'light-on-tertiary-container': '#ECF0FF',
            'light-error': '#BA1A1A',
            'light-on-error': '#FFFFFF',
            'light-error-container': '#FFDAD6',
            'light-on-error-container': '#93000A',
            'light-background': '#FAF9F5',
            'light-on-background': '#1B1C1A',
            'light-surface': '#FAF9F5',
            'light-surface-dim': '#DBDAD6',
            'light-surface-bright': '#FAF9F5',
            'light-surface-container-lowest': '#FFFFFF',
            'light-surface-container-low': '#F5F4F0',
            'light-surface-container': '#EFEEEA',
            'light-surface-container-high': '#E9E8E4',
            'light-surface-container-highest': '#E3E2DF',
            'light-on-surface': '#1B1C1A',
            'light-surface-variant': '#FFDBD0',
            'light-on-surface-variant': '#59413A',
            'light-outline': '#8D7168',
            'light-outline-variant': '#E1BFB5',
            'light-inverse-surface': '#30312E',
            'light-inverse-on-surface': '#F2F1ED',
            'light-inverse-primary': '#FFB59D',
          },
          borderRadius: {
            'sm': '6px',
            'DEFAULT': '8px',
            'md': '12px',
            'lg': '16px',
            'xl': '24px',
            'full': '9999px',
          },
          spacing: {
            'gutter-xs': '4px',
            'gutter-sm': '8px',
            'gutter-md': '16px',
            'gutter-lg': '24px',
            'gutter-xl': '32px',
            'section': '48px',
            'page-margin': '24px',
          },
          fontFamily: {
            'display': ['"Space Grotesk"', 'sans-serif'],
            'headline': ['"Space Grotesk"', 'sans-serif'],
            'title': ['"Plus Jakarta Sans"', 'sans-serif'],
            'body': ['"Plus Jakarta Sans"', 'sans-serif'],
            'label': ['"JetBrains Mono"', 'sans-serif'],
          },
          fontSize: {
            'display-lg': ['40px', { lineHeight: '48px', letterSpacing: '-0.5px', fontWeight: '700' }],
            'display-lg-mobile': ['28px', { lineHeight: '34px', letterSpacing: '-0.25px', fontWeight: '700' }],
            'headline-lg': ['28px', { lineHeight: '34px', letterSpacing: '-0.25px', fontWeight: '700' }],
            'headline-md': ['20px', { lineHeight: '28px', letterSpacing: '-0.1px', fontWeight: '600' }],
            'title-md': ['16px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '600' }],
            'body-md': ['14px', { lineHeight: '22px', letterSpacing: '0px', fontWeight: '400' }],
            'label-lg': ['13px', { lineHeight: '18px', letterSpacing: '0.1px', fontWeight: '600' }],
            'label-sm': ['11px', { lineHeight: '16px', letterSpacing: '0.2px', fontWeight: '500' }],
          },
        },
      },
    };
  </script>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <style>
    .material-symbols-outlined { display: inline-block; width: 1em; height: 1em; line-height: 1 !important; box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle; }
  </style>
</head>
<body class="bg-light-surface text-light-on-surface font-body antialiased">
