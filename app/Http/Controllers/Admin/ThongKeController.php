<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DonHang;
use App\Models\Suat;
use App\Models\User;
use App\Models\Ve;
use App\Services\DatVeService;
use Illuminate\Support\Facades\DB;

class ThongKeController extends Controller
{
    public function __construct(private DatVeService $datVe) {}

    /** Trang thống kê đặt vé dành cho Admin (M4 + M5). */
    public function __invoke()
    {
        $this->datVe->nhaGheHetHan();

        // 1. Thẻ số liệu tổng quan
        $tong = [
            'doanh_thu' => (float) DonHang::where('trang_thai', 'da_thanh_toan')->sum('tong_tien'),
            'so_don' => DonHang::where('trang_thai', 'da_thanh_toan')->count(),
            've_ban' => Ve::where('trang_thai', '!=', 'da_huy')->count(),
            'khach' => User::where('vai_tro', 'user')->count(),
            'dang_giu' => DonHang::where('trang_thai', 'cho_thanh_toan')->where('het_han_luc', '>', now())->count(),
        ];

        // 2. Doanh thu 7 ngày gần nhất (ngày không có đơn vẫn hiện cột 0)
        $tu = today()->subDays(6);
        $theoNgay = DonHang::where('trang_thai', 'da_thanh_toan')
            ->where('dat_luc', '>=', $tu)
            ->selectRaw('DATE(dat_luc) as ngay, SUM(tong_tien) as doanh_thu, COUNT(*) as so_don')
            ->groupBy('ngay')
            ->get()
            ->keyBy('ngay');

        $bieuDo = collect(range(0, 6))->map(function ($i) use ($tu, $theoNgay) {
            $ngay = $tu->copy()->addDays($i);
            $dong = $theoNgay->get($ngay->format('Y-m-d'));

            return [
                'nhan' => $ngay->format('d/m'),
                'doanh_thu' => (float) ($dong->doanh_thu ?? 0),
                'so_don' => (int) ($dong->so_don ?? 0),
            ];
        });
        $maxDoanhThu = max(1, $bieuDo->max('doanh_thu'));

        // 3. Top phim/sự kiện bán chạy (JOIN 4 bảng: ve -> ghe_theo_suat -> suat -> noi_dung)
        $topPhim = DB::table('ve')
            ->join('ghe_theo_suat', 'ghe_theo_suat.id', '=', 've.ghe_theo_suat_id')
            ->join('suat', 'suat.id', '=', 'ghe_theo_suat.suat_id')
            ->join('noi_dung', 'noi_dung.id', '=', 'suat.noi_dung_id')
            ->where('ve.trang_thai', '!=', 'da_huy')
            ->groupBy('noi_dung.id', 'noi_dung.tieu_de', 'noi_dung.loai_noi_dung')
            ->orderByDesc('so_ve')
            ->limit(5)
            ->get([
                'noi_dung.tieu_de',
                'noi_dung.loai_noi_dung',
                DB::raw('COUNT(ve.id) as so_ve'),
                DB::raw('SUM(ve.gia_ban) as doanh_thu'),
            ]);
        $maxVe = max(1, (int) $topPhim->max('so_ve'));

        // 4. Tỷ lệ phương thức thanh toán
        $phuongThuc = DB::table('thanh_toan')
            ->where('trang_thai', 'thanh_cong')
            ->groupBy('nha_cung_cap')
            ->get([
                'nha_cung_cap',
                DB::raw('COUNT(*) as so_giao_dich'),
                DB::raw('SUM(so_tien) as tong'),
            ]);
        $tongGiaoDich = max(1, (int) $phuongThuc->sum('so_giao_dich'));

        // 5. Độ lấp đầy các suất sắp chiếu (đã bán + đang giữ)
        $suatSapToi = Suat::with('noiDung', 'phongChieu.diaDiem')
            ->withCount([
                'gheTheoSuats',
                'gheTheoSuats as ghe_ban_count' => fn ($q) => $q->whereIn('trang_thai', ['da_ban', 'dang_giu']),
            ])
            ->where('trang_thai', 'mo_ban')
            ->where('bat_dau_luc', '>', now())
            ->orderBy('bat_dau_luc')
            ->limit(8)
            ->get();

        // 6. Đơn hàng gần đây
        $donGanDay = DonHang::with('nguoiDung')->withCount(['ves', 'gheDangGiu'])->latest('dat_luc')->limit(6)->get();

        return view('admin.thong_ke', [
            'tong' => $tong,
            'bieuDo' => $bieuDo,
            'maxDoanhThu' => $maxDoanhThu,
            'topPhim' => $topPhim,
            'maxVe' => $maxVe,
            'phuongThuc' => $phuongThuc,
            'tongGiaoDich' => $tongGiaoDich,
            'tenPhuongThuc' => DatVeService::PHUONG_THUC,
            'suatSapToi' => $suatSapToi,
            'donGanDay' => $donGanDay,
        ]);
    }
}
