@extends('layouts.app')
@section('title', 'Assign Petugas')
@section('page_title', 'Kegiatan')

@section('content')
@php
    $showVolume = !isset($subKegiatan) || in_array(
        $subKegiatan->jenis_pengaturan,
        ['honor', 'honor-translok'],
        true
    );
@endphp
<div class="mb-3">
    <a class="back-link" href="{{ isset($subKegiatan) ? route('admin.kegiatan.sub-kegiatan.show', [$kegiatan, $subKegiatan]) : route('admin.kegiatan.show', $kegiatan) }}">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</div>

<div class="page-heading">
    <div>
        <div class="page-eyebrow">Pengaturan wilayah dan personel</div>
        <h2>Assign Petugas</h2>
        <p class="mb-0">
            {{ $kegiatan->nama_kegiatan }}
            @if(isset($subKegiatan))
                · {{ $subKegiatan->nama_sub_kegiatan }}
            @endif
        </p>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger">
        <strong>Penugasan belum dapat disimpan.</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card assignment-card p-3 p-lg-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h5 class="mb-1">Penugasan per petugas</h5>
            <p class="text-secondary mb-0">
                Atur lokasi dan role masing-masing petugas dalam satu tabel.
                @if($showVolume)
                    Volume wajib diisi untuk pengaturan Honor.
                @endif
                Jenis wilayah mengikuti pengaturan awal kegiatan:
                {{ $mode === 'blok_sensus' ? 'Blok Sensus' : 'SLS/Sub-SLS' }}.
                Setiap petugas dapat memiliki beberapa wilayah.
            </p>
        </div>

        <div class="assignment-counter">
            <strong id="selected-total">0</strong>
            <span> dari {{ $petugas->count() }} dipilih</span>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.penugasan.store', $kegiatan) }}" id="assignment-form">
        @csrf

        @if(request('sub_kegiatan_id'))
            <input type="hidden" name="sub_kegiatan_id" value="{{ request('sub_kegiatan_id') }}">
        @endif

        <div class="staff-toolbar">
            <div class="staff-search-wrap">
                <i class="bi bi-search"></i>
                <input type="search" id="staff-filter" placeholder="Cari nama atau email petugas..." autocomplete="off">
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="select-visible">
                    Pilih semua hasil
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="clear-selection">
                    Hapus pilihan
                </button>
            </div>
        </div>

        <div class="table-responsive assignment-table-wrap">
            <table class="table align-middle assignment-table">
                <thead>
                    <tr>
                        <th style="width:52px">Pilih</th>
                        <th>Petugas</th>
                        <th style="min-width:145px">Role</th>
                        <th style="min-width:170px">Kecamatan</th>
                        <th style="min-width:190px">Desa/Kelurahan</th>
                        @if($showVolume)
                            <th class="volume-cell">
                                Volume
                            </th>
                        @endif
                        <th style="min-width:230px">
                            {{ $mode === 'blok_sensus' ? 'Blok Sensus' : 'SLS / Sub-SLS' }}
                        </th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($petugas as $p)
                        <tr class="staff-row" data-search="{{ strtolower($p->nama_lengkap.' '.$p->user->email) }}">

                            <td class="staff-select-cell">
                                <input type="checkbox" class="form-check-input staff-enable" aria-label="Pilih {{ $p->nama_lengkap }}">
                            </td>

                            <td class="staff-person-cell">
                                <div class="staff-name">{{ $p->nama_lengkap }}</div>
                                <div class="staff-email">{{ $p->user->email }}</div>
                            </td>

                            <td data-label="Role">
                                <select class="form-select form-select-sm staff-field role-field" disabled>
                                    <option value="">Pilih role</option>
                                    @foreach($kegiatan->roles as $role)
                                        <option value="{{ $role->role }}">{{ $role->role }}</option>
                                    @endforeach
                                </select>
                            </td>

                            <td data-label="Kecamatan">
                                <select class="form-select form-select-sm staff-field district-field" disabled>
                                    <option value="">Pilih kecamatan</option>
                                    @foreach($kecamatan as $k)
                                        <option value="{{ $k->id }}">{{ $k->nama_kecamatan }}</option>
                                    @endforeach
                                </select>
                            </td>

                            <td data-label="Desa/Kelurahan">
                                <select class="form-select form-select-sm staff-field village-field" disabled>
                                    <option value="">Pilih desa</option>
                                </select>
                            </td>

                            @if($showVolume)
                                <td data-label="Volume" class="volume-cell">
                                    <input
                                        type="number"
                                        class="form-control form-control-sm staff-field volume-field"
                                        placeholder="Isi volume"
                                        min="1"
                                        step="1"
                                        inputmode="numeric"
                                        disabled
                                    >
                                </td>
                            @endif

                            <td data-label="{{ $mode === 'blok_sensus' ? 'Blok Sensus' : 'SLS / Sub-SLS' }}">
                                <details class="area-dropdown staff-field" aria-label="Pilih wilayah">
                                    <summary class="area-dropdown-summary">
                                        Pilih {{ $mode === 'blok_sensus' ? 'Blok Sensus' : 'SLS / Sub-SLS' }}
                                    </summary>
                                    <div class="sls-options">
                                        <div class="sls-options-empty">Pilih desa terlebih dahulu</div>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $showVolume ? 7 : 6 }}" class="text-center text-secondary py-4">
                                Belum ada akun petugas yang tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="staff-pager" id="staff-pager">
            <div class="small text-secondary" id="pager-info"></div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <select id="per-page" class="form-select form-select-sm w-auto" aria-label="Petugas per halaman">
                    <option value="25" selected>25 / halaman</option>
                    <option value="50">50 / halaman</option>
                    <option value="100">100 / halaman</option>
                </select>
                <ul class="pagination pagination-sm mb-0" id="pager-pages"></ul>
            </div>
        </div>

        <div class="assignment-footer">
            <div class="small text-secondary">
                <i class="bi bi-info-circle me-1"></i>
                Centang petugas, lalu isi role, kecamatan, desa,
                @if($showVolume)
                    volume, dan
                @endif
                pilih
                {{ $mode === 'blok_sensus' ? 'Blok Sensus' : 'SLS/Sub-SLS' }}
                sesuai jenis wilayah kegiatan.
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-secondary" href="{{ isset($subKegiatan) ? route('admin.kegiatan.sub-kegiatan.show', [$kegiatan, $subKegiatan]) : route('admin.kegiatan.show', $kegiatan) }}">
                    Batal
                </a>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check2-circle me-1"></i>
                    Simpan penugasan
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('styles')
<style>
.assignment-card{border:1px solid #eee2d6;border-radius:18px;box-shadow:0 8px 28px rgba(80,52,25,.045)}
.assignment-counter{background:#fff2e5;border:1px solid #f3d8bd;border-radius:12px;padding:9px 14px;color:#8d4b18}
.assignment-counter strong{font-size:1.1rem;margin-right:4px}
.staff-toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:18px 0 12px;flex-wrap:wrap}
.staff-search-wrap{position:relative;flex:1;min-width:220px;max-width:440px}
.staff-search-wrap i{position:absolute;left:13px;top:11px;color:#93877b}
.staff-search-wrap input{width:100%;height:40px;border:1px solid #e6ddd3;border-radius:10px;padding:8px 12px 8px 38px}
.staff-pager{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-top:12px}
@media(max-width:767.98px){.staff-pager{flex-direction:column;align-items:flex-start}}
.assignment-table-wrap{border:1px solid #eee7df;border-radius:12px}
.assignment-table{margin:0;min-width:1000px}
.assignment-table thead th{background:#fff8f1;color:#66513e;font-size:.76rem;text-transform:uppercase;letter-spacing:.035em;white-space:nowrap;padding:13px 11px}
.assignment-table tbody td{padding:11px;vertical-align:middle;border-color:#f1ece6}
.assignment-table tbody tr.is-enabled{background:#fffdf9}
.staff-name{font-weight:700;color:#342d26;font-size:.88rem}
.staff-email{font-size:.75rem;color:#8a7e73;margin-top:2px}
.assignment-table .form-select{border-color:#e5ddd4;border-radius:8px;min-height:36px;font-size:.8rem}
.assignment-table .form-select:disabled{background:#f5f3f0;color:#aaa}
.assignment-table .form-check-input{width:18px;height:18px;cursor:pointer}
.assignment-table .form-check-input:checked{background-color:#df791f;border-color:#df791f}
.assignment-table .form-control{border-color:#e5ddd4;border-radius:8px;min-height:36px;font-size:.8rem}
.assignment-table .form-control:disabled{background:#f5f3f0;color:#aaa}
.area-dropdown{position:relative;min-width:230px}
.area-dropdown-summary{list-style:none;cursor:pointer;border:1px solid #e5ddd4;border-radius:8px;background:#fff;padding:9px 10px;font-size:.8rem;color:#514438}
.area-dropdown-summary::-webkit-details-marker{display:none}
.area-dropdown-summary:after{content:"▾";float:right;color:#98704d}
.area-dropdown[open] .area-dropdown-summary{border-color:#df791f;border-radius:8px 8px 0 0}
.sls-options{max-height:190px;overflow:auto;border:1px solid #e5ddd4;border-top:0;border-radius:0 0 8px 8px;background:#fff;padding:7px}
.sls-options:empty{background:#f5f3f0}
.sls-options-empty{font-size:.76rem;color:#93877b;padding:5px}
.sls-option{display:flex;align-items:flex-start;gap:7px;padding:5px 4px;border-radius:6px;font-size:.78rem;line-height:1.35}
.sls-option:hover{background:#fff7ef}
.sls-option input{margin-top:2px;accent-color:#df791f}
.sls-option.sub-option{padding-left:20px;color:#65584c}
.sls-selected-count{font-size:.7rem;color:#8a7e73;padding:4px 3px 0}
.field-hint{display:block;color:#93877b;font-size:.68rem;margin-top:4px}
.assignment-footer{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-top:18px;padding-top:16px;border-top:1px solid #eee7df}
.staff-row[hidden]{display:none!important}

@media(max-width:767px){
    .assignment-card{padding:14px!important}
    .staff-toolbar>div:last-child{width:100%}
    .staff-toolbar .btn{flex:1}
    .assignment-footer>div:first-child{width:100%}
}

@media (max-width:767.98px){
    .assignment-card{padding:14px!important;border-radius:14px}
    .assignment-card>.d-flex:first-child{align-items:flex-start!important}
    .assignment-counter{white-space:nowrap}
    .staff-toolbar{display:grid;grid-template-columns:1fr;gap:10px;margin:14px 0}
    .staff-search-wrap{width:100%;max-width:none;min-width:0}
    .staff-toolbar>div:last-child{display:grid!important;grid-template-columns:1fr 1fr;width:100%;gap:8px!important}
    .staff-toolbar .btn{min-height:40px;white-space:normal}
    .assignment-table-wrap{overflow:visible;border:0;border-radius:0}
    .assignment-table{display:block;width:100%;min-width:0!important}
    .assignment-table thead{display:none}
    .assignment-table tbody{display:grid;gap:12px}
    .assignment-table tbody tr.staff-row{position:relative;display:grid;grid-template-columns:minmax(0,1fr);gap:10px;padding:14px;border:1px solid #eee2d6;border-radius:12px;background:#fff}
    .assignment-table tbody tr.staff-row td{display:grid;grid-template-columns:112px minmax(0,1fr);align-items:center;gap:8px;width:100%;padding:0;border:0;min-width:0}
    .assignment-table tbody tr.staff-row td::before{content:attr(data-label);color:#786b5e;font-size:.72rem;font-weight:700;line-height:1.3}
    .assignment-table tbody tr.staff-row td.staff-select-cell{position:absolute;top:14px;right:14px;display:block;width:auto;padding:0}
    .assignment-table tbody tr.staff-row td.staff-select-cell::before{content:none}
    .assignment-table tbody tr.staff-row td.staff-person-cell{display:block;padding-right:36px;min-height:38px}
    .assignment-table tbody tr.staff-row td.staff-person-cell::before{content:none}
    .staff-name{font-size:.95rem;line-height:1.35}
    .staff-email{overflow-wrap:anywhere;font-size:.74rem}
    .assignment-table .form-select,.assignment-table .form-control{min-width:0;width:100%;min-height:42px;font-size:.84rem}
    .area-dropdown{min-width:0;width:100%}
    .area-dropdown-summary{min-height:42px;display:flex;align-items:center;justify-content:space-between;gap:8px;overflow-wrap:anywhere}
    .area-dropdown-summary:after{flex:0 0 auto}
    .sls-options{max-height:220px}
    .sls-option{min-height:36px;align-items:center;font-size:.82rem}
    .assignment-footer{display:grid;grid-template-columns:1fr;gap:12px}
    .assignment-footer>div:last-child{display:grid!important;grid-template-columns:1fr 1.4fr;width:100%}
    .assignment-footer .btn{min-height:44px;white-space:normal}
}

@media(max-width:390px){
    .assignment-table tbody tr.staff-row td:not(.staff-select-cell){grid-template-columns:1fr;gap:5px}
    .assignment-footer>div:last-child{grid-template-columns:1fr}
    .staff-toolbar>div:last-child{grid-template-columns:1fr}
}


/* Kolom input volume */
.assignment-table th.volume-cell {
    min-width: 150px;
    width: 150px;
    text-align: center;
}

.assignment-table td.volume-cell {
    min-width: 150px;
    width: 150px;
}

.assignment-table .volume-field {
    display: block;
    width: 100%;
    min-width: 100px;
    height: 38px;
    text-align: center;
    font-weight: 600;
    border: 1px solid #e5ddd4;
    border-radius: 8px;
    background: #fff;
}

.assignment-table .volume-field:disabled {
    background: #f5f3f0;
}

/* Tampilan HP */
@media (max-width: 767.98px) {
    .assignment-table tbody tr.staff-row td.volume-cell {
        display: grid;
        grid-template-columns: 112px minmax(0, 1fr);
        min-width: 0;
        width: 100%;
    }

    .assignment-table tbody tr.staff-row td.volume-cell::before {
        content: "Volume";
    }

    .assignment-table .volume-field {
        width: 100%;
        min-width: 0;
        height: 42px;
    }
}
</style>
@endpush

@push('scripts')
<script>
@php
    $isHonor = !isset($subKegiatan) || in_array(
        $subKegiatan->jenis_pengaturan,
        ['honor', 'honor-translok'],
        true
    );
@endphp
(() => {
    const rows = [...document.querySelectorAll('.staff-row')];
    const villages = @json($wilayahJson);
    const areaLabel = @json($mode === 'blok_sensus' ? 'Blok Sensus' : 'SLS / Sub-SLS');
    const petugasIds = @json($petugas->pluck('id')->values());
    const savedAssignments = @json($existingAssignments);
    const isHonor = @json($isHonor);
    const total = document.getElementById('selected-total');
    const form = document.getElementById('assignment-form');
    let perPage = 25;
    let page = 1;
    const pagerPages = document.getElementById('pager-pages');
    const pagerInfo = document.getElementById('pager-info');
    const perPageSel = document.getElementById('per-page');

    const matching = () => rows.filter(r => r.dataset.match !== '0');

    const renderPage = () => {
        const list = matching();
        const pages = Math.max(1, Math.ceil(list.length / perPage));
        page = Math.min(Math.max(page, 1), pages);
        const start = (page - 1) * perPage;

        rows.forEach(r => { r.hidden = true; });
        list.slice(start, start + perPage).forEach(r => { r.hidden = false; });

        pagerInfo.textContent = list.length
            ? `Menampilkan ${start + 1}–${Math.min(start + perPage, list.length)} dari ${list.length} petugas`
            : 'Tidak ada petugas yang cocok';

        pagerPages.innerHTML = '';
        const addBtn = (label, target, disabled = false, active = false) => {
            const li = document.createElement('li');
            li.className = 'page-item' + (disabled ? ' disabled' : '') + (active ? ' active' : '');
            const a = document.createElement('a');
            a.className = 'page-link';
            a.href = '#';
            a.textContent = label;
            a.addEventListener('click', e => {
                e.preventDefault();
                if (disabled || target === null) return;
                page = target;
                renderPage();
            });
            li.append(a);
            pagerPages.append(li);
        };

        if (pages > 1) {
            addBtn('‹', page - 1, page === 1);
            const nums = [...new Set([1, pages, page - 1, page, page + 1])]
                .filter(n => n >= 1 && n <= pages)
                .sort((a, b) => a - b);
            nums.forEach((n, i) => {
                if (i > 0 && n - nums[i - 1] > 1) addBtn('…', null, true);
                addBtn(String(n), n, false, n === page);
            });
            addBtn('›', page + 1, page === pages);
        }
    };

    perPageSel.addEventListener('change', () => {
        perPage = Number(perPageSel.value);
        page = 1;
        renderPage();
    });
    const updateTotal = () => {
        total.textContent = rows.filter(row =>
            row.querySelector('.staff-enable').checked
        ).length;
    };

    rows.forEach((row, index) => {
        const enable = row.querySelector('.staff-enable');
        const role = row.querySelector('.role-field');
        const volume = row.querySelector('.volume-field'); // null jika bukan honor
        const district = row.querySelector('.district-field');
        const village = row.querySelector('.village-field');
        const dropdown = row.querySelector('.area-dropdown');
        const summary = row.querySelector('.area-dropdown-summary');
        const options = row.querySelector('.sls-options');

        const id = document.createElement('input');
        id.type = 'hidden';
        id.className = 'petugas-id';
        id.name = `staff_assignments[${index}][petugas_id]`;
        id.value = petugasIds[index];
        id.disabled = true;
        row.appendChild(id);

        role.name = `staff_assignments[${index}][role]`;
        if (volume) {
            volume.name = `staff_assignments[${index}][volume]`;
        }
        district.name = `staff_assignments[${index}][kecamatan_id]`;
        village.name = `staff_assignments[${index}][desa_kelurahan_id]`;

        const fieldsToggle = () => {
            role.disabled = !enable.checked;
            if (volume) {
                volume.disabled = !enable.checked;
            }
            district.disabled = !enable.checked;
            village.disabled = !enable.checked || !district.value;
            id.disabled = !enable.checked;

            options.querySelectorAll('.sls-choice').forEach(input => {
                input.disabled = !enable.checked;
            });

            row.classList.toggle('is-enabled', enable.checked);
        };

        const renderOptions = () => {
            options.innerHTML = '';

            const item = villages.find(v =>
                String(v.id) === village.value
            );

            if (!item) {
                options.innerHTML = '<div class="sls-options-empty">Pilih desa terlebih dahulu</div>';
                summary.textContent = `Pilih ${areaLabel}`;
                return;
            }

            if (!item.items?.length) {
                options.innerHTML = '<div class="sls-options-empty">Tidak ada wilayah tersedia untuk desa ini</div>';
                return;
            }

            summary.textContent = `Pilih ${areaLabel}`;

            item.items.forEach(opt => {
                const label = document.createElement('label');
                label.className = 'sls-option' +
                    (opt.value.startsWith('sub-') ? ' sub-option' : '');

                const input = document.createElement('input');
                input.type = 'checkbox';
                input.value = opt.value;
                input.disabled = !enable.checked;
                input.className = 'sls-choice';
                input.name = `staff_assignments[${index}][wilayah_id][]`;

                const text = document.createElement('span');
                text.textContent = opt.label;

                label.append(input, text);
                options.append(label);
            });

            const count = document.createElement('div');
            count.className = 'sls-selected-count';
            count.textContent = 'Pilih satu atau lebih wilayah';
            options.append(count);

            const saved = savedAssignments[String(petugasIds[index])];
            const selectedValues = saved?.wilayah_id || [];

            options.querySelectorAll('.sls-choice').forEach(input => {
                input.checked = selectedValues.includes(input.value);
            });

            const updateAreaCount = () => {
                const selected = options.querySelectorAll('.sls-choice:checked').length;

                count.textContent = selected
                    ? `${selected} wilayah dipilih`
                    : 'Pilih satu atau lebih wilayah';

                summary.textContent = selected
                    ? `${selected} wilayah dipilih`
                    : `Pilih ${areaLabel}`;
            };

            updateAreaCount();
            options.onchange = updateAreaCount;
        };

        enable.addEventListener('change', () => {
            fieldsToggle();
            updateTotal();
        });

        district.addEventListener('change', () => {
            village.innerHTML = '<option value="">Pilih desa</option>';
            options.innerHTML = '<div class="sls-options-empty">Pilih desa terlebih dahulu</div>';
            summary.textContent = `Pilih ${areaLabel}`;
            dropdown.open = false;

            village.disabled = !enable.checked || !district.value;

            villages
                .filter(v => String(v.kecamatan_id) === district.value)
                .forEach(v => village.add(new Option(v.label, v.id)));
        });

        village.addEventListener('change', () => {
            renderOptions();
            dropdown.open = false;
        });

        // Pulihkan data penugasan yang sudah tersimpan.
        const saved = savedAssignments[String(petugasIds[index])];

        if (saved) {
            enable.checked = true;
            role.value = saved.role || '';
            if (volume) {
                volume.value = saved.volume ?? '';
            }
            district.value = String(saved.kecamatan_id || '');

            fieldsToggle();

            villages
                .filter(v => String(v.kecamatan_id) === district.value)
                .forEach(v => village.add(new Option(v.label, v.id)));

            village.value = String(saved.desa_kelurahan_id || '');
            village.disabled = false;

            renderOptions();
        }
    });

    // Pencarian petugas (hasilnya lalu dibagi per halaman).
    document.getElementById('staff-filter').addEventListener('input', e => {
        const q = e.target.value.trim().toLocaleLowerCase();
        rows.forEach(row => {
            row.dataset.match = row.dataset.search.includes(q) ? '1' : '0';
        });
        page = 1;
        renderPage();
    });

    // Pilih semua petugas yang cocok dengan pencarian (lintas halaman).
    document.getElementById('select-visible').addEventListener('click', () => {
        matching().forEach(row => {
            const enable = row.querySelector('.staff-enable');
            enable.checked = true;

            row.querySelector('.role-field').disabled = false;

            const volumeEl = row.querySelector('.volume-field');
            if (volumeEl) volumeEl.disabled = false;

            row.querySelector('.district-field').disabled = false;

            const village = row.querySelector('.village-field');
            village.disabled = !row.querySelector('.district-field').value;

            row.querySelector('.petugas-id').disabled = false;
            row.querySelectorAll('.sls-choice').forEach(input => { input.disabled = false; });

            row.classList.add('is-enabled');
        });

        updateTotal();
    });

    // Hapus seluruh pilihan dan kosongkan input.
    document.getElementById('clear-selection').addEventListener('click', () => {
        rows.forEach(row => {
            row.querySelector('.staff-enable').checked = false;
            row.querySelector('.petugas-id').disabled = true;

            row.querySelectorAll('.staff-field').forEach(field => {
                if (field instanceof HTMLSelectElement) {
                    field.disabled = true;
                    field.value = '';
                }

                if (field instanceof HTMLInputElement) {
                    field.disabled = true;
                    field.value = '';
                }
            });

            row.querySelector('.village-field').innerHTML =
                '<option value="">Pilih desa</option>';

            row.querySelector('.sls-options').innerHTML =
                '<div class="sls-options-empty">Pilih desa terlebih dahulu</div>';

            row.querySelector('.area-dropdown-summary').textContent =
                `Pilih ${areaLabel}`;

            row.querySelector('.area-dropdown').open = false;

            row.classList.remove('is-enabled');
        });

        updateTotal();
    });

    // Validasi sebelum data dikirim ke controller.
        form.addEventListener('submit', e => {
        const selected = rows.filter(row => row.querySelector('.staff-enable').checked);

        let invalid = false;
        let invalidVolume = false;
        let firstBad = null;

        selected.forEach(row => {
            const role = row.querySelector('.role-field');
            const district = row.querySelector('.district-field');
            const village = row.querySelector('.village-field');
            const volume = row.querySelector('.volume-field');
            const sls = row.querySelectorAll('.sls-choice:checked');
            let bad = false;

            if (isHonor) {
                const volumeValue = Number(volume?.value);
                if (!Number.isInteger(volumeValue) || volumeValue < 1) {
                    bad = true;
                    invalidVolume = true;
                }
            }

            if (!role.value || !district.value || !village.value || !sls.length) {
                bad = true;
            }

            if (bad) {
                invalid = true;
                if (!firstBad) firstBad = row;
            }
        });

        if (!selected.length || invalid) {
            e.preventDefault();

            if (firstBad) {
                // Pastikan baris bermasalah tampil: buka halaman tempat ia berada.
                if (firstBad.dataset.match === '0') {
                    document.getElementById('staff-filter').value = '';
                    rows.forEach(r => { r.dataset.match = '1'; });
                }
                page = Math.floor(matching().indexOf(firstBad) / perPage) + 1;
                renderPage();
                firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            if (!selected.length) {
                alert('Pilih minimal satu petugas terlebih dahulu.');
            } else if (invalidVolume) {
                alert('Isi volume untuk setiap petugas dengan angka bulat minimal 1.');
            } else {
                alert('Lengkapi role, kecamatan, desa, dan pilih minimal satu wilayah untuk setiap petugas.');
            }
        }
    });

    updateTotal();
    renderPage();
})();
</script>
@endpush