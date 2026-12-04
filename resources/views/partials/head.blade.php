<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)" />
<meta name="theme-color" content="#18181b" media="(prefers-color-scheme: dark)" />

<title>{{ $title ?? \App\Models\SystemSetting::get('app.name', config('app.name')) }}</title>

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

{{-- SweetAlert2 dimuat dari CDN hanya saat halaman menampilkan konfirmasi. --}}
<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin />
<script data-swal2-src src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js" defer></script>

{{-- ApexCharts dimuat dari CDN hanya saat halaman menampilkan grafik. --}}
<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin />

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance
