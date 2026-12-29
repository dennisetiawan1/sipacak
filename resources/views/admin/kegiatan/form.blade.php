@extends('layouts.app')

@section('content')
@php
    $hasSubKegiatan = $kegiatan->exists && $kegiatan->subKegiatan->isNotEmpty();
    $pengaturanHonor = $kegiatan->pengaturanHonor;
    $modePengelolaan = old('mode_pengelolaan', $kegiatan->mode_pengelolaan ?? ($hasSubKegiatan ? 'sub' : 'langsung'));
    $jenisPengaturan = old('jenis_pengaturan', $kegiatan->jenis_pengaturan);
@endphp

<div class="card p-4">
    <h2>{{ $kegiatan->exists ? 'Edit' : 'Tambah' }} Kegiatan</h2>
    <form method="POST" action="{{ $kegiatan->exists ? route('admin.kegiatan.update', $kegiatan) : route('admin.kegiatan.store') }}">
        @csrf
        @if($kegiatan->exists)
            @method('PUT')
        @endif

        <div class="row">
            <div class="col-12 mb-3">
                <label class="form-label" for="nama_kegiatan">Nama Kegiatan</label>
                <input id="nama_kegiatan" class="form-control" name="nama_kegiatan" value="{{ old('nama_kegiatan', $kegiatan->nama_kegiatan) }}" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label" for="tanggal_mulai">Tanggal Mulai</label>
                <input id="tanggal_mulai" type="date" class="form-control" name="tanggal_mulai" value="{{ old('tanggal_mulai', $kegiatan->tanggal_mulai?->format('Y-m-d')) }}" required>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label" for="tanggal_selesai">Tanggal Selesai</label>
                <input id="tanggal_selesai" type="date" class="form-control" name="tanggal_selesai" value="{{ old('tanggal_selesai', $kegiatan->tanggal_selesai?->format('Y-m-d')) }}" required>
            </div>
            <div class="col-md-6 mb-3 @if($modePengelolaan === 'langsung' && $jenisPengaturan === 'honor') d-none @endif" id="nomor-kegiatan-settings">
                <label class="form-label" for="nomor_kegiatan">Nomor Kegiatan / Akun POK</label>
                <input id="nomor_kegiatan" class="form-control" name="nomor_kegiatan" value="{{ old('nomor_kegiatan', $kegiatan->nomor_kegiatan) }}" placeholder="Masukkan akun POK">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label" for="status">Status</label>
                <select id="status" class="form-select" name="status">
                    <option value="aktif" @selected(old('status', $kegiatan->status ?? 'aktif') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(old('status', $kegiatan->status) === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label" for="jenis_data_wilayah">Jenis Data Wilayah</label>
                <select id="jenis_data_wilayah" class="form-select" name="jenis_data_wilayah" required>
                    <option value="sls" @selected(old('jenis_data_wilayah', $kegiatan->jenis_data_wilayah ?? 'sls') === 'sls')>SLS (SLS dan Sub-SLS)</option>
                    <option value="blok_sensus" @selected(old('jenis_data_wilayah', $kegiatan->jenis_data_wilayah ?? 'sls') === 'blok_sensus')>Blok Sensus</option>
                </select>
                <small class="form-text text-muted">Pilihan ini menentukan isian wilayah yang digunakan seluruh petugas pada kegiatan ini.</small>
            </div>

            <div class="col-12 mb-3">
                <div class="alert alert-info py-2 mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Pilih satu pola pengelolaan. Mode langsung mengelola petugas dan administrasi pada kegiatan ini; mode Sub Kegiatan memisahkan pengelolaan per sub kegiatan.
                </div>
            </div>

            @if($hasSubKegiatan)
                <input type="hidden" name="mode_pengelolaan" value="sub">
                <div class="col-12 mb-3">
                    <div class="alert alert-secondary mb-0">
                        Kegiatan ini sudah memiliki Sub Kegiatan, jadi pola pengelolaannya tetap menggunakan Sub Kegiatan. Jenis Honor/Translok ditentukan masing-masing pada setiap sub.
                    </div>
                </div>
            @else
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="mode_pengelolaan">Pola Pengelolaan</label>
                    <select id="mode_pengelolaan" class="form-select" name="mode_pengelolaan" required>
                        <option value="" @selected(!$modePengelolaan)>Pilih pola pengelolaan</option>
                        <option value="langsung" @selected($modePengelolaan === 'langsung')>Langsung di Kegiatan (tanpa sub)</option>
                        <option value="sub" @selected($modePengelolaan === 'sub')>Menggunakan Sub Kegiatan</option>
                    </select>
                </div>

                <div class="col-12 mb-3 @if($modePengelolaan !== 'langsung') d-none @endif" id="direct-settings">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="jenis_pengaturan">Jenis Kegiatan</label>
                            <select id="jenis_pengaturan" class="form-select" name="jenis_pengaturan">
                                <option value="" @selected(!$jenisPengaturan)>Pilih jenis kegiatan</option>
                                <option value="honor" @selected($jenisPengaturan === 'honor')>Honor</option>
                                <option value="translok" @selected($jenisPengaturan === 'translok')>Translok</option>
                                <option value="honor-translok" @selected($jenisPengaturan === 'honor-translok')>Honor &amp; Translok</option>
                            </select>
                            <small class="form-text text-muted">Untuk Translok, pencatatan tetap menggunakan administrasi kwitansi kegiatan.</small>
                        </div>

                        <div class="col-12 mb-3 @if(!in_array($jenisPengaturan, ['honor', 'honor-translok'], true)) d-none @endif" id="honor-settings">
                            <div class="border rounded-3 p-3">
                                <h5 class="mb-3">Pengaturan Honor</h5>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label" for="honor_tanggal_mulai">Tanggal Mulai Honor</label>
                                        <input id="honor_tanggal_mulai" type="date" class="form-control" name="honor[tanggal_mulai]" value="{{ old('honor.tanggal_mulai', $pengaturanHonor?->honor_tanggal_mulai?->format('Y-m-d')) }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="honor_tanggal_selesai">Tanggal Selesai Honor</label>
                                        <input id="honor_tanggal_selesai" type="date" class="form-control" name="honor[tanggal_selesai]" value="{{ old('honor.tanggal_selesai', $pengaturanHonor?->honor_tanggal_selesai?->format('Y-m-d')) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="honor_bulan_bayar">Bulan dan Tahun Bayar</label>
                                        <select id="honor_bulan_bayar" class="form-select" name="honor[bulan_bayar]" data-current-value="{{ old('honor.bulan_bayar', $pengaturanHonor?->bulan_bayar) }}">
                                            <option value="">Isi tanggal mulai dan selesai dulu</option>
                                        </select>
                                        <small class="text-secondary" id="honor_bulan_bayar_info"></small>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="honor_satuan">Satuan</label>
                                        <input id="honor_satuan" class="form-control" name="honor[satuan]" maxlength="100" placeholder="Contoh: dokumen" value="{{ old('honor.satuan', $pengaturanHonor?->satuan) }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="honor_harga_satuan">Harga Satuan (Rp)</label>
                                        <input id="honor_harga_satuan" type="number" min="0" step="0.01" class="form-control" name="honor[harga_satuan]" value="{{ old('honor.harga_satuan', $pengaturanHonor?->harga_satuan) }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 mb-3 @if($modePengelolaan !== 'sub') d-none @endif" id="sub-mode-note">
                    <div class="alert alert-secondary mb-0">
                        Setelah kegiatan dibuat, halaman detail akan menampilkan pembuatan dan pengelolaan Sub Kegiatan. Setiap sub memilih jenis Honor/Translok sendiri.
                    </div>
                </div>
            @endif

            <div class="col-md-6 mb-3 @if($modePengelolaan === 'langsung' && $jenisPengaturan === 'honor') d-none @endif" id="document-target-settings">
                <label class="form-label" for="tujuan_akhir">Dokumen untuk Translok</label>
                <select id="tujuan_akhir" class="form-select" name="tujuan_akhir" required>
                    @foreach(['lpd' => 'LPD', 'kwitansi' => 'Kwitansi', 'keduanya' => 'LPD dan Kwitansi'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('tujuan_akhir', $kegiatan->tujuan_akhir) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <small class="form-text text-muted">LPD dan kwitansi hanya digunakan untuk kegiatan yang memiliki Translok.</small>
            </div>
            @if($modePengelolaan === 'langsung' && $jenisPengaturan === 'honor')
                <input type="hidden" name="tujuan_akhir" value="lpd" id="honor-tujuan-akhir">
                <div class="col-12 mb-3" id="honor-no-documents-note">
                    <div class="alert alert-secondary mb-0">Kegiatan Honor tidak menggunakan LPD atau kwitansi.</div>
                </div>
            @else
                <input type="hidden" name="tujuan_akhir" value="lpd" id="honor-tujuan-akhir" disabled>
                <div class="col-12 mb-3 d-none" id="honor-no-documents-note">
                    <div class="alert alert-secondary mb-0">Kegiatan Honor tidak menggunakan LPD atau kwitansi.</div>
                </div>
            @endif

            <div class="col-md-6 mb-3">
                <label class="form-label d-block">Role yang Diizinkan</label>
                <div class="role-permission-options">
                    @foreach(['PPL', 'PML', 'Supervisor'] as $role)
                        <label class="role-permission-option">
                            <input type="checkbox" name="roles[]" value="{{ $role }}" @checked(in_array($role, old('roles', $kegiatan->exists ? $kegiatan->roles->pluck('role')->all() : [])))>
                            <span>{{ $role }}</span>
                        </label>
                    @endforeach
                </div>
                <small class="form-text text-muted">Pilih satu atau lebih role yang dapat mengikuti kegiatan ini.</small>
            </div>
        </div>

        <button class="btn btn-success">Simpan</button>
        <a class="btn btn-light" href="{{ url('/admin/kegiatan') }}">Batal</a>
    </form>
</div>

@if(!$hasSubKegiatan)
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const mode = document.getElementById('mode_pengelolaan');
            const directSettings = document.getElementById('direct-settings');
            const subModeNote = document.getElementById('sub-mode-note');
            const jenis = document.getElementById('jenis_pengaturan');
            const honor = document.getElementById('honor-settings');
            const targetSettings = document.getElementById('document-target-settings');
            const honorTarget = document.getElementById('honor-tujuan-akhir');
            const noDocumentsNote = document.getElementById('honor-no-documents-note');
            const tujuan = document.getElementById('tujuan_akhir');
            const nomorSettings = document.getElementById('nomor-kegiatan-settings');
            const nomorKegiatan = document.getElementById('nomor_kegiatan');
            const honorMulai = document.getElementById('honor_tanggal_mulai');
            const honorSelesai = document.getElementById('honor_tanggal_selesai');
            const bulanBayar = document.getElementById('honor_bulan_bayar');
            const bulanBayarInfo = document.getElementById('honor_bulan_bayar_info');
            const directFields = directSettings.querySelectorAll('input, select, textarea');
            const honorFields = honor.querySelectorAll('input, select, textarea');
            const namaBulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

            const syncPaymentMonths = function () {
                const selected = bulanBayar.value || bulanBayar.dataset.currentValue;
                bulanBayar.innerHTML = '';
                bulanBayarInfo.textContent = '';

                if (!honorMulai.value || !honorSelesai.value) {
                    bulanBayar.add(new Option('Isi tanggal mulai dan selesai dulu', ''));
                    return;
                }
                bulanBayar.dataset.currentValue = '';

                const [tahunMulai, bulanMulai] = honorMulai.value.split('-').map(Number);
                const [tahunSelesai, bulanSelesai] = honorSelesai.value.split('-').map(Number);
                const awal = tahunMulai * 12 + bulanMulai - 1;
                const akhir = tahunSelesai * 12 + bulanSelesai - 1;

                if (akhir < awal) {
                    bulanBayar.add(new Option('Tanggal selesai lebih awal dari tanggal mulai', ''));
                    return;
                }

                const opsi = [];
                for (let bulan = awal; bulan <= akhir; bulan++) {
                    const tahun = Math.floor(bulan / 12);
                    const nomorBulan = (bulan % 12) + 1;
                    opsi.push({
                        value: tahun + '-' + String(nomorBulan).padStart(2, '0'),
                        label: namaBulan[nomorBulan - 1] + ' ' + tahun
                    });
                }

                if (opsi.length > 1) {
                    bulanBayar.add(new Option('Pilih bulan bayar', ''));
                }
                opsi.forEach(function (option) {
                    bulanBayar.add(new Option(option.label, option.value));
                });

                if (opsi.some(function (option) { return option.value === selected; })) {
                    bulanBayar.value = selected;
                } else if (opsi.length === 1) {
                    bulanBayar.value = opsi[0].value;
                }

                if (opsi.length === 1) {
                    bulanBayarInfo.textContent = 'Periode 1 bulan, terisi otomatis.';
                } else {
                    bulanBayarInfo.textContent = 'Pilih salah satu bulan dalam periode Honor.';
                }
            };

            const syncFields = function () {
                const direct = mode.value === 'langsung';
                directSettings.classList.toggle('d-none', !direct);
                subModeNote.classList.toggle('d-none', direct);
                directFields.forEach(function (field) {
                    field.disabled = !direct;
                });
                jenis.required = direct;

                const usesHonor = direct && ['honor', 'honor-translok'].includes(jenis.value);
                honor.classList.toggle('d-none', !usesHonor);
                honorFields.forEach(function (field) {
                    field.disabled = !usesHonor;
                    field.required = usesHonor;
                });

                const honorOnly = direct && jenis.value === 'honor';
                targetSettings.classList.toggle('d-none', honorOnly);
                honorTarget.disabled = !honorOnly;
                tujuan.disabled = honorOnly;
                noDocumentsNote.classList.toggle('d-none', !honorOnly);
                nomorSettings.classList.toggle('d-none', honorOnly || !['kwitansi', 'keduanya'].includes(tujuan.value));
                nomorKegiatan.disabled = honorOnly || !['kwitansi', 'keduanya'].includes(tujuan.value);
                syncPaymentMonths();
            };

            mode.addEventListener('change', syncFields);
            jenis.addEventListener('change', syncFields);
            tujuan.addEventListener('change', syncFields);
            ['change', 'input'].forEach(function (eventName) {
                honorMulai.addEventListener(eventName, syncFields);
                honorSelesai.addEventListener(eventName, syncFields);
            });
            syncFields();
        });
    </script>
@endif
@endsection
