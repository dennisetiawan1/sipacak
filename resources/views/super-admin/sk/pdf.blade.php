<!doctype html>
<html lang="id"><head><meta charset="utf-8"><style>
@page{margin:2.3cm 2.5cm 2.2cm 3cm;@bottom-center{content:counter(page);font-family:"Times New Roman";font-size:10pt}}
body{font-family:"Times New Roman",serif;font-size:11pt;line-height:1.22;color:#111}
.logo{text-align:center;margin-bottom:4px}.logo img{height:66px}.instansi{text-align:center;font-weight:bold;font-style:italic;font-size:10pt;margin:0 0 22px}
.heading{text-align:center;margin-bottom:22px}.heading .keputusan{font-size:11pt}.heading .tentang{margin:18px 0 14px}.heading .nama-kegiatan{font-weight:bold;text-transform:uppercase}
.kepala{text-align:center;font-weight:bold;margin:26px 0 24px}
.section{width:100%;border-collapse:collapse;margin-bottom:12px}.section td{vertical-align:top;padding:0 3px 8px}.section .label{width:100px;white-space:nowrap}.section .colon{width:18px}.section p{margin:0 0 7px;text-align:justify}
.law-list{margin:0;padding-left:22px}.law-list li{padding-left:8px;margin-bottom:8px;text-align:justify}
.mutuskan{text-align:center;font-weight:bold;margin:20px 0}
.diktum{width:100%;border-collapse:collapse;margin:8px 0}.diktum td{vertical-align:top;padding:0 4px 12px}.diktum .label{width:90px;white-space:nowrap;font-weight:bold}.diktum .colon{width:14px}.diktum p{text-align:justify;margin:0}
.signature{width:100%;margin-top:34px}.signature td{width:50%}.sign-right{width:50%;margin-left:50%;text-align:center}.sign-right .space{height:70px}.sign-right strong{text-decoration:underline}
.attachment{page-break-before:always}.attachment-head{text-align:left;font-size:10pt;line-height:1.25;margin:0 0 26px 48%}.attachment-head strong{font-weight:bold}.attachment-table{width:100%;border-collapse:collapse;font-size:10pt}.attachment-table th,.attachment-table td{border:1px solid #222;padding:6px 5px;vertical-align:top}.attachment-table thead{display:table-header-group}.attachment-table tr{page-break-inside:avoid}.attachment-table th{text-align:center;font-weight:bold}.attachment-table td.center{text-align:center}.attachment-sign{text-align:center;margin:50px 0 0 50%;width:50%;font-size:10pt}.attachment-sign .space{height:60px}.small{font-size:9pt}
</style></head><body>
<div class="logo">@if($logo)<img src="{{ $logo }}">@endif</div>
<div class="instansi">BADAN PUSAT STATISTIK KABUPATEN OGAN ILIR</div>
<div class="heading">
 <div class="keputusan">KEPUTUSAN KEPALA BADAN PUSAT STATISTIK KABUPATEN OGAN ILIR<br>NOMOR {{ $sk->nomor_sk }} TAHUN {{ $sk->tahun_sk }}</div>
 <div class="tentang">TENTANG</div>
 <div class="nama-kegiatan">{{ $sk->nama_kegiatan }}<br>BADAN PUSAT STATISTIK KABUPATEN OGAN ILIR TAHUN ANGGARAN {{ $sk->tahun_anggaran }}</div>
</div>
<div class="kepala">KEPALA BADAN PUSAT STATISTIK KABUPATEN OGAN ILIR</div>
<table class="section"><tr><td class="label">Menimbang</td><td class="colon">:</td><td><p>{{ $sk->menimbang }}</p></td></tr></table>
<table class="section"><tr><td class="label">Mengingat</td><td class="colon">:</td><td><ol class="law-list">@foreach($sk->dasar_hukum ?? [] as $law)<li>{{ $law }}</li>@endforeach</ol></td></tr></table>
@if($sk->nomor_dipa || $sk->tahun_dipa || $sk->tanggal_pengesahan_dipa)
<table class="section"><tr><td class="label">Memperhatikan</td><td class="colon">:</td><td><p>Surat Pengesahan Daftar Isian Pelaksanaan Anggaran (DIPA) Badan Pusat Statistik Kabupaten Ogan Ilir Tahun Anggaran {{ $sk->tahun_dipa ?: $sk->tahun_anggaran }} Nomor {{ $sk->nomor_dipa ?: '—' }}@if($sk->tanggal_pengesahan_dipa) tanggal {{ $sk->tanggal_pengesahan_dipa->translatedFormat('d F Y') }}@endif;</p></td></tr></table>
@endif
<div class="mutuskan">MEMUTUSKAN:</div>
<table class="section"><tr><td class="label">Menetapkan</td><td class="colon">:</td><td><p>{{ $sk->menetapkan }}</p></td></tr></table>
@php($labels=['KESATU','KEDUA','KETIGA','KEEMPAT','KELIMA','KEENAM','KETUJUH','KEDELAPAN','KESEMBILAN','KESEPULUH'])
@foreach($sk->diktum ?? [] as $i=>$d)
<table class="diktum"><tr><td class="label">{{ $labels[$i] ?? 'KE-'.($i+1) }}</td><td class="colon">:</td><td><p>{{ $d }}</p></td></tr></table>
@endforeach
@if($sk->pembiayaan)<p style="text-align:justify">{{ $sk->pembiayaan }}</p>@endif
@if($sk->honor !== null)<p style="text-align:justify">Honor petugas sebesar Rp {{ number_format((float)$sk->honor,0,',','.') }}@if($sk->satuan_honor) untuk {{ $sk->satuan_honor }}@endif.</p>@endif
@if($sk->tanggal_mulai_berlaku)<p>Keputusan ini mulai berlaku pada tanggal {{ $sk->tanggal_mulai_berlaku->translatedFormat('d F Y') }}.</p>@endif
<div class="sign-right">Ditetapkan di {{ $sk->tempat_penetapan }}<br>pada tanggal {{ $sk->tanggal_penetapan?->translatedFormat('d F Y') }}<br><br>KEPALA BADAN PUSAT STATISTIK<br>KABUPATEN OGAN ILIR,<div class="space"></div><strong>{{ $sk->nama_kepala_bps }}</strong></div>

<div class="attachment">
<div class="attachment-head"><strong>LAMPIRAN</strong><br>KEPUTUSAN KEPALA BADAN PUSAT STATISTIK<br>KABUPATEN OGAN ILIR<br>NOMOR {{ $sk->nomor_sk }} TAHUN {{ $sk->tahun_sk }}<br>TENTANG<br>{{ strtoupper($sk->nama_kegiatan) }}<br>BADAN PUSAT STATISTIK KABUPATEN OGAN ILIR<br>TAHUN ANGGARAN {{ $sk->tahun_anggaran }}</div>
@php
    $lampiranPetugas = $sk->petugasLampiran;
    $periodeUnik = $lampiranPetugas->map(fn ($person) => trim((string) $person->periode_kegiatan))->unique()->values();
    $gabungPeriode = $periodeUnik->count() === 1 && $lampiranPetugas->count() > 1;
@endphp
<table class="attachment-table"><thead><tr><th style="width:7%">NO</th><th style="width:30%">NAMA/JABATAN</th><th style="width:22%">NIP/GOLONGAN</th><th style="width:21%">DITETAPKAN SEBAGAI</th><th style="width:20%">PERIODE KEGIATAN</th></tr><tr><th>(1)</th><th>(2)</th><th>(3)</th><th>(4)</th><th>(5)</th></tr></thead><tbody>
@foreach($lampiranPetugas as $i=>$person)<tr><td class="center">{{ $i+1 }}.</td><td>{{ $person->nama }}</td><td>{{ $person->nip_golongan ?: 'Mitra' }}</td><td>{{ $person->ditetapkan_sebagai }}</td>@if($gabungPeriode) @if($i === 0)<td rowspan="{{ $lampiranPetugas->count() }}" style="vertical-align:middle">{{ $periodeUnik->first() }}</td>@endif @else<td>{{ $person->periode_kegiatan }}</td>@endif</tr>@endforeach
</tbody></table>
<div class="attachment-sign">KEPALA BADAN PUSAT STATISTIK<br>KABUPATEN OGAN ILIR,<div class="space"></div><strong>{{ $sk->nama_kepala_bps }}</strong></div>
</div>
</body></html>
