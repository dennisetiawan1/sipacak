
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pendapatan Petugas</title>

    <style>
        @page {
            size: A4 portrait;
            margin: 25px 25px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #222;
            line-height: 1.4;
        }

        /* ================= KOP SURAT ================= */

        .kop {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 5px;
        }

        .kop td {
            border: none;
            vertical-align: middle;
        }

        .kop-logo {
            width: 75px;
            text-align: center;
        }

        .kop-logo img {
            width: 60px;
            height: auto;
        }

        .kop-text {
            text-align: center;
            padding-right: 75px;
        }

        .kop-text .instansi {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .kop-text .nama-instansi {
            font-size: 17px;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .kop-text .alamat {
            font-size: 9px;
            margin-top: 4px;
        }

        .garis-kop {
            border-top: 3px solid #222;
            border-bottom: 1px solid #222;
            height: 5px;
            margin-bottom: 17px;
        }

        /* ================= JUDUL ================= */

        .judul {
            text-align: center;
            margin-bottom: 15px;
        }

        .judul h2 {
            font-size: 14px;
            margin: 0 0 4px;
            text-transform: uppercase;
        }

        .judul p {
            margin: 0;
            font-size: 10px;
        }

        /* ================= INFORMASI ================= */

        .informasi {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .informasi td {
            border: none;
            padding: 2px 3px;
        }

        .label-info {
            width: 145px;
        }

        /* ================= JUDUL BAGIAN ================= */

        .section-title {
            font-size: 11px;
            font-weight: bold;
            margin-top: 15px;
            margin-bottom: 7px;
        }

        /* ================= TABEL REKAP ================= */

        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        table.data th,
        table.data td {
            border: 1px solid #555;
            padding: 6px 5px;
            vertical-align: middle;
        }

        table.data th {
            background: #eeeeee;
            text-align: center;
            font-weight: bold;
            font-size: 9px;
        }

        table.data td {
            font-size: 9px;
        }

        /* ================= TABEL RINCIAN ================= */

        .detail-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .detail-table th,
        .detail-table td {
            border: 1px solid #555;
            padding: 5px 4px;
            vertical-align: middle;
            font-size: 8px;
        }

        .detail-table th {
            background: #eeeeee;
            text-align: center;
            font-weight: bold;
        }

        .detail-table thead {
            display: table-header-group;
        }

        .detail-table tr {
            page-break-inside: avoid;
        }

        .detail-table td[rowspan] {
            vertical-align: middle;
        }

        /* ================= FORMAT TEKS ================= */

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
            white-space: nowrap;
        }

        .nominal {
            text-align: right;
            white-space: nowrap;
        }

        .bold {
            font-weight: bold;
        }

        .total-row td {
            font-weight: bold;
            background: #eeeeee;
        }

        /* ================= STATUS ================= */

        .status-aman {
            color: #286238;
            font-weight: bold;
        }

        .status-lebih {
            color: #a12626;
            font-weight: bold;
        }

        /* ================= CATATAN ================= */

        .catatan {
            font-size: 9px;
            margin-top: 10px;
            line-height: 1.5;
        }

        .empty {
            text-align: center;
            padding: 12px !important;
            color: #777;
        }

        .footer {
            margin-top: 20px;
            padding-top: 7px;
            border-top: 1px solid #777;
            text-align: center;
            font-size: 8px;
            color: #555;
        }
    </style>
</head>

<body>

    <table class="kop">
        <tr>
            <td class="kop-logo">
                {{-- Aktifkan jika logo BPS tersedia --}}
                <img src="{{ public_path('assets/images/logo-bps.png') }}" alt="Logo BPS">
            </td>

            <td class="kop-text">
                <div class="instansi">
                    Badan Pusat Statistik
                </div>

                <div class="nama-instansi">
                    Kabupaten Ogan Ilir
                </div>
            </td>
        </tr>
    </table>

    <div class="garis-kop"></div>

    <div class="judul">
        <h2>Laporan Pendapatan Petugas</h2>
        <p>Rekapitulasi Pendapatan Honor dan Translok</p>
    </div>


    <table class="informasi">
        <tr>
            <td class="label-info">Periode Laporan</td>
            <td width="10">:</td>
            <td class="bold">{{ $periode }}</td>
        </tr>

        <tr>
            <td class="label-info">Batas Maksimal Pendapatan</td>
            <td>:</td>
            <td class="bold">
                Rp {{ number_format($batasPendapatan, 0, ',', '.') }}
            </td>
        </tr>

        <tr>
            <td class="label-info">Jumlah Petugas</td>
            <td>:</td>
            <td>
                {{ number_format($pendapatanPetugas->count(), 0, ',', '.') }}
                orang
            </td>
        </tr>
    </table>

    <div class="section-title">
        A. REKAPITULASI PENDAPATAN PETUGAS
    </div>

    <table class="data">
        <thead>
            <tr>
                <th width="4%">No.</th>
                <th width="23%">Nama Petugas</th>
                <th width="21%">Email</th>
                <th width="14%">Honor (Rp)</th>
                <th width="14%">Translok (Rp)</th>
                <th width="15%">Total (Rp)</th>
                <th width="9%">Status</th>
            </tr>
        </thead>

        <tbody>
            @forelse($pendapatanPetugas as $i => $row)

                @php
                    $penuh = $row['total'] > $batasPendapatan;
                @endphp

                <tr>
                    <td class="text-center">
                        {{ $i + 1 }}
                    </td>

                    <td>
                        {{ $row['nama'] }}
                    </td>

                    <td>
                        {{ $row['email'] ?? '-' }}
                    </td>

                    <td class="text-right">
                        {{ number_format($row['honor'], 0, ',', '.') }}
                    </td>

                    <td class="text-right">
                        {{ number_format($row['translok'], 0, ',', '.') }}
                    </td>

                    <td class="text-right bold">
                        {{ number_format($row['total'], 0, ',', '.') }}
                    </td>

                    <td class="text-center">
                        <span class="{{ $penuh ? 'status-lebih' : 'status-aman' }}">
                            {{ $penuh ? 'Melebihi' : 'Aman' }}
                        </span>
                    </td>
                </tr>

            @empty
                <tr>
                    <td colspan="7" class="empty">
                        Belum ada data pendapatan petugas pada periode ini.
                    </td>
                </tr>
            @endforelse

            @if($pendapatanPetugas->count() > 0)
                <tr class="total-row">
                    <td colspan="3" class="text-center">
                        TOTAL KESELURUHAN
                    </td>

                    <td class="text-right">
                        {{ number_format($pendapatanPetugas->sum('honor'), 0, ',', '.') }}
                    </td>

                    <td class="text-right">
                        {{ number_format($pendapatanPetugas->sum('translok'), 0, ',', '.') }}
                    </td>

                    <td class="text-right">
                        {{ number_format($pendapatanPetugas->sum('total'), 0, ',', '.') }}
                    </td>

                    <td></td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="section-title">
        B. RINCIAN PENDAPATAN PETUGAS
    </div>

    <table class="detail-table">
        <thead>
            <tr>
                <th width="4%">No.</th>
                <th width="17%">Nama Petugas</th>
                <th width="19%">Email</th>
                <th width="16%">Kegiatan</th>
                <th width="13%">Sub Kegiatan</th>
                <th width="8%">Jenis</th>
                <th width="10%">Tanggal</th>
                <th width="13%">Nominal (Rp)</th>
            </tr>
        </thead>

        <tbody>
            @php
                $nomor = 1;
            @endphp

            @forelse($pendapatanPetugas as $row)

                @php
                    $jumlahDetail = count($row['detail']);
                    $barisPertama = true;
                @endphp

                @if($jumlahDetail > 0)

                    @foreach($row['detail'] as $d)
                        <tr>
                            @if($barisPertama)

                                <td class="text-center"
                                    rowspan="{{ $jumlahDetail }}">
                                    {{ $nomor++ }}
                                </td>

                                <td rowspan="{{ $jumlahDetail }}">
                                    {{ $row['nama'] }}
                                </td>

                                <td rowspan="{{ $jumlahDetail }}">
                                    {{ $row['email'] ?? '-' }}
                                </td>

                                @php
                                    $barisPertama = false;
                                @endphp

                            @endif

                            <td>
                                {{ $d['kegiatan'] }}
                            </td>

                            <td>
                                {{ $d['sub'] ?? '-' }}
                            </td>

                            <td class="text-center">
                                {{ $d['jenis'] }}
                            </td>

                            <td class="text-center">
                                {{ $d['tanggal'] ?? '-' }}
                            </td>

                            <td class="nominal">
                                {{ number_format($d['nominal'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach

                @endif

            @empty
                <tr>
                    <td colspan="8" class="empty">
                        Belum ada rincian pendapatan.
                    </td>
                </tr>
            @endforelse

            @if($nomor > 1)
                <tr class="total-row">
                    <td colspan="7" class="text-right">
                        TOTAL SELURUH RINCIAN
                    </td>

                    <td class="nominal">
                        {{ number_format($pendapatanPetugas->sum('total'), 0, ',', '.') }}
                    </td>
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
