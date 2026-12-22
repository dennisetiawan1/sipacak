@extends('layouts.app')
@section('title', ($sk ? 'Edit' : 'Buat').' SK · Periode '.$periode->tahun)
@section('content')
<div class="sa-page sa-sk-form-page">
    <a class="sa-sk-back" href="{{ route('super-admin.periode.sk.index',$periode) }}"><i class="bi bi-arrow-left me-2"></i>Kembali ke daftar SK</a>
    <header class="sa-sk-heading"><span class="sa-eyebrow">ADMINISTRASI PERIODE {{ $periode->tahun }}</span><h1>{{ $sk ? 'Edit' : 'Buat' }} Materi SK</h1><p>Isi bagian konsiderans Mengingat, Dasar Hukum, dan diktum. Data administratif lainnya dikelola melalui akun Admin.</p></header>
    @if($errors->any())<div class="alert alert-danger"><strong>Periksa kembali isian berikut.</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ $sk ? route('super-admin.periode.sk.update',[$periode,$sk]) : route('super-admin.periode.sk.store',$periode) }}" class="sa-sk-form">@csrf @if($sk) @method('PUT') @endif
        <section class="sa-sk-section"><div class="sa-sk-section-heading"><span class="sa-sk-step">01</span><div><h2>Mengingat</h2><p>Masukkan uraian konsiderans Mengingat.</p></div></div><label for="menimbang" class="form-label">Mengingat <span>*</span></label><textarea id="menimbang" name="menimbang" rows="5" class="form-control" required placeholder="Masukkan uraian Mengingat...">{{ old('menimbang',$sk?->menimbang) }}</textarea></section>
        <section class="sa-sk-section"><div class="sa-sk-section-heading"><span class="sa-sk-step">02</span><div><h2>Dasar Hukum</h2><p>Tambahkan setiap dasar hukum pada kolom tersendiri.</p></div><button type="button" class="btn btn-outline-primary sa-sk-add" id="add-law"><i class="bi bi-plus-lg me-1"></i>Tambah dasar hukum</button></div><div id="laws" class="sa-sk-repeat-list">@foreach(old('dasar_hukum',$sk?->dasar_hukum ?? ['']) as $law)<div class="sa-sk-repeat-row law-row"><span class="sa-sk-row-number law-number">{{ $loop->iteration }}</span><div class="sa-sk-row-field"><label class="form-label">Dasar hukum {{ $loop->iteration }}</label><textarea name="dasar_hukum[]" rows="3" class="form-control" placeholder="Tuliskan dasar hukum...">{{ $law }}</textarea></div><button type="button" class="btn btn-outline-danger sa-sk-remove remove-law" aria-label="Hapus dasar hukum"><i class="bi bi-trash"></i></button></div>@endforeach</div></section>
        <section class="sa-sk-section"><div class="sa-sk-section-heading"><span class="sa-sk-step">03</span><div><h2>Isi Diktum</h2><p>Masukkan isi setiap diktum secara berurutan.</p></div><button type="button" class="btn btn-outline-primary sa-sk-add" id="add-diktum"><i class="bi bi-plus-lg me-1"></i>Tambah diktum</button></div><div id="dictums" class="sa-sk-repeat-list">@php($diktumLabels=['KESATU','KEDUA','KETIGA','KEEMPAT','KELIMA','KEENAM','KETUJUH','KEDELAPAN','KESEMBILAN','KESEPULUH']) @foreach(old('diktum',$sk?->diktum ?? ['']) as $d)<div class="sa-sk-repeat-row diktum-row"><span class="sa-sk-row-number diktum-number">{{ $diktumLabels[$loop->index] ?? 'KE-'.$loop->iteration }}</span><div class="sa-sk-row-field"><label class="form-label">Diktum {{ $diktumLabels[$loop->index] ?? $loop->iteration }}</label><textarea name="diktum[]" rows="4" class="form-control" required placeholder="Tuliskan isi diktum...">{{ $d }}</textarea></div><button type="button" class="btn btn-outline-danger sa-sk-remove remove-diktum" aria-label="Hapus diktum"><i class="bi bi-trash"></i></button></div>@endforeach</div></section>
        <div class="sa-sk-actions"><a href="{{ route('super-admin.periode.sk.index',$periode) }}" class="btn btn-outline-secondary">Batal</a><button class="btn btn-warning fw-semibold"><i class="bi bi-save me-1"></i>Simpan Materi SK</button></div>
    </form>
</div>
@endsection
@push('styles')
<style>
/* Form materi SK: compact, aligned, and responsive */
.sa-sk-form-page{width:min(100% - 40px,1120px);max-width:1120px;margin:0 auto;padding:8px 0 36px}
.sa-sk-back{display:inline-flex;align-items:center;gap:4px;color:#895315;text-decoration:none;font-size:.92rem;font-weight:700;margin:0 0 16px;padding:8px 0}
.sa-sk-back:hover{color:#bd7418;text-decoration:underline}
.sa-sk-heading{padding:22px 26px;margin:0 0 18px;background:linear-gradient(115deg,#fff7e9 0%,#fff 78%);border:1px solid #f0e4d2;border-radius:16px}
.sa-sk-heading .sa-eyebrow{display:block;color:#a96316;font-size:.72rem;font-weight:800;letter-spacing:.09em;margin-bottom:7px}
.sa-sk-heading h1{font-size:clamp(1.45rem,2.5vw,1.9rem);line-height:1.2;font-weight:800;letter-spacing:-.035em;color:#252525;margin:0 0 8px}
.sa-sk-heading p{max-width:720px;color:#667085;font-size:.91rem;line-height:1.55;margin:0}
.sa-sk-form{display:grid;gap:14px}
.sa-sk-section{min-width:0;padding:20px 22px;background:#fff;border:1px solid #e8ebef;border-radius:15px;box-shadow:0 3px 12px rgba(16,24,40,.035)}
.sa-sk-section-heading{display:grid;grid-template-columns:38px minmax(0,1fr) auto;align-items:center;gap:12px;margin-bottom:17px}
.sa-sk-section-heading>div{min-width:0}
.sa-sk-section-heading h2{font-size:1.02rem;line-height:1.25;font-weight:800;color:#242424;margin:0 0 4px}
.sa-sk-section-heading p{font-size:.84rem;line-height:1.4;color:#667085;margin:0}
.sa-sk-step{display:grid;place-items:center;width:38px;height:38px;border-radius:11px;background:#fff1dc;color:#a65d0d;font-size:.77rem;font-weight:850}
.sa-sk-form .form-label{display:block;font-size:.82rem;font-weight:750;color:#344054;margin:0 0 7px}
.sa-sk-form .form-label span{color:#d04444}
.sa-sk-form textarea.form-control{display:block;width:100%;min-height:0;padding:11px 13px;line-height:1.55;font-size:.9rem;resize:vertical;border:1px solid #dfe3e8;border-radius:10px;background:#fff;color:#344054;box-shadow:none}
.sa-sk-form textarea.form-control::placeholder{color:#a7adb6;opacity:1}
.sa-sk-form textarea.form-control:focus{border-color:#e5a044;box-shadow:0 0 0 3px rgba(233,138,28,.11);outline:0}
.sa-sk-add{display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:39px;padding:8px 13px;border:1px solid #ead8bf;border-radius:9px;color:#95520d;background:#fff;font-size:.81rem;font-weight:700;white-space:nowrap}
.sa-sk-add:hover{background:#fff8ed;border-color:#dfb77f;color:#854707}
.sa-sk-repeat-list{display:grid;gap:10px}
.sa-sk-repeat-row{display:grid;grid-template-columns:38px minmax(0,1fr) 38px;align-items:start;gap:11px;padding:12px;background:#fbfcfd;border:1px solid #edf0f3;border-radius:11px}
.sa-sk-row-number{display:grid;place-items:center;min-height:36px;padding:5px;border-radius:9px;background:#fff0dc;color:#99580f;font-size:.72rem;font-weight:850;text-align:center;overflow-wrap:anywhere}
.diktum-row .sa-sk-row-number{background:#eaf3ff;color:#245b96;font-size:.67rem}
.sa-sk-row-field{min-width:0}
.sa-sk-row-field .form-label{margin:0 0 6px}
.sa-sk-remove{display:grid;place-items:center;width:38px;height:36px;min-height:36px;padding:0;border-radius:9px}
.sa-sk-actions{display:flex;justify-content:flex-end;align-items:center;gap:9px;padding:2px 0 4px}
.sa-sk-actions .btn{min-width:132px;min-height:40px;border-radius:9px;font-size:.86rem;font-weight:650}
.sa-sk-actions .btn-warning{background:#eda51e;border-color:#eda51e;color:#30220b}
.sa-sk-actions .btn-warning:hover{background:#df9410;border-color:#df9410}
@media(max-width:700px){.sa-sk-form-page{width:calc(100% - 28px);padding-top:4px}.sa-sk-heading{padding:18px 17px;border-radius:13px}.sa-sk-heading p{font-size:.86rem}.sa-sk-section{padding:17px 14px;border-radius:13px}.sa-sk-section-heading{grid-template-columns:36px minmax(0,1fr);gap:10px;margin-bottom:14px}.sa-sk-step{width:36px;height:36px}.sa-sk-section-heading .sa-sk-add{grid-column:2;justify-self:start;margin-top:2px;min-height:36px}.sa-sk-repeat-row{grid-template-columns:32px minmax(0,1fr) 34px;gap:7px;padding:9px}.sa-sk-row-number{min-height:34px;padding:4px;font-size:.68rem}.diktum-row .sa-sk-row-number{font-size:.61rem}.sa-sk-remove{width:34px;height:34px;min-height:34px}.sa-sk-form textarea.form-control{padding:10px 11px;font-size:.87rem}.sa-sk-actions{display:grid;grid-template-columns:1fr;gap:8px}.sa-sk-actions .btn{width:100%;min-height:42px}}
</style>
@endpush
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded',()=>{const laws=document.getElementById('laws'),dictums=document.getElementById('dictums');const labels=['KESATU','KEDUA','KETIGA','KEEMPAT','KELIMA','KEENAM','KETUJUH','KEDELAPAN','KESEMBILAN','KESEPULUH'];function renumber(){laws.querySelectorAll('.law-row').forEach((row,i)=>{row.querySelector('.law-number').textContent=i+1;row.querySelector('.sa-sk-row-field .form-label').textContent='Dasar hukum '+(i+1)});dictums.querySelectorAll('.diktum-row').forEach((row,i)=>{const label=labels[i]||('KE-'+(i+1));row.querySelector('.diktum-number').textContent=label;row.querySelector('.sa-sk-row-field .form-label').textContent='Diktum '+label})}document.getElementById('add-law').addEventListener('click',()=>{const row=document.createElement('div');row.className='sa-sk-repeat-row law-row';row.innerHTML='<span class="sa-sk-row-number law-number"></span><div class="sa-sk-row-field"><label class="form-label"></label><textarea name="dasar_hukum[]" rows="3" class="form-control" placeholder="Tuliskan dasar hukum..."></textarea></div><button type="button" class="btn btn-outline-danger sa-sk-remove remove-law" aria-label="Hapus dasar hukum"><i class="bi bi-trash"></i></button>';laws.append(row);renumber();row.querySelector('textarea').focus()});document.getElementById('add-diktum').addEventListener('click',()=>{const row=document.createElement('div');row.className='sa-sk-repeat-row diktum-row';row.innerHTML='<span class="sa-sk-row-number diktum-number"></span><div class="sa-sk-row-field"><label class="form-label"></label><textarea name="diktum[]" rows="4" class="form-control" required placeholder="Tuliskan isi diktum..."></textarea></div><button type="button" class="btn btn-outline-danger sa-sk-remove remove-diktum" aria-label="Hapus diktum"><i class="bi bi-trash"></i></button>';dictums.append(row);renumber();row.querySelector('textarea').focus()});document.addEventListener('click',event=>{const button=event.target.closest('.remove-law,.remove-diktum');if(!button)return;const row=button.closest('.sa-sk-repeat-row');const parent=row.parentElement;if(parent.children.length===1){row.querySelector('textarea').value='';row.querySelector('textarea').focus();return}row.remove();renumber()});renumber()});
</script>
@endpush
