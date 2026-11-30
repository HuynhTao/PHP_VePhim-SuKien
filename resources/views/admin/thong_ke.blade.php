@extends('layouts.app')
@section('title', 'Thống kê đặt vé')
@push('styles')<link rel="stylesheet" href="{{ asset('css/m4.css') }}"><link rel="stylesheet" href="{{ asset('css/m4-plus.css') }}">@endpush
@section('content')
<section class="admin-page">
@include('admin.m3-nav')
<div class="section-heading"><div><span class="eyebrow">BÁO CÁO &amp; THỐNG KÊ · MODULE 4 &amp; 5</span><h1>Thống kê đặt vé</h1><p class="muted">Số liệu cập nhật khi tải trang · Chỉ tính các đơn đã thanh toán</p></div><a class="btn btn-outline" href="{{ route('admin.suat.index') }}">Quản lý suất chiếu</a></div>

<div class="tk-cards">
    <div class="tk-card"><small>Doanh thu</small><strong>{{ number_format($tong['doanh_thu'], 0, ',', '.') }}đ</strong><em>{{ $tong['so_don'] }} đơn đã thanh toán</em></div>
    <div class="tk-card"><small>Vé đã bán</small><strong>{{ number_format($tong['ve_ban'], 0, ',', '.') }}</strong><em>Vé còn hiệu lực / đã dùng</em></div>
    <div class="tk-card"><small>Khách hàng</small><strong>{{ number_format($tong['khach'], 0, ',', '.') }}</strong><em>Tài khoản vai trò User</em></div>
    <div class="tk-card"><small>Đang giữ ghế</small><strong>{{ $tong['dang_giu'] }}</strong><em>Đơn chờ thanh toán còn hạn</em></div>
</div>

<div class="tk-grid">
    <div class="tk-panel">
        <h2>Doanh thu 7 ngày gần nhất</h2>
        <div class="tk-chart">
            @foreach($bieuDo as $c)
            <div class="tk-col">
                <span>{{ $c['doanh_thu'] > 0 ? number_format($c['doanh_thu'] / 1000, 0, ',', '.').'k' : '' }}</span>
                <div class="tk-barwrap"><div class="tk-bar" style="height: {{ round($c['doanh_thu'] / $maxDoanhThu * 100) }}%" title="{{ $c['nhan'] }}: {{ number_format($c['doanh_thu'], 0, ',', '.') }}đ · {{ $c['so_don'] }} đơn"></div></div>
                <small>{{ $c['nhan'] }}</small>
            </div>
            @endforeach
        </div>
    </div>
    <div class="tk-panel">
        <h2>Phương thức thanh toán</h2>
        @forelse($phuongThuc as $p)
        <div class="tk-row"><span>{{ $tenPhuongThuc[$p->nha_cung_cap] ?? ucfirst($p->nha_cung_cap) }}</span><strong>{{ $p->so_giao_dich }} giao dịch · {{ number_format($p->tong, 0, ',', '.') }}đ</strong><div class="tk-track"><i class="warm" style="width: {{ round($p->so_giao_dich / $tongGiaoDich * 100) }}%"></i></div></div>
        @empty
        <p class="tk-empty">Chưa có giao dịch nào.</p>
        @endforelse
    </div>
</div>

<div class="tk-grid">
    <div class="tk-panel">
        <h2>Top phim / sự kiện bán chạy</h2>
        @forelse($topPhim as $i => $p)
        <div class="tk-row"><span>{{ $i + 1 }}. {{ $p->tieu_de }} <small class="muted">({{ $p->loai_noi_dung === 'phim' ? 'Phim' : 'Sự kiện' }})</small></span><strong>{{ $p->so_ve }} vé · {{ number_format($p->doanh_thu, 0, ',', '.') }}đ</strong><div class="tk-track"><i style="width: {{ round($p->so_ve / $maxVe * 100) }}%"></i></div></div>
        @empty
        <p class="tk-empty">Chưa có vé nào được bán.</p>
        @endforelse
    </div>
    <div class="tk-panel">
        <h2>Độ lấp đầy suất sắp chiếu</h2>
        @forelse($suatSapToi as $s)
        @php($tyLe = $s->ghe_theo_suats_count > 0 ? round($s->ghe_ban_count / $s->ghe_theo_suats_count * 100) : 0)
        <div class="tk-row"><span>{{ $s->noiDung->tieu_de }} <small class="muted">· {{ $s->bat_dau_luc->format('d/m H:i') }} · {{ $s->phongChieu->ten_phong }}</small></span><strong>{{ $tyLe }}%</strong><div class="tk-track"><i @class(['warm' => $tyLe >= 70]) style="width: {{ $tyLe }}%"></i></div></div>
        @empty
        <p class="tk-empty">Chưa có suất sắp chiếu.</p>
        @endforelse
    </div>
</div>

<div class="tk-panel">
    <h2>Đơn hàng gần đây</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Số vé</th><th>Tổng tiền</th><th>Trạng thái</th><th>Thời gian</th></tr></thead>
        <tbody>
        @forelse($donGanDay as $d)
        <tr>
            <td><a href="{{ route('admin.orders.show', $d) }}"><strong>{{ $d->ma_don_hang }}</strong></a></td>
            <td>{{ $d->nguoiDung?->ho_ten ?? '—' }}</td>
            <td>{{ $d->ves_count ?: $d->ghe_dang_giu_count }}</td>
            <td>{{ number_format($d->tong_tien, 0, ',', '.') }}đ</td>
            <td><span @class(['tk-status', 'ok' => $d->trang_thai === 'da_thanh_toan', 'wait' => $d->trang_thai === 'cho_thanh_toan', 'off' => in_array($d->trang_thai, ['da_huy', 'het_han'], true)])>{{ ['cho_thanh_toan' => 'Chờ thanh toán', 'da_thanh_toan' => 'Đã thanh toán', 'da_huy' => 'Đã hủy', 'het_han' => 'Hết hạn'][$d->trang_thai] ?? $d->trang_thai }}</span></td>
            <td>{{ $d->dat_luc?->format('d/m/Y H:i') }}</td>
        </tr>
        @empty
        <tr><td colspan="6" class="empty-state">Chưa có đơn hàng.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
</section>
@endsection
