<?php
namespace App\Services;
use App\Models\DaftarTranslok;
use App\Models\SubKegiatan;
use App\Support\TerbilangAngka;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
class DaftarTranslokService
{
    public function daftar(SubKegiatan $sub): DaftarTranslok
    {
        return DaftarTranslok::firstOrNew(['sub_kegiatan_id'=>$sub->id], ['kegiatan_id'=>$sub->kegiatan_id]);
    }
    /**
     * Daftar Translok hanya menampilkan kecamatan pada kolom tujuan,
     * bukan rincian desa/kelurahan yang tersimpan pada data kwitansi.
     */
    private function extractKecamatan(?string $destination): string
    {
        $destination = trim((string) $destination);
        if ($destination === '') {
            return '';
        }

        if (preg_match('/\b(?:Kecamatan|Kec\.?)\s*[:.]?\s*([^,;\r\n]+)/iu', $destination, $match)) {
            return trim(preg_replace('/\s+/u', ' ', $match[1]));
        }

        // Jika sumber memang hanya berisi nama kecamatan tanpa prefiks,
        // pertahankan nilainya; jangan menampilkan alamat desa secara utuh.
        if (! preg_match('/\b(?:Desa|Kelurahan)\b/iu', $destination)) {
            return $destination;
        }

        return '';
    }

    public function content(SubKegiatan $sub, DaftarTranslok $daftar, ?string $bulan=null): array
    {
        $q = DB::table('data_excel_kwitansi as d')
            ->join('administrasi_kwitansi as a','a.id','=','d.administrasi_kwitansi_id')
            ->leftJoin('penugasan as p','p.id','=','d.penugasan_id')
            ->leftJoin('petugas as pt','pt.id','=','p.petugas_id')
            ->where('a.kegiatan_id',$sub->kegiatan_id)
            ->where('a.sub_kegiatan_id',$sub->id)
            ->where('d.status_matching','cocok');
        if ($bulan) { $q->whereBetween('d.tanggal',[Carbon::parse($bulan.'-01')->startOfMonth()->toDateString(),Carbon::parse($bulan.'-01')->endOfMonth()->toDateString()]); }
        $rows = $q->select(['d.id','d.tanggal','d.data_administrasi','p.role','pt.nama_lengkap','pt.nomor_rekening_bsi'])
            ->orderBy('d.tanggal')->orderBy('pt.nama_lengkap')->get()->map(function($r) {
                $x = is_array($r->data_administrasi) ? $r->data_administrasi : (json_decode($r->data_administrasi ?? '[]',true) ?: []);
                $asal = (float)($x['berangkat'] ?? 0);
                $tujuan = (isset($x['pulang']) && $x['pulang'] !== '')
                    ? (float) $x['pulang']
                    : max(0, (float) ($x['jumlah_nominal'] ?? 0) - $asal);
                return (object)[
                    'nama'=>$x['nama_pelaksana_perjalanan_dinas'] ?? $r->nama_lengkap ?? '',
                    'jabatan'=>$r->role ?? '', 'tanggal'=>$r->tanggal ? Carbon::parse($r->tanggal)->locale('id')->translatedFormat('d F Y') : ($x['tanggal_tugas'] ?? ''),
                    'asal'=>$x['asal_penugasan'] ?? '', 'tujuan'=>$this->extractKecamatan($x['daerah_tujuan_perjalanan_dinas'] ?? ''),
                    'lama'=>$x['lama_perjalanan'] ?? '', 'transport_asal'=>$asal, 'transport_tujuan'=>$tujuan,
                    'jumlah'=>(float)($x['jumlah_nominal'] ?? ($asal+$tujuan)), 'rekening'=>$r->nomor_rekening_bsi ?? '',
                ];
            })->all();
        $sumAsal = collect($rows)->sum('transport_asal'); $sumTujuan = collect($rows)->sum('transport_tujuan');
        $bruto = collect($rows)->sum('jumlah'); $pph = (float)($daftar->pph21 ?? 0); $bersih=max(0,$bruto-$pph);
        $tanggal=($daftar->tanggal_dokumen ?? now())->copy()->locale('id');
        return [
            'judul'=>$daftar->nama_daftar ?: ('Rekapitulasi Transport Lokal '.$sub->nama_sub_kegiatan),
            'satker'=>config('anggaran.satker'),'tahun'=>$daftar->tahun_anggaran ?? $sub->tanggal_mulai?->format('Y') ?? now()->year,
            'program'=>$daftar->program,'aktivitas'=>$daftar->aktivitas,'kro'=>$daftar->kro,'ro'=>$daftar->ro,
            'komponen'=>$daftar->komponen,'sub_komponen'=>$daftar->sub_komponen,'akun'=>$daftar->akun ?: 'Belanja Honor Output Kegiatan (521213)',
            'uraian'=>$daftar->uraian ?: $sub->nama_sub_kegiatan,'keterangan'=>$daftar->keterangan,
            'jumlah'=>count($rows),'bruto'=>$bruto,'pph21'=>$pph,'bersih'=>$bersih,'sum_asal'=>$sumAsal,'sum_tujuan'=>$sumTujuan,
            'terbilang'=>mb_convert_case(TerbilangAngka::kata((int)round($bersih)),MB_CASE_TITLE,'UTF-8').' Rupiah',
            'rincian'=>$rows,'kota'=>$daftar->kota ?: 'Indralaya','tanggal_dokumen'=>$tanggal->translatedFormat('F Y'),
            'bulan_lunas'=>$daftar->bulan_lunas ?: $tanggal->translatedFormat('F Y'),
            'ppk'=>['nama'=>$daftar->ppk_nama,'nip'=>$daftar->ppk_nip],
            'bendahara'=>['nama'=>$daftar->bendahara_nama,'nip'=>$daftar->bendahara_nip],
            'pembuat'=>['nama'=>$daftar->pembuat_daftar,'nip'=>$daftar->pembuat_daftar_nip],
        ];
    }
}
