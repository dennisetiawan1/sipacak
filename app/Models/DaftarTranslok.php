<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DaftarTranslok extends Model
{
    protected $table = 'daftar_translok';
    protected $fillable = ['kegiatan_id','sub_kegiatan_id','nama_daftar','tahun_anggaran','program','aktivitas','kro','ro','komponen','sub_komponen','akun','uraian','keterangan','pph21','kota','tanggal_dokumen','bulan_lunas','ppk_nama','ppk_nip','bendahara_nama','bendahara_nip','pembuat_daftar','pembuat_daftar_nip'];
    protected $casts = ['tahun_anggaran'=>'integer','pph21'=>'float','tanggal_dokumen'=>'date'];
}
