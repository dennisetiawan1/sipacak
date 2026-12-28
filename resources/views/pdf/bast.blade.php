<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>BAST {{ $c['nomor_bast'] }}</title>
<style>
    @page { margin: 1.6cm 2.2cm 1.4cm 2.2cm; }
    * { box-sizing: border-box; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 10.5pt; line-height: 1.32; color: #000; margin: 0; }
    table { border-collapse: collapse; width: 100%; }
    td { vertical-align: top; padding: 0; }

    .judul { text-align: center; font-weight: bold; text-transform: uppercase; font-size: 11pt; line-height: 1.3; }
    .nomor { text-align: center; margin: 12px 0 14px; }
    .teks { text-align: justify; margin: 0 0 8px 0; }

    /* identitas pihak */
    .id .no { width: 26px; }
    .id .lbl { width: 118px; }
    .id .col { width: 14px; }
    .id td { padding-bottom: 1px; }
    .sebagai { text-align: justify; margin: 4px 0 10px 26px; }

    /* poin pernyataan */
    .poin .no { width: 26px; }
    .poin td { text-align: justify; padding-bottom: 6px; }

    .penutup { text-align: justify; margin: 10px 0 0 0; }

    /* tanda tangan */
    .ttd { margin-top: 24px; }
    .ttd td { width: 50%; text-align: center; }
    .ttd .ruang { height: 64px; }
</style>
</head>
<body>
    <div class="judul">
        BERITA ACARA SERAH TERIMA<br>
        HASIL PEKERJAAN {{ $c['jenis_pekerjaan'] }}<br>
        {{ $c['nama_kegiatan'] }}<br>
        BADAN PUSAT STATISTIK KABUPATEN OGAN ILIR
    </div>

    <div class="nomor">Nomor: {{ $c['nomor_bast'] }}</div>

    <p class="teks">{{ $c['pembuka'] }}</p>

    <table class="id">
        <tr><td class="no">1.</td><td class="lbl">Nama</td><td class="col">:</td><td>{{ $c['pihak_pertama']['nama'] }}</td></tr>
        <tr><td></td><td class="lbl">NIK</td><td class="col">:</td><td>{{ $c['pihak_pertama']['nik'] }}</td></tr>
        <tr><td></td><td class="lbl">Alamat</td><td class="col">:</td><td>{{ $c['pihak_pertama']['alamat'] }}</td></tr>
    </table>
    <p class="sebagai">bertindak untuk dan atas namanya sendiri, selanjutnya disebut sebagai PIHAK PERTAMA.</p>

    <table class="id">
        <tr><td class="no">2.</td><td class="lbl">Nama</td><td class="col">:</td><td>{{ $c['pihak_kedua']['nama'] }}</td></tr>
        <tr><td></td><td class="lbl">NIP</td><td class="col">:</td><td>{{ $c['pihak_kedua']['nip'] }}</td></tr>
        <tr><td></td><td class="lbl">Jabatan</td><td class="col">:</td><td>{{ $c['pihak_kedua']['jabatan'] }}</td></tr>
        <tr><td></td><td class="lbl">Unit Kerja</td><td class="col">:</td><td>{{ $c['pihak_kedua']['unit_kerja'] }}</td></tr>
        <tr><td></td><td class="lbl">Alamat Unit Kerja</td><td class="col">:</td><td>{{ $c['pihak_kedua']['alamat_unit_kerja'] }}</td></tr>
    </table>
    <p class="sebagai">bertindak untuk dan atas nama {{ $c['pihak_kedua']['unit_kerja'] }}, selanjutnya disebut sebagai PIHAK KEDUA.</p>

    <p class="teks">Dengan ini menyatakan:</p>
    <table class="poin">
        @foreach($c['poin'] as $i => $teks)
            <tr><td class="no">{{ $i + 1 }}.</td><td>{{ $teks }}</td></tr>
        @endforeach
    </table>

    <p class="penutup">Demikian Berita Acara ini dibuat dengan sebenarnya rangkap 2 (dua) dan menjadi sah berlaku setelah ditandatangani oleh KEDUA BELAH PIHAK.</p>

    <table class="ttd">
        <tr><td>PIHAK KEDUA,</td><td>PIHAK PERTAMA,</td></tr>
        <tr><td class="ruang"></td><td class="ruang"></td></tr>
        <tr><td>{{ $c['pihak_kedua']['nama'] }}</td><td>{{ $c['pihak_pertama']['nama'] }}</td></tr>
    </table>
</body>
</html>