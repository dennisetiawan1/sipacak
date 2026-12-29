@extends('layouts.app')
@section('title', $progress->exists ? 'Edit Laporan Kegiatan' : 'Input Laporan Kegiatan')
@push('styles')
<link href="{{ asset('assets/css/sipacak-progress-form.css') }}?v=20261206-progress-form-10" rel="stylesheet">
@endpush

@section('content')
@php
    $action = $progress->exists ? route('petugas.honor.update', [$penugasan, $progress]) : route('petugas.honor.store', $penugasan);
    $tglMin = ($penugasan->subKegiatan?->tanggal_mulai ?: $penugasan->pengaturan_honor_efektif?->honor_tanggal_mulai ?: $penugasan->kegiatan->tanggal_mulai)?->toDateString();
    $tglMax = ($penugasan->subKegiatan?->tanggal_selesai ?: $penugasan->pengaturan_honor_efektif?->honor_tanggal_selesai ?: $penugasan->kegiatan->tanggal_selesai)?->toDateString();
    $satuan = $honor?->satuan ?: 'satuan';
    $existingPhotos = $progress->exists ? $progress->foto : collect();
@endphp

<div class="pf">
    <nav class="pf-crumbs" aria-label="Breadcrumb">
        <a href="{{ route('petugas.dashboard') }}" aria-label="Beranda"><i class="bi bi-house-door-fill"></i></a>
        <span>/</span>
        <a href="{{ route('petugas.honor.index', $penugasan) }}">{{ $penugasan->subKegiatan?->nama_sub_kegiatan ?? $penugasan->kegiatan->nama_kegiatan }}</a>
        <span>/</span>
        <span aria-current="page">{{ $progress->exists ? 'Edit Laporan' : 'Input Laporan' }}</span>
    </nav>

    <header class="pf-hero">
        <span class="pf-hero-icon"><i class="bi bi-bar-chart-fill"></i></span>
        <div>
            <h1>{{ $progress->exists ? 'Edit Laporan Kegiatan' : 'Input Laporan Kegiatan' }}</h1>
            <p>{{ $penugasan->kegiatan->nama_kegiatan }}@if($penugasan->subKegiatan) · {{ $penugasan->subKegiatan->nama_sub_kegiatan }}@endif. Isi laporan, jumlah pekerjaan, dan foto dokumentasi.</p>
        </div>
    </header>

    @if($errors->any())
        <div class="alert alert-danger"><strong>Periksa kembali isian:</strong><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form id="progress-form" method="POST" enctype="multipart/form-data" novalidate action="{{ $action }}">
        @csrf
        @if($progress->exists) @method('PUT') @endif

        <div class="pf-panel">
            <section class="pf-date">
                <span class="pf-date-icon"><i class="bi bi-calendar3"></i></span>
                <div class="pf-date-field">
                    <label for="tanggal-progress">Tanggal</label>
                    <input id="tanggal-progress" class="form-control" type="date" name="tanggal" required
                        @if($tglMin) min="{{ $tglMin }}" @endif
                        @if($tglMax) max="{{ $tglMax }}" @endif
                        value="{{ old('tanggal', $progress->tanggal?->toDateString()) }}">
                    @error('tanggal')<small class="pf-error">{{ $message }}</small>@enderror
                </div>
            </section>

            {{-- 1. Laporan kegiatan --}}
            <section class="pf-issue">
                <span class="pf-round"><i class="bi bi-journal-text"></i></span>
                <div class="pf-issue-body">
                    <h2 class="pf-h2-title">Laporan Kegiatan</h2>
                    <p class="pf-hint">Ceritakan apa saja yang kamu kerjakan hari ini.</p>
                    <textarea class="form-control pf-issue-textarea" rows="5" minlength="150" maxlength="5000" name="laporan" data-counter required
                              placeholder="Contoh: Hari ini saya mendatangi 10 rumah di Desa X, melakukan wawancara, dan memeriksa kelengkapan dokumen. (minimal 150 karakter)">{{ old('laporan', $progress->laporan) }}</textarea>
                    <p class="pf-counter" data-counter-for>0 / 150 karakter minimum</p>
                    @error('laporan')<small class="pf-error">{{ $message }}</small>@enderror
                </div>
            </section>

            {{-- 2. Jumlah pekerjaan --}}
            <section class="pf-issue">
                <span class="pf-round"><i class="bi bi-clipboard-check"></i></span>
                <div class="pf-issue-body">
                    <h2 class="pf-h2-title">Jumlah Pekerjaan</h2>
                    <p class="pf-hint">Berapa {{ $satuan }} yang berhasil kamu selesaikan hari ini?</p>
                    <div class="pf-field">
                        <label for="jumlah">Jumlah selesai ({{ $satuan }})</label>
                        <input id="jumlah" type="number" name="jumlah" class="form-control" min="1" step="1" required
                               @if($ringkasan['sisa'] !== null) max="{{ $ringkasan['sisa'] }}" @endif
                               value="{{ old('jumlah', $progress->jumlah) }}" placeholder="Contoh: 10">
                        @if($ringkasan['sisa'] !== null)<small class="pf-hint">Sisa target kamu: {{ number_format($ringkasan['sisa'], 0, ',', '.') }} {{ $satuan }}</small>@endif
                        @error('jumlah')<small class="pf-error">{{ $message }}</small>@enderror
                    </div>
                </div>
            </section>

            {{-- 3. Foto (galeri/kamera + GPS + watermark, maks 250 KB) --}}
            <section class="pf-issue pf-issue-docs">
                <span class="pf-round"><i class="bi bi-camera-fill"></i></span>
                <div class="pf-issue-body">
                    <div class="documentation-section">
                        <div class="documentation-head"><div><span class="eyebrow">DOKUMENTASI</span><h4>Foto Kegiatan</h4><p>Pilih foto dari galeri atau ambil langsung dari kamera. Foto dari kamera otomatis dilengkapi lokasi GPS, waktu, dan watermark. Maksimal 250 KB per foto.</p></div></div>
                        <div class="documentation-subsection" data-documentation-group="honor">
                            <div class="documentation-subsection-head">
                                <div><strong>Foto Dokumentasi</strong><small>Minimal 1 foto · maksimal {{ $maxFoto }}</small></div>
                            </div>
                            <div class="documentation-list">
                                @foreach($existingPhotos as $photo)
                                    <div class="documentation-row documentation-existing" data-existing>
                                        <div class="documentation-file-area">
                                            <span class="documentation-file-name">{{ $photo->nama_file }}</span>
                                            @if($photo->latitude !== null && $photo->longitude !== null)
                                                <small class="doc-gps-saved">GPS: {{ number_format((float)$photo->latitude, 6, '.', '') }}, {{ number_format((float)$photo->longitude, 6, '.', '') }} · Akurasi {{ $photo->gps_accuracy }} m</small>
                                                @if($photo->captured_at)<small class="doc-gps-saved">Diambil: {{ $photo->captured_at->copy()->timezone('Asia/Jakarta')->format('d-m-Y H:i:s') }} WIB</small>@endif
                                                <a class="doc-map-link" href="https://www.google.com/maps?q={{ $photo->latitude }},{{ $photo->longitude }}" target="_blank" rel="noopener noreferrer">Lihat Lokasi</a>
                                            @else<small class="doc-gps-saved">Foto galeri · tanpa metadata GPS</small>@endif
                                        </div>
                                        <div class="documentation-preview"><img src="{{ route('petugas.honor.foto', [$penugasan, $photo->id]) }}" alt="Dokumentasi tersimpan"></div>
                                        <input type="checkbox" hidden name="hapus_dokumentasi[]" value="{{ $photo->id }}" @checked(in_array($photo->id, old('hapus_dokumentasi', [])))>
                                        <button type="button" class="btn btn-small documentation-remove" data-remove-existing>{{ in_array($photo->id, old('hapus_dokumentasi', [])) ? 'Batal hapus' : 'Hapus' }}</button>
                                    </div>
                                @endforeach
                            </div>
                            <div class="new-documentation-list" data-new-documentation-list="honor"></div>
                            <button type="button" class="btn btn-add-documentation mt-2" data-add-documentation="honor">+ Tambah Foto</button>
                        </div>
                        <p class="pf-error" data-photo-msg aria-live="polite"></p>
                    </div>
                </div>
            </section>
        </div>

        <div class="pf-actions">
            <a class="pf-btn-ghost" href="{{ route('petugas.honor.index', $penugasan) }}"><i class="bi bi-arrow-left"></i><span class="pf-btn-label">Batal</span></a>
            <button type="submit" class="pf-btn-primary"><i class="bi bi-send-fill"></i>{{ $progress->exists ? 'Simpan Perubahan' : 'Simpan Laporan' }}</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('progress-form');
    if (!form) return;
    const MAX_PHOTOS = {{ $maxFoto }};
    const MAX_BYTES = 250 * 1024;

    /* ---------- penghitung karakter ---------- */
    form.querySelectorAll('textarea[data-counter]').forEach(area => {
        const out = area.parentElement.querySelector('[data-counter-for]');
        const min = parseInt(area.getAttribute('minlength') || '0', 10);
        const update = () => {
            const n = area.value.trim().length;
            out.textContent = n >= min ? `${n} karakter` : `${n} / ${min} karakter minimum`;
            out.classList.toggle('is-ok', n >= min);
        };
        area.addEventListener('input', update); update();
    });

    /* ---------- dokumentasi foto: galeri atau kamera + GPS + watermark ---------- */
    const docLists = [...form.querySelectorAll('[data-new-documentation-list]')];
    const docAddButtons = [...form.querySelectorAll('[data-add-documentation]')];
    const photoMessage = form.querySelector('[data-photo-msg]');
    const MAX_GPS_ACCURACY = @json((float) config('sipacak.gps_max_accuracy', 50));
    const OFFICER_NAME = @json($penugasan->petugas->nama_lengkap ?? auth()->user()->name);
    const ACTIVITY_NAME = @json($penugasan->kegiatan->nama_kegiatan);
    let documentationIndex = 0;

    const showPhotoMessage = (message, type = 'error') => {
        photoMessage.textContent = message;
        photoMessage.classList.toggle('doc-photo-warning', type === 'warning');
    };
    const getPosition = () => new Promise((resolve, reject) => {
        if (!('geolocation' in navigator)) {
            reject(new Error('unavailable'));
            return;
        }
        navigator.geolocation.getCurrentPosition(resolve, reject, {
            enableHighAccuracy: true, timeout: 15000, maximumAge: 0
        });
    });
    const formatWib = date => new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta', day: '2-digit', month: 'long', year: 'numeric'
    }).format(date);
    const formatClockWib = date => {
        const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit',
            hourCycle: 'h23'
        }).formatToParts(date);
        const values = Object.fromEntries(parts.map(part => [part.type, part.value]));
        return `${values.hour}:${values.minute}:${values.second}`;
    };
    const gpsErrorMessage = error => {
        if (error?.code === 1) return 'Izin lokasi belum diberikan. Aktifkan akses lokasi pada browser untuk mengambil dokumentasi dengan GPS.';
        if (error?.code === 3) return 'Pengambilan lokasi melebihi batas waktu. Silakan coba kembali.';
        if (error?.code === 2 || error?.message === 'unavailable') return 'Lokasi GPS tidak tersedia. Pastikan GPS perangkat aktif dan coba kembali.';
        return 'Lokasi GPS tidak dapat diambil. Periksa izin lokasi perangkat dan coba kembali.';
    };
    const wrapText = (ctx, text, maxWidth) => {
        const words = String(text).split(/\s+/);
        const lines = [];
        let line = '';
        words.forEach(word => {
            const candidate = line ? `${line} ${word}` : word;
            if (line && ctx.measureText(candidate).width > maxWidth) {
                lines.push(line);
                line = word;
            } else line = candidate;
        });
        if (line) lines.push(line);
        return lines;
    };

    /* --- format teks watermark ------------------------------------------------ */
    const toDms = (value, positive, negative) => {
        const abs = Math.abs(value);
        const deg = Math.floor(abs);
        const minFloat = (abs - deg) * 60;
        const min = Math.floor(minFloat);
        const sec = ((minFloat - min) * 60).toFixed(3).replace('.', ',');
        return `${deg}°${min}'${sec}"${value >= 0 ? positive : negative}`;
    };
    const compass = degrees => {
        if (!Number.isFinite(degrees)) return '';
        const names = ['U', 'TL', 'T', 'TG', 'S', 'BD', 'B', 'BL'];
        return `${Math.round(degrees)}° ${names[Math.round(degrees / 45) % 8]}`;
    };
    const formatStamp = date => {
        const parts = Object.fromEntries(new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta', day: '2-digit', month: 'short', year: 'numeric',
            hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23'
        }).formatToParts(date).map(part => [part.type, part.value]));
        return `${parts.day} ${parts.month.replace('.', '')} ${parts.year} ${parts.hour}.${parts.minute}.${parts.second} WIB`;
    };
    const cleanArea = (value, prefixes) => {
        if (!value) return null;
        let text = String(value).trim();
        prefixes.forEach(prefix => { text = text.replace(new RegExp(`^${prefix}\\s+`, 'i'), ''); });
        return text || null;
    };

    /* --- alamat (Desa, Kecamatan, Kabupaten, Provinsi) lewat reverse geocoding -- */
    const fetchExternalJson = async (url, ms = 7000) => {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), ms);
        try {
            const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('http');
            return await response.json();
        } finally { clearTimeout(timer); }
    };
    const normalizeAddress = raw => ({
        desa: cleanArea(raw.desa, ['Desa', 'Kelurahan', 'Kel\\.?']),
        kecamatan: cleanArea(raw.kecamatan, ['Kecamatan', 'Kec\\.?']),
        kabupaten: cleanArea(raw.kabupaten, ['Kabupaten', 'Kab\\.?']),
        provinsi: cleanArea(raw.provinsi, ['Provinsi', 'Prov\\.?'])
    });
    async function reverseGeocode(lat, lng) {
        try {
            const data = await fetchExternalJson(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&zoom=18&accept-language=id&lat=${lat}&lon=${lng}`);
            const a = data.address || {};
            const desa = a.village || a.hamlet || a.neighbourhood || a.quarter || a.suburb || null;
            const kecamatan = a.municipality || a.city_district || a.district || a.town
                || (a.suburb && a.suburb !== desa ? a.suburb : null);
            const result = normalizeAddress({
                desa, kecamatan: kecamatan !== desa ? kecamatan : null,
                kabupaten: a.county || a.regency || a.city || a.state_district,
                provinsi: a.state
            });
            if (result.kabupaten || result.provinsi || result.desa) return result;
        } catch (e) { /* lanjut ke penyedia cadangan */ }
        try {
            const data = await fetchExternalJson(`https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=${lat}&longitude=${lng}&localityLanguage=id`);
            const byLevel = {};
            (data.localityInfo?.administrative || []).forEach(item => { byLevel[item.adminLevel] = item.name; });
            const result = normalizeAddress({
                desa: byLevel[7] || data.locality, kecamatan: byLevel[6],
                kabupaten: byLevel[5] || data.city, provinsi: byLevel[4] || data.principalSubdivision
            });
            if (result.kabupaten || result.provinsi || result.desa) return result;
        } catch (e) { /* alamat tidak tersedia */ }
        return normalizeAddress({});
    }

    /* --- peta mini bergambar pin (tile OpenStreetMap) ---------------------------- */
    const TILE_ZOOM = 17;
    const loadTile = (x, y) => new Promise(resolve => {
        const tile = new Image();
        tile.crossOrigin = 'anonymous';
        const timer = setTimeout(() => resolve(null), 7000);
        tile.onload = () => { clearTimeout(timer); resolve(tile); };
        tile.onerror = () => { clearTimeout(timer); resolve(null); };
        tile.src = `https://tile.openstreetmap.org/${TILE_ZOOM}/${x}/${y}.png`;
    });
    async function buildMapCanvas(lat, lng) {
        const size = 512; // tampilan peta ±2 tile, titik tepat di tengah
        const n = 2 ** TILE_ZOOM;
        const latRad = lat * Math.PI / 180;
        const worldX = (lng + 180) / 360 * n;
        const worldY = (1 - Math.log(Math.tan(latRad) + 1 / Math.cos(latRad)) / Math.PI) / 2 * n;
        const originX = worldX * 256 - size / 2;
        const originY = worldY * 256 - size / 2;
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = size;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#e9e5dc';
        ctx.fillRect(0, 0, size, size);
        const jobs = [];
        for (let tx = Math.floor(originX / 256); tx <= Math.floor((originX + size) / 256); tx++) {
            for (let ty = Math.floor(originY / 256); ty <= Math.floor((originY + size) / 256); ty++) {
                if (ty < 0 || ty >= n) continue;
                const wrappedX = ((tx % n) + n) % n;
                jobs.push(loadTile(wrappedX, ty).then(tile => ({ tile, dx: tx * 256 - originX, dy: ty * 256 - originY })));
            }
        }
        const tiles = await Promise.all(jobs);
        let loaded = 0;
        tiles.forEach(({ tile, dx, dy }) => { if (tile) { ctx.drawImage(tile, dx, dy, 256, 256); loaded++; } });
        if (!loaded) { // offline: kotak abu dengan garis bantu agar pin tetap terbaca
            ctx.strokeStyle = 'rgba(0,0,0,.08)';
            ctx.lineWidth = 2;
            for (let i = 0; i <= size; i += 64) {
                ctx.beginPath(); ctx.moveTo(i, 0); ctx.lineTo(i, size); ctx.stroke();
                ctx.beginPath(); ctx.moveTo(0, i); ctx.lineTo(size, i); ctx.stroke();
            }
        }
        return { canvas, hasTiles: loaded > 0 };
    }
    function drawPin(ctx, x, y, h) {
        const r = h * 0.3;
        const cy = y - h + r;
        ctx.save();
        ctx.shadowColor = 'rgba(0,0,0,.45)'; ctx.shadowBlur = h * 0.16; ctx.shadowOffsetY = h * 0.05;
        ctx.beginPath();
        ctx.moveTo(x, y);
        ctx.bezierCurveTo(x - r * 1.5, cy + r * 0.9, x - r, cy - r * 0.2, x - r, cy);
        ctx.arc(x, cy, r, Math.PI, 0);
        ctx.bezierCurveTo(x + r, cy - r * 0.2, x + r * 1.5, cy + r * 0.9, x, y);
        ctx.closePath();
        ctx.fillStyle = '#e53935'; ctx.fill();
        ctx.shadowColor = 'transparent';
        ctx.lineWidth = Math.max(1, h * 0.05); ctx.strokeStyle = '#a82320'; ctx.stroke();
        ctx.beginPath(); ctx.arc(x, cy, r * 0.42, 0, Math.PI * 2);
        ctx.fillStyle = '#7f1513'; ctx.fill();
        ctx.restore();
    }

    /* --- gambar watermark ke foto -------------------------------------------- */
    function paintWatermark(img, maxSide, meta) {
        const scale = Math.min(1, maxSide / Math.max(img.naturalWidth, img.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
        const ctx = canvas.getContext('2d', { alpha: false });
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

        const shortSide = Math.min(canvas.width, canvas.height);
        const fontSize = Math.max(12, Math.round(shortSide * 0.027));
        const lineHeight = Math.round(fontSize * 1.25);
        const pad = Math.max(10, Math.round(fontSize * 0.75));
        const mapSize = Math.round(Math.min(canvas.width * 0.3, shortSide * 0.3));
        const textMaxWidth = canvas.width - mapSize - pad * 3;

        const address = meta.address;
        const rows = [
            { text: meta.stamp, bold: true },
            { text: `${meta.dms_lat} ${meta.dms_lng}  ±${meta.accuracy_label}m` },
            { text: `Lat ${meta.latitude}  Long ${meta.longitude}` }
        ];
        if (meta.heading_label) rows.push({ text: meta.heading_label });
        if (address.desa) rows.push({ text: address.desa, bold: true });
        if (address.kecamatan) rows.push({ text: `Kecamatan ${address.kecamatan}` });
        if (address.kabupaten) rows.push({ text: /^kota\s/i.test(address.kabupaten) ? address.kabupaten : `Kabupaten ${address.kabupaten}` });
        if (address.provinsi) rows.push({ text: address.provinsi });
        if (!address.desa && !address.kecamatan && !address.kabupaten && !address.provinsi) rows.push({ text: 'Alamat tidak tersedia (tanpa sinyal)' });
        rows.push({ text: `Altitude:${meta.altitude_label}msnm` });
        rows.push({ text: `Speed:${meta.speed_label}km/h` });
        rows.push({ text: ACTIVITY_NAME });
        rows.push({ text: `#${OFFICER_NAME}`, bold: true });

        const lines = [];
        rows.forEach(row => {
            ctx.font = `${row.bold ? 700 : 500} ${fontSize}px Arial, sans-serif`;
            wrapText(ctx, row.text, textMaxWidth).forEach(part => lines.push({ text: part, bold: row.bold }));
        });
        const blockHeight = lines.length * lineHeight;
        const scrimHeight = Math.min(canvas.height, Math.max(blockHeight, mapSize) + pad * 3);

        const scrim = ctx.createLinearGradient(0, canvas.height - scrimHeight, 0, canvas.height);
        scrim.addColorStop(0, 'rgba(0,0,0,0)');
        scrim.addColorStop(0.45, 'rgba(0,0,0,.42)');
        scrim.addColorStop(1, 'rgba(0,0,0,.72)');
        ctx.fillStyle = scrim;
        ctx.fillRect(0, canvas.height - scrimHeight, canvas.width, scrimHeight);

        // teks rata kanan, bawah
        ctx.textAlign = 'right';
        ctx.textBaseline = 'alphabetic';
        ctx.shadowColor = 'rgba(0,0,0,.9)'; ctx.shadowBlur = Math.max(2, fontSize * 0.18); ctx.shadowOffsetY = 1;
        let y = canvas.height - pad - blockHeight + fontSize;
        lines.forEach(line => {
            ctx.font = `${line.bold ? 700 : 500} ${fontSize}px Arial, sans-serif`;
            ctx.fillStyle = '#FFEB3B';
            ctx.lineWidth = Math.max(1.5, fontSize * 0.10);
            ctx.strokeStyle = 'rgba(0,0,0,.92)';
            ctx.strokeText(line.text, canvas.width - pad, y);
            ctx.fillText(line.text, canvas.width - pad, y);
            y += lineHeight;
        });
        ctx.shadowColor = 'transparent'; ctx.textAlign = 'left';

        // peta mini kiri bawah + pin
        const mapX = pad;
        const mapY = canvas.height - pad - mapSize;
        ctx.save();
        ctx.beginPath();
        if (ctx.roundRect) ctx.roundRect(mapX, mapY, mapSize, mapSize, Math.round(mapSize * 0.06));
        else ctx.rect(mapX, mapY, mapSize, mapSize);
        ctx.clip();
        ctx.drawImage(meta.map.canvas, 0, 0, meta.map.canvas.width, meta.map.canvas.height, mapX, mapY, mapSize, mapSize);
        drawPin(ctx, mapX + mapSize / 2, mapY + mapSize / 2 + mapSize * 0.02, mapSize * 0.3);
        const credit = `© OpenStreetMap`;
        const creditSize = Math.max(8, Math.round(mapSize * 0.065));
        ctx.font = `500 ${creditSize}px Arial, sans-serif`;
        const creditWidth = ctx.measureText(credit).width + creditSize;
        ctx.fillStyle = 'rgba(255,255,255,.82)';
        ctx.fillRect(mapX + mapSize - creditWidth, mapY + mapSize - creditSize * 1.5, creditWidth, creditSize * 1.5);
        ctx.fillStyle = '#333';
        ctx.fillText(credit, mapX + mapSize - creditWidth + creditSize / 2, mapY + mapSize - creditSize * 0.45);
        ctx.restore();
        ctx.lineWidth = Math.max(2, mapSize * 0.018);
        ctx.strokeStyle = '#ffffff';
        ctx.beginPath();
        if (ctx.roundRect) ctx.roundRect(mapX, mapY, mapSize, mapSize, Math.round(mapSize * 0.06));
        else ctx.rect(mapX, mapY, mapSize, mapSize);
        ctx.stroke();
        return canvas;
    }
    async function makeWatermarkedImage(file, meta) {
        const imageUrl = URL.createObjectURL(file);
        try {
            const img = new Image();
            img.src = imageUrl;
            await new Promise((resolve, reject) => { img.onload = resolve; img.onerror = reject; });
            // Coba resolusi turun bertahap sampai ukuran file <= batas.
            for (const maxSide of [1920, 1600, 1280, 1024, 800]) {
                const canvas = paintWatermark(img, maxSide, meta);
                for (const quality of [0.86, 0.78, 0.70, 0.62, 0.54, 0.46]) {
                    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', quality));
                    if (!blob) throw new Error('canvas');
                    if (blob.size <= MAX_BYTES) {
                        return new File([blob], `sipacak-${Date.now()}.jpg`, { type: 'image/jpeg', lastModified: Date.now() });
                    }
                }
            }
            throw new Error('size');
        } finally {
            URL.revokeObjectURL(imageUrl);
        }
    }

    function addDocumentationRow(category) {
        const targetList = docLists.find(list => list.dataset.newDocumentationList === category);
        if (!targetList) return;
        const current = form.querySelectorAll('.new-documentation-row').length + form.querySelectorAll('.documentation-existing:not(.is-removed)').length;
        if (current >= MAX_PHOTOS) { showPhotoMessage(`Maksimal ${MAX_PHOTOS} foto dokumentasi.`); return; }
        const index = documentationIndex++;
        const row = document.createElement('div');
        row.className = 'documentation-row new-documentation-row';
        row.innerHTML = `
            <div class="documentation-file-area doc-photo-controls">
                <div class="doc-photo-actions">
                    <label class="doc-file-label doc-gallery-btn" for="doc-file-${index}">Upload Galeri</label>
                    <input type="file" id="doc-file-${index}" class="documentation-file doc-visible-file" name="foto[${index}]" accept="image/*" aria-label="Pilih Foto dari Galeri" tabindex="-1">
                    <button type="button" class="btn btn-small doc-camera-btn">Ambil Foto dari Kamera</button>
                </div>
                <span class="documentation-file-name doc-selected-name"></span>
                <div class="doc-photo-status" aria-live="polite">Pilih foto dari galeri atau gunakan kamera.</div>
                <div class="doc-photo-info" hidden></div>
                <a class="doc-map-link" target="_blank" rel="noopener noreferrer" hidden>Lihat Lokasi</a>
                <input type="hidden" name="dokumentasi_metadata[${index}]" value=""><input type="hidden" name="kategori_foto[${index}]" value="${category}">
            </div>
            <div class="documentation-preview doc-photo-preview"><span>Preview foto</span></div>
            <button type="button" class="btn btn-small documentation-remove">Hapus</button>`;
        const input = row.querySelector('.documentation-file');
        const preview = row.querySelector('.doc-photo-preview');
        const metadataInput = row.querySelector('input[type=hidden]');
        const status = row.querySelector('.doc-photo-status');
        const info = row.querySelector('.doc-photo-info');
        const mapLink = row.querySelector('.doc-map-link');
        const name = row.querySelector('.doc-selected-name');
        let sourceMode = 'gallery';
        let cameraLaunch = false;
        let processing = false;

        const clearPreview = () => {
            preview.innerHTML = '<span>Preview foto</span>';
            info.hidden = true; info.innerHTML = '';
            mapLink.hidden = true; mapLink.removeAttribute('href');
        };
        const choose = mode => {
            sourceMode = mode;
            input.value = '';
            metadataInput.value = '';
            clearPreview();
            name.textContent = '';
            status.textContent = mode === 'camera' ? 'Menunggu foto dari kamera...' : 'Menunggu pilihan foto galeri...';
            input.removeAttribute('capture');
            if (mode === 'camera') { input.setAttribute('capture', 'environment'); cameraLaunch = true; }
            input.click();
        };
        input.addEventListener('click', () => {
            if (!cameraLaunch) { sourceMode = 'gallery'; input.removeAttribute('capture'); }
            cameraLaunch = false;
        });
        row.querySelector('.doc-camera-btn').addEventListener('click', () => choose('camera'));
        input.addEventListener('change', async () => {
            const selectedFile = input.files?.[0];
            if (!selectedFile) return;
            if (!['image/jpeg', 'image/png'].includes(selectedFile.type)) {
                showPhotoMessage('Format foto harus JPG/JPEG atau PNG.');
                input.value = ''; return;
            }
            processing = true;
            row.classList.add('is-processing');
            metadataInput.value = '';
            clearPreview();
            name.textContent = selectedFile.name;
            status.textContent = sourceMode === 'camera' ? 'Mengambil lokasi GPS...' : 'Memproses foto galeri...';
            try {
                let finalFile = selectedFile;
                let metadata = { capture_source: 'gallery' };
                if (sourceMode === 'camera') {
                    const capturedDate = new Date();
                    if (Number.isNaN(capturedDate.getTime())) throw new Error('time-invalid');
                    const position = await getPosition();
                    const accuracy = Number(position.coords.accuracy);
                    if (!Number.isFinite(accuracy) || accuracy <= 0) throw new Error('accuracy-invalid');
                    if (accuracy > MAX_GPS_ACCURACY) {
                        status.textContent = `Akurasi GPS ${Math.round(accuracy * 10) / 10} meter, melebihi batas ${MAX_GPS_ACCURACY} meter.`;
                        showPhotoMessage(`Akurasi GPS masih ${Math.round(accuracy * 10) / 10} meter. Ambil lokasi kembali atau pindah ke area terbuka.`, 'warning');
                        input.value = ''; name.textContent = ''; processing = false; row.classList.remove('is-processing'); return;
                    }
                    const lat = Number(position.coords.latitude).toFixed(7);
                    const lng = Number(position.coords.longitude).toFixed(7);
                    const accuracyRounded = Math.round(accuracy * 100) / 100;
                    const altitude = Number.isFinite(position.coords.altitude) ? Math.round(position.coords.altitude * 10) / 10 : null;
                    const speedKmh = Number.isFinite(position.coords.speed) ? Math.round(position.coords.speed * 3.6 * 10) / 10 : null;
                    const heading = Number.isFinite(position.coords.heading) ? position.coords.heading : null;
                    status.textContent = 'Mengambil alamat & peta lokasi...';
                    const [address, map] = await Promise.all([
                        reverseGeocode(lat, lng),
                        buildMapCanvas(Number(lat), Number(lng))
                    ]);
                    metadata = {
                        capture_source: 'camera',
                        latitude: Number(lat), longitude: Number(lng),
                        gps_accuracy: accuracy,
                        captured_at: capturedDate.toISOString(),
                        captured_timezone: 'Asia/Jakarta',
                        desa: address.desa, kecamatan: address.kecamatan,
                        kabupaten: address.kabupaten, provinsi: address.provinsi,
                        altitude, speed_kmh: speedKmh
                    };
                    const stamp = formatStamp(capturedDate);
                    const num = (value, digits = 1) => value === null ? '-' : value.toFixed(digits).replace('.', ',');
                    finalFile = await makeWatermarkedImage(selectedFile, {
                        ...metadata, address, map, stamp,
                        dms_lat: toDms(Number(lat), 'N', 'S'),
                        dms_lng: toDms(Number(lng), 'E', 'W'),
                        accuracy_label: accuracyRounded.toFixed(2).replace('.', ','),
                        heading_label: compass(heading),
                        altitude_label: num(altitude), speed_label: num(speedKmh)
                    });
                    const addressLines = [address.desa, address.kecamatan && `Kec. ${address.kecamatan}`, address.kabupaten && `Kab. ${address.kabupaten}`, address.provinsi].filter(Boolean);
                    status.textContent = addressLines.length
                        ? 'Foto kamera berhasil diberi watermark peta & alamat.'
                        : 'Foto diberi watermark koordinat. Alamat belum bisa diambil (cek sinyal), foto tetap bisa disimpan.';
                    if (!addressLines.length) showPhotoMessage('Alamat (Desa/Kecamatan/Kabupaten) belum terbaca karena sinyal. Koordinat tetap tersimpan; ulangi foto bila ingin alamat lengkap.', 'warning');
                    const esc = text => String(text).replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
                    info.innerHTML = `<strong>${esc(OFFICER_NAME)}</strong><br>${esc(ACTIVITY_NAME)}<br>${esc(addressLines.join(', ') || 'Alamat tidak tersedia')}<br>${lat}, ${lng}<br>${esc(stamp)}<br>Akurasi GPS: ${accuracyRounded} meter`;
                    info.hidden = false;
                    mapLink.href = `https://www.google.com/maps?q=${encodeURIComponent(lat)},${encodeURIComponent(lng)}`;
                    mapLink.hidden = false;
                } else {
                    status.textContent = 'Foto galeri dipilih. Tidak ada metadata GPS yang ditambahkan.';
                }
                const transfer = new DataTransfer();
                transfer.items.add(finalFile);
                input.files = transfer.files;
                metadataInput.value = JSON.stringify(metadata);
                const img = document.createElement('img');
                img.alt = 'Preview dokumentasi foto';
                img.src = URL.createObjectURL(finalFile);
                preview.innerHTML = ''; preview.appendChild(img);
                name.textContent = finalFile.name;
                showPhotoMessage('');
            } catch (error) {
                input.value = '';
                metadataInput.value = '';
                name.textContent = '';
                clearPreview();
                if (error?.message === 'size') showPhotoMessage('Ukuran foto hasil watermark masih melebihi 250 KB. Silakan ambil foto dengan objek lebih sederhana atau resolusi lebih rendah.');
                else if (error?.message === 'accuracy-invalid') showPhotoMessage('Nilai akurasi GPS tidak valid. Silakan ambil lokasi kembali.');
                else if (error?.message === 'time-invalid') showPhotoMessage('Waktu perangkat tidak valid. Periksa tanggal dan jam HP.');
                else if (error?.message === 'canvas') showPhotoMessage('Foto tidak dapat diproses untuk watermark. Silakan coba foto lain.');
                else if (sourceMode === 'camera') showPhotoMessage(gpsErrorMessage(error));
                else showPhotoMessage('Foto tidak dapat diproses. Silakan pilih foto lain.');
                status.textContent = 'Foto belum siap disimpan.';
            } finally {
                processing = false;
                row.classList.remove('is-processing');
            }
        });
        row.querySelector('.documentation-remove').addEventListener('click', () => { row.remove(); showPhotoMessage(''); });
        targetList.appendChild(row);
    }

    docAddButtons.forEach(button => button.addEventListener('click', () => addDocumentationRow(button.dataset.addDocumentation)));

    form.querySelectorAll('.documentation-existing input[type=checkbox]').forEach(box => {
        const row = box.closest('.documentation-existing');
        const button = row.querySelector('[data-remove-existing]');
        row.classList.toggle('is-removed', box.checked);
        row.querySelectorAll('select[name^="kategori_dokumentasi"], input[name^="kategori_dokumentasi"]').forEach(field => field.disabled = box.checked);
        button.textContent = box.checked ? 'Batal hapus' : 'Hapus';
        button.addEventListener('click', () => {
            box.checked = !box.checked;
            row.classList.toggle('is-removed', box.checked);
            row.querySelectorAll('select[name^="kategori_dokumentasi"], input[name^="kategori_dokumentasi"]').forEach(field => field.disabled = box.checked);
            button.textContent = box.checked ? 'Batal hapus' : 'Hapus';
        });
    });
    const photoCount = () => form.querySelectorAll('.documentation-existing:not(.is-removed)').length
        + [...form.querySelectorAll('.new-documentation-row input[type=file]')].filter(input => input.files?.length).length;
    form.addEventListener('submit', event => {
        if (form.querySelector('.new-documentation-row.is-processing')) {
            event.preventDefault();
            showPhotoMessage('Tunggu sampai proses foto selesai sebelum menyimpan laporan.');
            return;
        }
    });


    form.addEventListener('submit', event => {
        if (event.defaultPrevented) return;
        if (!form.checkValidity()) { event.preventDefault(); form.reportValidity(); return; }
        const total = photoCount();
        if (total < 1 || total > MAX_PHOTOS) {
            event.preventDefault();
            form.querySelector('[data-photo-msg]').textContent = total < 1 ? 'Tambahkan minimal satu foto dokumentasi.' : `Maksimal ${MAX_PHOTOS} foto dokumentasi.`;
            form.querySelector('.documentation-section')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
})();
</script>
@endpush