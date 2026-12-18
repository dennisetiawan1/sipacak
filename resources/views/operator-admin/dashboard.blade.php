@extends('layouts.app')
@section('title', 'Dashboard Operator Admin · SIPACAK')
@section('content')
<div class="oa-page">
    <div class="oa-heading">
        <div>
            <div class="oa-kicker">SIPACAK · OPERATOR ADMIN</div>
            <h2>Dashboard Pemeriksaan LPD</h2>
            <p>Periksa ketersediaan dan isi Laporan Perjalanan Dinas dari setiap kegiatan dan sub kegiatan.</p>
        </div>
        <span class="oa-role"><i class="bi bi-eye"></i> Akses Read Only</span>
    </div>

    <div class="oa-summary">
        <div class="oa-summary-icon"><i class="bi bi-folder2-open"></i></div>
        <div><span>Total dokumen LPD tersedia</span><strong>{{ number_format($totalLpd, 0, ",", ".") }}</strong></div>
    </div>

    @forelse($kegiatan as $item)
        <section class="oa-activity">
            <div class="oa-activity-head">
                <div>
                    <span class="oa-meta">KEGIATAN · {{ $item->nomor_kegiatan ?: '—' }}</span>
                    <h3>{{ $item->nama_kegiatan }}</h3>
                    <div class="oa-details">
                        <span class="oa-status {{ $item->status === 'aktif' ? 'active' : 'inactive' }}">{{ ucfirst($item->status) }}</span>
                        <span><i class="bi bi-calendar3"></i> {{ $item->tanggal_mulai?->format('d/m/Y') }} – {{ $item->tanggal_selesai?->format('d/m/Y') }}</span>
                    </div>
                </div>
                <a class="btn btn-outline-primary" href="{{ route('operator-admin.lpd.index', $item) }}"><i class="bi bi-eye me-1"></i> Periksa LPD Kegiatan</a>
            </div>

            @if($item->subKegiatan->isNotEmpty())
                <div class="oa-sub-list">
                    <div class="oa-sub-title">Sub Kegiatan</div>
                    @foreach($item->subKegiatan as $sub)
                        <div class="oa-sub-row">
                            <div>
                                <strong>{{ $sub->nama_sub_kegiatan }}</strong>
                                <div class="oa-sub-meta">
                                    <span class="oa-status {{ $sub->status === 'aktif' ? 'active' : 'inactive' }}">{{ ucfirst($sub->status) }}</span>
                                    <span>{{ $sub->tanggal_mulai?->format('d/m/Y') ?: '—' }} – {{ $sub->tanggal_selesai?->format('d/m/Y') ?: '—' }}</span>
                                </div>
                            </div>
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('operator-admin.lpd.index', ['kegiatan' => $item->id, 'sub_kegiatan_id' => $sub->id]) }}"><i class="bi bi-eye me-1"></i> Periksa LPD</a>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="oa-no-sub">Kegiatan ini tidak memiliki sub kegiatan.</div>
            @endif
        </section>
    @empty
        <div class="oa-empty"><i class="bi bi-inbox"></i><strong>Belum ada kegiatan dengan output LPD.</strong><span>Daftar akan muncul setelah kegiatan dengan tujuan akhir LPD tersedia.</span></div>
    @endforelse
</div>
<style>
.oa-page{max-width:1180px;margin:0 auto}.oa-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:10px 0 22px}.oa-kicker{font-size:.72rem;font-weight:800;letter-spacing:.12em;color:#d97706}.oa-heading h2{font-weight:800;margin:5px 0}.oa-heading p{color:#64748b;margin:0}.oa-role{white-space:nowrap;background:#fff7ed;color:#9a3412;border:1px solid #fed7aa;border-radius:999px;padding:9px 14px;font-weight:700;font-size:.82rem}.oa-summary{display:flex;align-items:center;gap:14px;background:#fff;border:1px solid #e8edf3;border-radius:16px;padding:16px 20px;margin-bottom:18px}.oa-summary-icon{width:44px;height:44px;border-radius:13px;background:#fff1df;color:#c66b12;display:grid;place-items:center;font-size:1.3rem}.oa-summary span{display:block;color:#64748b;font-size:.82rem}.oa-summary strong{font-size:1.45rem}.oa-activity{background:#fff;border:1px solid #e5eaf0;border-radius:18px;margin-bottom:16px;overflow:hidden;box-shadow:0 5px 18px #0f172a08}.oa-activity-head{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:20px}.oa-meta,.oa-sub-title{font-size:.7rem;font-weight:800;letter-spacing:.09em;color:#8a96a6}.oa-activity h3{font-size:1.08rem;font-weight:800;margin:5px 0 9px}.oa-details,.oa-sub-meta{display:flex;flex-wrap:wrap;align-items:center;gap:12px;color:#64748b;font-size:.82rem}.oa-status{display:inline-flex;border-radius:999px;padding:3px 9px;font-size:.72rem;font-weight:700}.oa-status.active{background:#dcfce7;color:#166534}.oa-status.inactive{background:#f1f5f9;color:#475569}.oa-sub-list{border-top:1px solid #edf0f4;padding:14px 20px}.oa-sub-title{margin-bottom:8px}.oa-sub-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 0;border-top:1px solid #f1f3f6}.oa-sub-row strong{font-size:.9rem}.oa-no-sub{padding:12px 20px;border-top:1px solid #edf0f4;color:#94a3b8;font-size:.84rem}.oa-empty{background:#fff;border:1px dashed #cbd5e1;border-radius:16px;padding:45px 20px;text-align:center;color:#64748b;display:grid;justify-items:center;gap:8px}.oa-empty i{font-size:2rem}.oa-empty strong{color:#334155}@media(max-width:650px){.oa-heading,.oa-activity-head{align-items:flex-start;flex-direction:column}.oa-activity-head>.btn{width:100%}.oa-sub-row{align-items:flex-start;flex-direction:column}.oa-sub-row .btn{width:100%}.oa-role{white-space:normal}}
</style>
@endsection
