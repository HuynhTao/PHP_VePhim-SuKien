@extends('layouts.app')
@section('title', 'Thanh toán qua VietQR MBBank')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/m4.css') }}">
<link rel="stylesheet" href="{{ asset('css/m4-plus.css') }}">@endpush
@section('content')
    @php
        $stkMb = \App\Services\DatVeService::MOMO_SO_DIEN_THOAI;
        $tenNganHang = \App\Services\DatVeService::MOMO_NGAN_HANG;
        $chuTkMb = \App\Services\DatVeService::MOMO_CHU_TAI_KHOAN;
        $soTienInt = (int) round($don->tong_tien);
        // QR VietQR MBBank ĐỘNG chính thức từ SePay (tự động điền sẵn số tiền & nội dung mã đơn DV...)
        $sepayQrUrl = "https://qr.sepay.vn/img?acc={$stkMb}&bank=MBBank&amount={$soTienInt}&des=" . urlencode($don->ma_don_hang);
        // QR EMVCo dự phòng nếu mất kết nối tới qr.sepay.vn
        $vietQrEmvco = \App\Services\DatVeService::taoVietQrEmvco($soTienInt, $don->ma_don_hang);
        $vietQrDongUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&ecc=M&margin=8&data=' . urlencode($vietQrEmvco);
    @endphp
    <section class="dv-page">
        <span class="eyebrow">ĐƠN {{ $don->ma_don_hang }}</span>
        <h1>Xác nhận đơn &amp; Đặt vé</h1>
        <div class="dv-layout">
            <div class="dv-panel">
                <div class="dv-sumhead">
                    @include('datve._poster', ['content' => $suat->noiDung, 'small' => true, 'class' => 'dv-poster-sm'])
                    <h3 style="margin:0">{{ $suat->noiDung->tieu_de }}</h3>
                </div>
                <p class="muted">{{ $suat->phongChieu->diaDiem->ten_dia_diem }} · {{ $suat->phongChieu->ten_phong }} ·
                    {{ $suat->bat_dau_luc->format('H:i d/m/Y') }}
                </p>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Ghế</th>
                                <th>Loại</th>
                                <th>Giá vé</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($don->gheDangGiu as $g)
                                <tr>
                                    <td><strong>{{ $g->gheNgoi->hang_ghe }}{{ $g->gheNgoi->so_ghe }}</strong></td>
                                    <td>{{ $g->gheNgoi->loai_ghe === 'vip' ? 'VIP' : 'Thường' }}</td>
                                    <td>{{ number_format($g->gia_ve, 0, ',', '.') }}đ</td>
                            </tr>@endforeach
                        </tbody>
                    </table>
                </div>

                <form method="POST" action="{{ route('datve.thanh-toan.xac-nhan', $don) }}" id="form-tt">@csrf
                    <h3 style="margin-top:24px">Chọn phương thức thanh toán</h3>
                    <div class="dv-methods">
                        @foreach($phuongThuc as $key => $ten)
                            <label>
                                <span
                                    style="font-size:26px">{{ ['momo' => '🏦', 'vnpay' => '📱', 'the_ngan_hang' => '💳'][$key] ?? '💰' }}</span>
                                <input type="radio" name="phuong_thuc" value="{{ $key }}" @checked(old('phuong_thuc', 'momo') === $key) required>
                                <strong>{{ $ten }}</strong>
                            </label>
                        @endforeach
                    </div>

                    <p class="muted" style="font-size:13px;margin:10px 0 14px">
                        💡 Bấm nút <strong>"Đặt hàng &amp; Hiện mã QR thanh toán"</strong> bên dưới để mở mã <strong>VietQR
                            MBBank ({{ $stkMb }} — {{ $chuTkMb }})</strong> tự điền sẵn số tiền
                        <strong>{{ number_format($don->tong_tien, 0, ',', '.') }}đ</strong> và nội dung
                        <strong>{{ $don->ma_don_hang }}</strong>. Hệ thống kết nối <strong>SePay.vn</strong> sẽ tự động xuất
                        vé ngay khi bạn chuyển khoản thành công!
                    </p>

                    <button type="button" class="btn btn-block dv-go" id="btn-mo-qr">
                        💗 Đặt hàng &amp; Hiện mã QR thanh toán ({{ number_format($don->tong_tien, 0, ',', '.') }}đ) →
                    </button>

                    {{-- MODAL POPUP CỔNG THANH TOÁN VIETQR MBBANK - SEPAY AUTO VERIFY --}}
                    <div class="qr-modal-backdrop" id="qr-modal" hidden role="dialog" aria-modal="true"
                        aria-labelledby="qr-modal-title">
                        <div class="qr-modal">
                            <div class="qr-modal-head">
                                <div>
                                    <span class="momo-qr-badge" style="margin-bottom:4px">🏦 VIETQR NAPAS 247 · MBBANK ×
                                        SEPAY AUTO</span>
                                    <h2 id="qr-modal-title" style="margin:0;font-size:22px">Quét mã QR thanh toán đơn
                                        {{ $don->ma_don_hang }}
                                    </h2>
                                </div>
                                <button type="button" class="qr-modal-close" id="btn-dong-qr"
                                    aria-label="Đóng cửa sổ QR">✕</button>
                            </div>

                            <div class="qr-status-bar" id="qr-status-bar"
                                data-poll-url="{{ route('datve.kiem-tra-thanh-toan', $don) }}">
                                <div id="qr-status-text">
                                    <span class="qr-spinner"></span>
                                    <span> <strong>Đang tự chờ thanh toán</strong></span>
                                </div>
                            </div>

                            <div class="momo-qr-grid">
                                <div class="momo-qr-card">
                                    <div class="momo-qr-tabs" role="tablist">
                                        <button type="button" class="momo-qr-tab active" data-qr-src="{{ $sepayQrUrl }}"
                                            data-qr-note="Quét bằng mọi App Ngân hàng hoặc MoMo: Tự điền {{ number_format($don->tong_tien, 0, ',', '.') }}đ &amp; {{ $don->ma_don_hang }}">
                                            VietQR Tự điền tiền
                                        </button>
                                        <button type="button" class="momo-qr-tab"
                                            data-qr-src="{{ asset('images/qr-mbbank.png') }}"
                                            data-qr-note="Ảnh QR MBBank Napas 247 gốc của {{ $chuTkMb }} ({{ $stkMb }})">
                                            QR MBBank gốc
                                        </button>
                                    </div>

                                    <div class="qr-scan-wrap">
                                        <div class="qr-scan-line"></div>
                                        <img id="momo-qr-img" src="{{ $sepayQrUrl }}"
                                            alt="Mã VietQR MBBank {{ $stkMb }} - {{ $chuTkMb }}"
                                            onerror="this.onerror=null;this.src='{{ $vietQrDongUrl }}'">
                                    </div>

                                    <small id="momo-qr-caption" class="muted"
                                        style="display:block;margin-top:8px;font-size:11.5px">
                                        Quét bằng mọi App Ngân hàng hoặc MoMo: Tự điền
                                        {{ number_format($don->tong_tien, 0, ',', '.') }}đ &amp; {{ $don->ma_don_hang }}
                                    </small>
                                </div>

                                <div class="momo-info-list">
                                    <div class="momo-info-row">
                                        <div>
                                            <small>Ngân hàng thụ hưởng</small>
                                            <strong>{{ $tenNganHang }}</strong>
                                        </div>
                                        <span class="pill pill-cong_bo">SePay Auto</span>
                                    </div>

                                    <div class="momo-info-row">
                                        <div>
                                            <small>Chủ tài khoản &amp; Số tài khoản</small>
                                            <strong class="highlight">{{ $chuTkMb }} · {{ $stkMb }}</strong>
                                        </div>
                                        <button type="button" class="btn-copy" data-copy="{{ $stkMb }}">Sao chép
                                            STK</button>
                                    </div>

                                    <div class="momo-info-row">
                                        <div>
                                            <small>Số tiền (đã tự điền trong QR)</small>
                                            <strong
                                                class="highlight">{{ number_format($don->tong_tien, 0, ',', '.') }}đ</strong>
                                        </div>
                                        <button type="button" class="btn-copy" data-copy="{{ $soTienInt }}">Sao chép
                                            tiền</button>
                                    </div>

                                    <div class="momo-info-row">
                                        <div>
                                            <small>Nội dung CK bắt buộc (đã tự điền trong QR)</small>
                                            <strong class="highlight">{{ $don->ma_don_hang }}</strong>
                                        </div>
                                        <button type="button" class="btn-copy" data-copy="{{ $don->ma_don_hang }}">Sao chép
                                            mã</button>
                                    </div>
                                </div>
                            </div>

                            <p class="muted" style="font-size:12.5px;margin:12px 0 0">
                                ⚠️ <strong>Lưu ý:</strong> Giữ nguyên nội dung chuyển khoản
                                <code>{{ $don->ma_don_hang }}</code> khi quét QR để SePay tự động nhận diện giao dịch trong
                                3–5 giây.
                            </p>

                            <details style="margin-top:10px;font-size:13px">
                                <summary class="muted" style="cursor:pointer">Nhập mã giao dịch thủ công (nếu ngân hàng bảo
                                    trì thông báo)</summary>
                                <div class="momo-tx-input" style="margin-top:8px">
                                    <label for="ma_giao_dich">Mã giao dịch trên biên lai chuyển khoản:</label>
                                    <div style="display:flex;gap:8px">
                                        <input id="ma_giao_dich" name="ma_giao_dich" type="text" minlength="6"
                                            maxlength="60" value="{{ old('ma_giao_dich') }}" required
                                            placeholder="Nhập mã giao dịch (VD: FT26334...)">
                                        <button type="submit" class="btn btn-small" id="btn-submit-tt">Xác nhận mã
                                            GD</button>
                                    </div>
                                </div>
                            </details>

                            <div class="form-actions" style="margin-top:14px;justify-content:flex-start">
                                <button type="button" class="btn btn-outline btn-small" id="btn-huy-modal">← Đóng cửa sổ
                                    QR</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <aside class="dv-panel">
                <p class="muted" style="margin-bottom:4px">Thời gian giữ ghế còn lại</p>
                <div class="dv-timer" id="dv-dem" data-het-han-luc="{{ $don->het_han_luc->toIso8601String() }}"
                    data-url-chon-ghe="{{ route('datve.chon-ghe', $suat) }}">
                    --:--
                </div>
                <hr>
                <p class="muted" style="margin-bottom:4px">Tổng tiền thanh toán</p>
                <div class="dv-total">{{ number_format($don->tong_tien, 0, ',', '.') }}đ</div>
                <p class="muted" style="font-size:12.5px;margin-top:8px">
                    Tài khoản nhận: <strong>{{ $chuTkMb }}</strong><br>
                    MBBank: <strong>{{ $stkMb }}</strong> (Tự động duyệt qua SePay).
                </p>
                <form method="POST" action="{{ route('datve.huy', $don) }}" style="margin-top:12px"
                    onsubmit="return confirm('Hủy đơn và nhả ghế?')">@csrf<button class="btn btn-outline btn-block">Hủy
                        đơn</button></form>
            </aside>
        </div>
    </section>
@endsection
@push('scripts')
    <script>
        (() => {
            // 1. Đếm ngược thời gian giữ ghế 10 phút
            const el = document.getElementById('dv-dem');
            const han = new Date(el.dataset.hetHanLuc).getTime();
            const chonGhe = el.dataset.urlChonGhe;

            const t = setInterval(() => {
                const con = Math.max(0, Math.floor((han - Date.now()) / 1000));
                const phut = String(Math.floor(con / 60)).padStart(2, '0');
                const giay = String(con % 60).padStart(2, '0');
                el.textContent = phut + ':' + giay;

                if (con === 0) {
                    clearInterval(t);
                    alert('Đã hết thời gian giữ ghế.');
                    window.location = chonGhe;
                }
            }, 1000);

            // 2. Mở / đóng Popup Cổng QR khi bấm "Đặt hàng" + Tự động hỏi SePay mỗi 2 giây
            const modal = document.getElementById('qr-modal');
            const btnMo = document.getElementById('btn-mo-qr');
            const btnDong = document.getElementById('btn-dong-qr');
            const btnQuayLai = document.getElementById('btn-huy-modal');
            const statusBar = document.getElementById('qr-status-bar');
            const statusText = document.getElementById('qr-status-text');
            const pollUrl = statusBar.dataset.pollUrl;

            let pollTimer = null;
            let daHoanTat = false;

            function hoanTatVaChuyenTrang(redirectUrl) {
                if (daHoanTat || !redirectUrl) return;
                daHoanTat = true;
                clearInterval(pollTimer);
                statusBar.classList.add('paid');
                statusText.innerHTML = '✓ <strong>SePay đã xác nhận giao dịch chuyển khoản MBBank thành công! Đang tự động xuất vé điện tử...</strong>';
                setTimeout(() => {
                    window.location.href = redirectUrl;
                }, 800);
            }

            async function kiemTraTrangThaiServer() {
                if (daHoanTat || modal.hidden) return;
                try {
                    const res = await fetch(pollUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data.da_thanh_toan && data.redirect_url) {
                        hoanTatVaChuyenTrang(data.redirect_url);
                    }
                } catch (e) { /* bỏ qua lỗi mạng tạm thời */ }
            }

            function moModalQr() {
                modal.hidden = false;
                clearInterval(pollTimer);
                kiemTraTrangThaiServer();
                pollTimer = setInterval(kiemTraTrangThaiServer, 2000);
            }

            function dongModalQr() {
                modal.hidden = true;
                clearInterval(pollTimer);
            }

            btnMo.addEventListener('click', moModalQr);
            btnDong.addEventListener('click', dongModalQr);
            btnQuayLai.addEventListener('click', dongModalQr);

            // 3. Chuyển đổi tab VietQR Tự điền số tiền <-> QR MBBank gốc
            const qrImg = document.getElementById('momo-qr-img');
            const qrCap = document.getElementById('momo-qr-caption');
            document.querySelectorAll('.momo-qr-tab').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.momo-qr-tab').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    qrImg.src = btn.dataset.qrSrc;
                    qrCap.textContent = btn.dataset.qrNote;
                });
            });

            // 4. Sao chép nhanh STK / Số tiền / Nội dung CK
            document.querySelectorAll('.btn-copy').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const val = btn.dataset.copy;
                    const oldText = btn.textContent;
                    try {
                        await navigator.clipboard.writeText(val);
                    } catch (e) {
                        const ta = document.createElement('textarea');
                        ta.value = val;
                        document.body.appendChild(ta);
                        ta.select();
                        document.execCommand('copy');
                        ta.remove();
                    }
                    btn.textContent = '✓ Đã chép';
                    setTimeout(() => btn.textContent = oldText, 1800);
                });
            });
        })();
    </script>
@endpush