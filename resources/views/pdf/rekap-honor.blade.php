
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Rekap Honor</title>

<style>
    @page {
        margin: 30px 38px;
    }

    body {
        font-family: DejaVu Sans, Arial, sans-serif;
        font-size: 10px;
        color: #000;
    }

    table {
        border-collapse: collapse;
    }

    /* IDENTITAS DOKUMEN */
    table.kop {
        width: 100%;
    }

    table.kop td {
        padding: 2px 4px;
        vertical-align: top;
        line-height: 1.5;
    }

    table.kop td.label {
        width: 110px;
    }

    table.kop td.sep {
        width: 10px;
    }

    /* TABEL HALAMAN 1 */
    table.data {
        width: 100%;
        margin-top: 12px;
        table-layout: fixed;
    }

    table.data th,
    table.data td {
        border: 1px solid #000;
        padding: 5px 6px;
        vertical-align: middle;
        word-wrap: break-word;
    }

    table.data th {
        text-align: center;
        font-weight: bold;
    }

    table.data tr.nomor th {
        font-weight: normal;
        font-size: 9px;
    }

    .c {
        text-align: center;
    }

    .r {
        text-align: right;
    }

    .b {
        font-weight: bold;
    }

    .terbilang {
        margin-top: 10px;
        line-height: 1.5;
    }

    /* TANDA TANGAN HALAMAN 1 */
    table.ttd {
        width: 100%;
        margin-top: 10px;
        table-layout: fixed;
    }

    table.ttd td {
        width: 33.33%;
        vertical-align: top;
        text-align: center;
        padding: 0 5px;
    }

    .jabatan {
        min-height: 55px;
        line-height: 1.5;
    }

    .nama {
        margin-top: 65px;
        font-weight: bold;
        text-decoration: underline;
    }

    .nip {
        margin-top: 3px;
    }

    .satker {
        font-weight: normal;
        margin-top: 2px;
    }

    .tanggal-pembuat {
        text-align: center;
        margin-bottom: 5px;
        line-height: 1.5;
    }

    /* TABEL HALAMAN 2 */
    .judul-rincian {
        text-align: center;
        font-weight: bold;
        margin-top: 12px;
        margin-bottom: 10px;
        font-size: 11px;
    }

    table.rincian {
        width: 100%;
        table-layout: fixed;
        font-size: 7px;
    }

    table.rincian th,
    table.rincian td {
        border: 1px solid #000;
        padding: 4px 3px;
        vertical-align: middle;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }

    table.rincian th {
        text-align: center;
        font-weight: bold;
    }

    table.rincian td {
        text-align: center;
    }

    table.rincian td.nama-petugas {
        text-align: left;
    }

    table.rincian td.angka {
        text-align: right;
    }

    table.rincian thead {
        display: table-header-group;
    }

    table.rincian tr {
        page-break-inside: avoid;
    }

    .total-rincian td {
        font-weight: bold;
    }

    /* TANDA TANGAN HALAMAN 2 */
    table.ttd-halaman2 {
        width: 100%;
        margin-top: 25px;
        table-layout: fixed;
    }

    table.ttd-halaman2 td {
        width: 33.33%;
        text-align: center;
        vertical-align: top;
        padding: 0 5px;
    }

    .tanggal-halaman2 {
        min-height: 25px;
        line-height: 1.5;
        margin-bottom: 5px;
    }

    .jabatan-halaman2 {
        min-height: 40px;
        line-height: 1.5;
    }

    .nama-halaman2 {
        margin-top: 45px;
        font-weight: bold;
        text-decoration: underline;
    }

    .nip-halaman2 {
        margin-top: 3px;
    }
</style>
</head>

<body>

{{-- ========================================= --}}
{{-- HALAMAN 1: REKAP HONOR --}}
{{-- ========================================= --}}

@if($halaman == 1)

<table class="kop">
    <tr>
        <td class="label">Daftar</td>
        <td class="sep">:</td>
        <td>
            {{ str_starts_with(strtolower($c['judul']), 'rekap')
                ? $c['judul']
                : 'Rekap ' . $c['judul'] }}
        </td>
    </tr>
    <tr>
        <td class="label">Satker</td>
        <td class="sep">:</td>
        <td>{{ $c['satker'] }}</td>
    </tr>
    <tr>
        <td class="label">Tahun Anggaran</td>
        <td class="sep">:</td>
        <td>{{ $c['tahun'] }}</td>
    </tr>
    <tr>
        <td class="label">Program</td>
        <td class="sep">:</td>
        <td>{{ $c['program'] }}</td>
    </tr>
    <tr>
        <td class="label">Aktivitas</td>
        <td class="sep">:</td>
        <td>{{ $c['aktivitas'] }}</td>
    </tr>
    <tr>
        <td class="label">KRO</td>
        <td class="sep">:</td>
        <td>{{ $c['kro'] }}</td>
    </tr>
    <tr>
        <td class="label">RO</td>
        <td class="sep">:</td>
        <td>{{ $c['ro'] }}</td>
    </tr>
    <tr>
        <td class="label">Komponen</td>
        <td class="sep">:</td>
        <td>{{ $c['komponen'] }}</td>
    </tr>
    <tr>
        <td class="label">Mata Anggaran</td>
        <td class="sep">:</td>
        <td>{{ $c['mata_anggaran'] ?? '-' }}</td>
    </tr>
    <tr>
        <td class="label">Bulan</td>
        <td class="sep">:</td>
        <td>{{ $c['bulan'] }}</td>
    </tr>
</table>

<table class="data">
    <thead>
        <tr>
            <th style="width:5%">No</th>
            <th style="width:25%">Uraian</th>
            <th style="width:10%">Jumlah Bulan</th>
            <th style="width:15%">Jumlah Bruto (Rp)</th>
            <th style="width:12%">PPh 21 (Rp)</th>
            <th style="width:15%">Jumlah Bersih (Rp)</th>
            <th style="width:18%">Keterangan</th>
        </tr>

        <tr class="nomor">
            @for ($i = 1; $i <= 7; $i++)
                <th>({{ $i }})</th>
            @endfor
        </tr>
    </thead>

    <tbody>
        @forelse ($c['rekap_baris'] as $baris)
            <tr>
                <td class="c">{{ $baris['no'] }}</td>

                <td>{{ $baris['uraian'] }}</td>

                <td class="c">
                    {{ number_format($baris['jumlah_bulan'], 0, ',', '.') }}
                </td>

                <td class="r">
                    {{ number_format($baris['bruto'], 0, ',', '.') }}
                </td>

                <td class="r">
                    {{ number_format($baris['pph21'], 0, ',', '.') }}
                </td>

                <td class="r">
                    {{ number_format($baris['bersih'], 0, ',', '.') }}
                </td>

                <td>{{ $baris['keterangan'] }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="c">
                    Belum ada data rekap honor.
                </td>
            </tr>
        @endforelse

        <tr>
            <td colspan="2" class="c b">Jumlah</td>

            <td class="c b">
                {{ number_format($c['jumlah_bulan'], 0, ',', '.') }}
            </td>

            <td class="r b">
                {{ number_format($c['bruto'], 0, ',', '.') }}
            </td>

            <td class="r b">
                {{ number_format($c['pph21'], 0, ',', '.') }}
            </td>

            <td class="r b">
                {{ number_format($c['bersih'], 0, ',', '.') }}
            </td>

            <td></td>
        </tr>
    </tbody>
</table>

<div class="terbilang">
    <strong>Terbilang:</strong>
    {{ $c['terbilang'] }}
</div>

<table class="ttd">
    <tr>
        <td>
            <div class="jabatan">
                Lunas Pada, &nbsp; &nbsp; {{ implode(' ', array_slice(explode(' ', $c['tanggal_dokumen']), 1)) }}
                <br>
                Bendahara Pengeluaran
                <div class="satker">{{ $c['satker'] }}</div>
            </div>

            <div class="nama">
                {{ $c['bendahara']['nama'] }}
            </div>

            <div class="nip">
                NIP. {{ $c['bendahara']['nip'] }}
            </div>
        </td>

        <td>
            <div class="jabatan">
                Setuju Dibayar
                <br>
                Pejabat Pembuat Komitmen
                <br>
                {{ $c['satker'] }}
            </div>

            <div class="nama">
                {{ $c['ppk']['nama'] }}
            </div>

            <div class="nip">
                NIP. {{ $c['ppk']['nip'] }}
            </div>
        </td>

        <td>
            <div class="tanggal-pembuat">
                {{ $c['kota'] }},
                {{ $c['tanggal_dokumen'] }}
                <br>
                Pembuat Daftar
            </div>

            <div class="nama">
                {{ $c['pembuat_daftar']['nama'] }}
            </div>

            <div class="nip">
                NIP. {{ $c['pembuat_daftar']['nip'] }}
            </div>
        </td>
    </tr>
</table>

@endif


{{-- ========================================= --}}
{{-- HALAMAN 2: RINCIAN PENERIMA HONOR --}}
{{-- ========================================= --}}

@if($halaman == 2)

<table class="kop">
    <tr>
        <td class="label">Daftar</td>
        <td class="sep">:</td>
        <td>
            {{ str_starts_with(strtolower($c['judul']), 'rekap')
                ? $c['judul']
                : 'Rekap ' . $c['judul'] }}
        </td>
    </tr>
    <tr>
        <td class="label">Satker</td>
        <td class="sep">:</td>
        <td>{{ $c['satker'] }}</td>
    </tr>
    <tr>
        <td class="label">Tahun Anggaran</td>
        <td class="sep">:</td>
        <td>{{ $c['tahun'] }}</td>
    </tr>
    <tr>
        <td class="label">Program</td>
        <td class="sep">:</td>
        <td>{{ $c['program'] }}</td>
    </tr>
    <tr>
        <td class="label">Aktivitas</td>
        <td class="sep">:</td>
        <td>{{ $c['aktivitas'] }}</td>
    </tr>
    <tr>
        <td class="label">KRO</td>
        <td class="sep">:</td>
        <td>{{ $c['kro'] }}</td>
    </tr>
    <tr>
        <td class="label">RO</td>
        <td class="sep">:</td>
        <td>{{ $c['ro'] }}</td>
    </tr>
    <tr>
        <td class="label">Komponen</td>
        <td class="sep">:</td>
        <td>{{ $c['komponen'] }}</td>
    </tr>
    <tr>
        <td class="label">Mata Anggaran</td>
        <td class="sep">:</td>
        <td>{{ $c['mata_anggaran'] }}</td>
    </tr>
    <tr>
        <td class="label">Bulan</td>
        <td class="sep">:</td>
        <td>{{ $c['bulan'] }}</td>
    </tr>
</table>

<table class="rincian">
    <thead>
        <tr>
            <th style="width:4%">No</th>
            <th style="width:20%">Nama</th>
            <th style="width:7%">Gol</th>
            <th style="width:10%">Jumlah Segmen</th>
            <th style="width:12%">Upah Persegmen (Rp)</th>
            <th style="width:11%">Jumlah Bruto (Rp)</th>
            <th style="width:9%">PPh 21</th>
            <th style="width:14%">Jumlah Bulan Kegiatan</th>
            <th style="width:13%">Jumlah yang diterima (Rp)</th>
            <th style="width:20%">No Rekening</th>
        </tr>

        <tr class="nomor">
            @for ($i = 1; $i <= 10; $i++)
                <th>({{ $i }})</th>
            @endfor
        </tr>
    </thead>

    <tbody>
        @forelse ($c['rincian_petugas'] as $index => $petugas)
            <tr>
                <td>{{ $index + 1 }}</td>

                <td class="nama-petugas">
                    {{ $petugas->nama }}
                </td>

                <td>{{ $petugas->gol ?: '-' }}</td>

                <td class="angka">
                    {{ number_format($petugas->volume, 0, ',', '.') }}
                </td>

                <td class="angka">
                    {{ number_format($petugas->upah_per_volume, 0, ',', '.') }}
                </td>

                <td class="angka">
                    {{ number_format($petugas->bruto, 0, ',', '.') }}
                </td>

                <td class="angka">
                    {{ number_format($petugas->pph21, 0, ',', '.') }}
                </td>

                <td>
                    {{ number_format($petugas->jumlah_bulan_kegiatan ?? 0, 0, ',', '.') }}
                </td>

                <td class="angka">
                    {{ number_format($petugas->diterima, 0, ',', '.') }}
                </td>

                <td>
                    {{ $petugas->nomor_rekening ?: '-' }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="10" class="c">
                    Belum ada data penerima honor.
                </td>
            </tr>
        @endforelse

        @if (count($c['rincian_petugas']) > 0)
            <tr class="total-rincian">
                <td colspan="3" class="c">JUMLAH</td>

                <td class="angka">
                    {{ number_format(collect($c['rincian_petugas'])->sum('volume'), 0, ',', '.') }}
                </td>

                <td></td>

                <td class="angka">
                    {{ number_format(collect($c['rincian_petugas'])->sum('bruto'), 0, ',', '.') }}
                </td>

                <td class="angka">
                    {{ number_format(collect($c['rincian_petugas'])->sum('pph21'), 0, ',', '.') }}
                </td>

                <td></td>

                <td class="angka">
                    {{ number_format(collect($c['rincian_petugas'])->sum('diterima'), 0, ',', '.') }}
                </td>

                <td></td>
            </tr>
        @endif
    </tbody>
</table>

<div class="terbilang">
    <strong>Terbilang:</strong>
    {{ $c['terbilang'] }}
</div>

<table class="ttd-halaman2">
    <tr>
        <td>
            <div class="jabatan-halaman2">
               Lunas Pada, &nbsp; &nbsp; {{ implode(' ', array_slice(explode(' ', $c['tanggal_dokumen']), 1)) }}
                <br>
                Bendahara Pengeluaran
                <br>
                {{ $c['satker'] }}
            </div>

            <div class="nama-halaman2">
                {{ $c['bendahara']['nama'] }}
            </div>

            <div class="nip-halaman2">
                NIP. {{ $c['bendahara']['nip'] }}
            </div>
        </td>

        <td>
            <div class="jabatan-halaman2">
                Setuju Dibayar
                <br>
                Pejabat Pembuat Komitmen
                <br>
                {{ $c['satker'] }}
            </div>

            <div class="nama-halaman2">
                {{ $c['ppk']['nama'] }}
            </div>

            <div class="nip-halaman2">
                NIP. {{ $c['ppk']['nip'] }}
            </div>
        </td>

        <td>
            <div class="tanggal-pembuat">
                {{ $c['kota'] }},
                {{ $c['tanggal_dokumen'] }}
                <br>
                Pembuat Daftar
            </div>

            <div class="nama">
                {{ $c['pembuat_daftar']['nama'] }}
            </div>

            <div class="nip">
                NIP. {{ $c['pembuat_daftar']['nip'] }}
            </div>
        </td>
    </tr>
</table>

@endif

</body>
</html>
