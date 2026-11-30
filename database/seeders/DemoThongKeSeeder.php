<?php

namespace Database\Seeders;

use App\Models\DonHang;
use App\Models\GheTheoSuat;
use App\Models\ThanhToan;
use App\Models\User;
use App\Models\Ve;
use App\Services\DatVeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tạo ~15 đơn đã thanh toán rải trong 7 ngày gần nhất để trang Thống kê có dữ liệu demo.
 * Chạy: php artisan db:seed --class=DemoThongKeSeeder
 */
class DemoThongKeSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('DemoThongKeSeeder chỉ được chạy trong môi trường local/testing.');
        }
        if (DonHang::where('ma_don_hang', 'like', 'DEMO-TK-%')->exists()) {
            return; // đã seed rồi, không tạo trùng
        }

        $khach = User::firstOrCreate(['email' => 'khach.demo@example.com'], [
            'ho_ten' => 'Khách hàng demo', 'mat_khau' => 'User@123456', 'vai_tro' => 'user',
            'so_dien_thoai' => '0900000003',
        ]);
        $phuongThuc = array_keys(DatVeService::PHUONG_THUC);

        DB::transaction(function () use ($khach, $phuongThuc) {
            $ghes = GheTheoSuat::where('trang_thai', 'trong')
                ->whereHas('suat', fn ($q) => $q->where('trang_thai', 'mo_ban')->where('bat_dau_luc', '>', now()))
                ->inRandomOrder()->limit(45)->lockForUpdate()->get();

            $stt = 1;
            foreach ($ghes->chunk(3) as $nhom) {
                $datLuc = now()->subDays(random_int(0, 6))->setTime(random_int(8, 22), random_int(0, 59));
                $tong = $nhom->sum(fn ($g) => (float) $g->gia_ve);

                $don = DonHang::create([
                    'nguoi_dung_id' => $khach->id,
                    'ma_don_hang' => 'DEMO-TK-'.str_pad((string) $stt++, 3, '0', STR_PAD_LEFT),
                    'trang_thai' => 'da_thanh_toan',
                    'tam_tinh' => $tong, 'tien_giam' => 0, 'tong_tien' => $tong,
                    'dat_luc' => $datLuc,
                ]);
                foreach ($nhom as $ghe) {
                    Ve::create([
                        'don_hang_id' => $don->id, 'ghe_theo_suat_id' => $ghe->id,
                        'ma_ve' => 'VE'.strtoupper(Str::random(10)), 'trang_thai' => 'hieu_luc',
                        'gia_ban' => $ghe->gia_ve, 'phat_hanh_luc' => $datLuc,
                    ]);
                    $ghe->update(['trang_thai' => 'da_ban']);
                }
                ThanhToan::create([
                    'don_hang_id' => $don->id, 'nha_cung_cap' => $phuongThuc[array_rand($phuongThuc)],
                    'ma_giao_dich' => 'GD'.strtoupper(Str::random(12)), 'so_tien' => $tong,
                    'trang_thai' => 'thanh_cong', 'thanh_toan_luc' => $datLuc,
                    'du_lieu_phan_hoi' => ['du_lieu_mau' => true],
                ]);
            }
        });
    }
}
