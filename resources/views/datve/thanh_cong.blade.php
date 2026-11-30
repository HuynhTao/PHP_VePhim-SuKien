@extends('layouts.app')
@section('title', 'Đặt vé thành công')
@push('styles')<link rel="stylesheet" href="{{ asset('css/m4.css') }}"><link rel="stylesheet" href="{{ asset('css/m4-plus.css') }}">@endpush
@section('content')
<section class="dv-page" style="max-width:760px;margin:auto">
@php($gd = $don->thanhToans->first())
<div style="text-align:center"><div class="dv-ok">✓</div><h1>Đặt vé thành công!</h1>
<p class="muted">Mã đơn <strong>{{ $don->ma_don_hang }}</strong> · {{ $phuongThuc[$gd?->nha_cung_cap] ?? 'Đã thanh toán' }} @if($gd?->ma_giao_dich)· Mã GD: <code>{{ $gd->ma_giao_dich }}</code>@endif · Tổng <strong>{{ number_format($don->tong_tien, 0, ',', '.') }}đ</strong></p>
<p class="muted no-print" style="font-size:13px">Đưa mã QR trên vé cho nhân viên soát vé khi đến rạp.</p></div>
@foreach($don->ves as $ve)
@php($g = $ve->gheTheoSuat)
<div class="dv-ticket2">
@include('datve._poster', ['content' => $g->suat->noiDung, 'small' => true])
<div class="dv-ticket2-body">
<span class="eyebrow">VÉ ĐIỆN TỬ</span>
<h3>{{ $g->suat->noiDung->tieu_de }}</h3>
<p style="margin:0 0 4px">📍 {{ $g->suat->phongChieu->diaDiem->ten_dia_diem }} · {{ $g->suat->phongChieu->ten_phong }}</p>
<p style="margin:0 0 12px">🕒 {{ $g->suat->bat_dau_luc->format('H:i d/m/Y') }}</p>
<div class="dv-barcode"></div><small class="muted">{{ $ve->ma_ve }}</small>
</div>
<div class="dv-ticket2-stub"><small>GHẾ</small><strong class="dv-seatbig">{{ $g->gheNgoi->hang_ghe }}{{ $g->gheNgoi->so_ghe }}</strong><small>{{ number_format($ve->gia_ban, 0, ',', '.') }}đ</small>
<img class="dv-qr" src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&margin=0&data={{ urlencode($ve->ma_ve) }}" alt="Mã QR của vé {{ $ve->ma_ve }}" width="96" height="96" loading="lazy" onerror="this.style.display='none'">
</div>
</div>
@endforeach
<div class="dv-success-actions no-print">
    <button type="button" class="btn" onclick="window.print()">🖨 In vé / Lưu PDF</button>
    <a class="btn btn-outline" href="{{ route('orders.show', $don) }}">Xem chi tiết đơn &amp; vé</a>
    <a class="btn btn-outline" href="{{ route('datve.index') }}">Đặt thêm vé</a>
    <a class="btn btn-outline" href="{{ route('home') }}">Về trang chủ</a>
</div>
</section>
@endsection
