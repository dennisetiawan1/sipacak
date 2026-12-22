<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 2cm 2.2cm; }
    body { font-family: "Times New Roman", serif; font-size: 12pt; line-height: 1.4; color: #000; }
    .center { text-align: center; }
    .title { font-weight: bold; text-align: center; margin: 0; }
    .pasal { text-align: center; font-weight: bold; margin: 14px 0 4px; page-break-after: avoid; }
    p { margin: 0 0 6px; text-align: justify; }
    table.pihak { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
    table.pihak td { vertical-align: top; padding: 0 0 6px; text-align: justify; }
    table.ayat { width: 100%; border-collapse: collapse; }
    table.ayat td { vertical-align: top; padding: 0 0 4px; text-align: justify; }
    table.ayat td.no { width: 28px; }
    table.ayat.sub { margin-left: 28px; width: auto; }
    table.ayat.sub td.no { width: 24px; }
    table.ttd { width: 100%; margin-top: 18px; border-collapse: collapse; page-break-inside: avoid; }
    table.ttd td { width: 50%; text-align: center; vertical-align: top; }
    .space { height: 80px; }
    

table.pihak {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    margin: 8px 0;
}

table.pihak td {
    vertical-align: top;
    padding: 0 0 8px;
    line-height: 1.4;
}

table.pihak td.identitas {
    width: 5.2cm;
    text-align: left;
}

table.pihak td.uraian {
    text-align: justify;
    padding-left: 0;
}


</style>
</head>
<body>

<p class="title">PERJANJIAN KERJA</p>
<p class="title">PETUGAS PENDATAAN KEGIATAN {{ mb_strtoupper($c['kegiatan']) }}</p>
<p class="title">{{ $c['kantor'] }}</p>
<p class="title" style="margin-top:8px;">NOMOR: {{ $c['nomor'] }}</p>

<p style="margin-top:14px;">{{ $c['pembuka'] }}</p>




<table class="pihak">
    <tr>
        <td class="identitas">
            1.&nbsp;&nbsp;{{ $c['ppk']['nama'] }}
        </td>
        <td class="uraian">
            :&nbsp;&nbsp;{{ $c['ppk']['jabatan'] }}
            {{ $c['ppk']['unit_kerja'] }},
            alamat {{ $c['ppk']['alamat'] }},
            bertindak untuk dan atas nama
            {{ $c['ppk']['unit_kerja'] }}
            selanjutnya disebut <b>PIHAK PERTAMA</b>.
        </td>
    </tr>
    <tr>
        <td class="identitas">
            2.&nbsp;&nbsp;{{ $c['petugas']['nama'] }}
        </td>
        <td class="uraian">
            :&nbsp;&nbsp;{{ $c['petugas']['pekerjaan'] }},
            beralamat {{ $c['petugas']['alamat'] }},
            bertindak untuk dan atas nama diri sendiri,
            selanjutnya disebut <b>PIHAK KEDUA</b>.
        </td>
    </tr>
</table>


<p>bahwa <b>PIHAK PERTAMA</b> dan <b>PIHAK KEDUA</b> yang secara bersama-sama disebut <b>PARA PIHAK</b>, sepakat untuk mengikatkan diri dalam Perjanjian Kerja Petugas Pendataan {{ $c['kegiatan'] }} di {{ $c['ppk']['unit_kerja'] }} yang selanjutnya disebut Perjanjian, dengan ketentuan-ketentuan sebagai berikut:</p>

<p class="pasal">Pasal 1</p>
<p><b>PIHAK PERTAMA</b> memberikan pekerjaan kepada <b>PIHAK KEDUA</b> dan <b>PIHAK KEDUA</b> menerima pekerjaan dari <b>PIHAK PERTAMA</b> sebagai Petugas Pendataan Lapangan {{ $c['kegiatan'] }}, dengan lingkup pekerjaan yang ditetapkan oleh <b>PIHAK PERTAMA</b>.</p>

<p class="pasal">Pasal 2</p>
<p>Ruang lingkup pekerjaan dalam Perjanjian ini mengacu pada wilayah kerja, Pedoman Pendataan {{ $c['kegiatan'] }}, dan ketentuan-ketentuan yang ditetapkan oleh <b>PIHAK PERTAMA</b>.</p>

<p class="pasal">Pasal 3</p>
<p>Jangka Waktu Perjanjian terhitung sejak Perjanjian ini ditandatangani sampai dengan tanggal {{ $c['berakhir'] }}.</p>

<p class="pasal">Pasal 4</p>
<p><b>PIHAK KEDUA</b> berkewajiban melaksanakan seluruh pekerjaan yang diberikan oleh <b>PIHAK PERTAMA</b> sampai selesai, sesuai ruang lingkup pekerjaan sebagaimana dimaksud dalam Pasal 2.</p>

<p class="pasal">Pasal 5</p>
<table class="ayat">
    <tr>
        <td class="no">(1)</td>
        <td><b>PIHAK KEDUA</b> berhak untuk mendapatkan honorarium Pendataan Lapangan dari <b>PIHAK PERTAMA</b>, dimana</td>
    </tr>
</table>
<table class="ayat sub">
    @foreach($c['items'] as $i => $item)
    <tr>
        <td class="no">{{ chr(97 + $i) }}.</td>
        <td>{{ $item['label'] }} sebesar {{ $item['rp'] }} ({{ $item['rp_kata'] }}). <b>PIHAK KEDUA</b> mendapatkan beban tugas sebanyak {{ $item['volume'] }} ({{ $item['volume_kata'] }}) {{ $item['satuan'] }}.</td>
    </tr>
    @endforeach
    <tr>
        <td class="no">{{ chr(97 + count($c['items'])) }}.</td>
        <td>Honorarium ini untuk pekerjaan sebagaimana dimaksud dalam Pasal 2, termasuk biaya pajak, bea materai, dan jasa pelayanan keuangan.</td>
    </tr>
</table>
<table class="ayat">
    <tr>
        <td class="no">(2)</td>
        <td><b>PIHAK KEDUA</b> tidak diberikan honorarium tambahan apabila melakukan kunjungan di luar jadwal pelaksanaan pekerjaan lapangan.</td>
    </tr>
</table>

<p class="pasal">Pasal 6</p>
<table class="ayat">
    <tr><td class="no">(1)</td><td>Pembayaran honorarium sebagaimana dimaksud dalam Pasal 5 dilakukan setelah <b>PIHAK KEDUA</b> menyelesaikan dan menyerahkan seluruh hasil pekerjaan sebagaimana dimaksud dalam Pasal 2 kepada <b>PIHAK PERTAMA</b>.</td></tr>
    <tr><td class="no">(2)</td><td>Pembayaran sebagaimana dimaksud pada ayat (1) dilakukan oleh <b>PIHAK PERTAMA</b> kepada <b>PIHAK KEDUA</b> sesuai dengan ketentuan peraturan perundang-undangan.</td></tr>
</table>

<p class="pasal">Pasal 7</p>
<p>Penyerahan hasil pekerjaan lapangan sebagaimana dimaksud dalam Pasal 2 dilakukan secara bertahap dan selambat-lambatnya seluruh hasil pekerjaan lapangan diserahkan sesuai jadwal yang tercantum dalam Lampiran, yang dinyatakan dalam Berita Acara Serah Terima Hasil Pekerjaan yang ditandatangani oleh <b>PARA PIHAK</b>, paling lambat pada tanggal {{ $c['berakhir'] }}.</p>

<p class="pasal">Pasal 8</p>
<p><b>PIHAK PERTAMA</b> dapat memutuskan Perjanjian ini secara sepihak sewaktu-waktu dalam hal <b>PIHAK KEDUA</b> tidak dapat melaksanakan kewajibannya sebagaimana dimaksud dalam Pasal 4, dengan menerbitkan Surat Pemutusan Perjanjian Kerja.</p>

<p class="pasal">Pasal 9</p>
<table class="ayat">
    <tr><td class="no">(1)</td><td>Apabila <b>PIHAK KEDUA</b> mengundurkan diri pada saat/setelah pelaksanaan pelatihan atau saat pendataan dengan tidak menyelesaikan pekerjaan yang menjadi tanggung jawabnya, maka wajib membayar ganti rugi kepada <b>PIHAK PERTAMA</b> sebesar {{ $c['ganti_rugi']['angka'] }} ({{ $c['ganti_rugi']['kata'] }})</td></tr>
    <tr><td class="no">(2)</td><td>Dikecualikan tidak membayar ganti rugi sebagaimana dimaksud pada ayat (1) kepada <b>PIHAK PERTAMA</b>, apabila <b>PIHAK KEDUA</b> meninggal dunia, mengundurkan diri karena sakit dengan keterangan rawat inap dengan keterangan pihak yang berwenang, kecelakaan dengan keterangan kepolisian, dan/atau telah diberikan Surat Pemutusan Perjanjian Kerja dari <b>PIHAK PERTAMA</b>.</td></tr>
    <tr><td class="no">(3)</td><td>Dalam hal terjadi peristiwa sebagaimana dimaksud pada ayat (2), <b>PIHAK PERTAMA</b> membayarkan honorarium kepada <b>PIHAK KEDUA</b> secara proporsional sesuai pekerjaan yang telah dilaksanakan.</td></tr>
</table>

<p class="pasal">Pasal 10</p>
<table class="ayat">
    <tr><td class="no">(1)</td><td>Apabila terjadi Keadaan Kahar, yang meliputi bencana alam dan bencana sosial, <b>PIHAK KEDUA</b> memberitahukan kepada <b>PIHAK PERTAMA</b> dalam waktu paling lambat 7 (tujuh) hari sejak mengetahui atas kejadian Keadaan Kahar dengan menyertakan bukti.</td></tr>
    <tr><td class="no">(2)</td><td>Pada saat terjadi Keadaan Kahar, pelaksanaan pekerjaan oleh <b>PIHAK KEDUA</b> dihentikan sementara dan dilanjutkan kembali setelah Keadaan Kahar berakhir, namun apabila akibat Keadaan Kahar tidak memungkinkan dilanjutkan/diselesaikannya pelaksanaan pekerjaan, <b>PIHAK KEDUA</b> berhak menerima honorarium secara proporsional sesuai pekerjaan yang telah dilaksanakan.</td></tr>
</table>

<p class="pasal">Pasal 11</p>
<p>Segala sesuatu yang belum atau tidak cukup diatur dalam Perjanjian ini, dituangkan dalam perjanjian tambahan/<i>addendum</i> dan merupakan bagian tidak terpisahkan dari Perjanjian ini.</p>

<p class="pasal">Pasal 12</p>
<table class="ayat">
    <tr><td class="no">(1)</td><td>Segala perselisihan atau perbedaan pendapat yang timbul sebagai akibat adanya Perjanjian ini akan diselesaikan secara musyawarah untuk mufakat.</td></tr>
    <tr><td class="no">(2)</td><td>Apabila perselisihan tidak dapat diselesaikan sebagaimana dimaksud pada ayat (1), <b>PARA PIHAK</b> sepakat menyelesaikan perselisihan dengan memilih kedudukan/domisili hukum di Panitera Pengadilan Negeri Kabupaten Ogan Ilir.</td></tr>
</table>

<p style="margin-top:10px;">Demikian Perjanjian ini dibuat dan ditandatangani oleh <b>PARA PIHAK</b> dalam 2 (dua) rangkap asli bermaterai cukup, tanpa paksaan dari <b>PIHAK</b> manapun dan untuk dilaksanakan oleh <b>PARA PIHAK</b>.</p>

<table class="ttd">
    <tr>
        <td><b>PIHAK KEDUA</b>,</td>
        <td><b>PIHAK PERTAMA</b>,</td>
    </tr>
    <tr><td class="space"></td><td class="space"></td></tr>
    <tr>
        <td>{{ $c['petugas']['nama'] }}</td>
        <td>{{ $c['ppk']['nama'] }}</td>
    </tr>
</table>

</body>
</html>