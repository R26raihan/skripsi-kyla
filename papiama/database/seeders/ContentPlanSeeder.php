<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ContentPlan;
use App\Models\InstagramAccount;
use App\Services\ContentPlannerService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Contoh rencana konten supaya Perencana & Kalender Konten langsung terisi.
 * Tanggal dihitung relatif terhadap hari ini agar selalu tampil di bulan berjalan.
 */
class ContentPlanSeeder extends Seeder
{
    public function run(): void
    {
        ContentPlan::query()->delete();

        $accountId = InstagramAccount::query()->orderBy('id')->value('id');
        $categories = Category::query()->pluck('id', 'slug');
        $today = Carbon::now(ContentPlannerService::TIMEZONE)->startOfDay();

        $plans = [
            [
                'offset' => -6, 'time' => '19:30', 'status' => 'tayang', 'format' => 'reels',
                'title' => 'Reels behind the scene dapur Papiama',
                'pic' => 'Kayla',
                'brief' => 'Rekam proses plating menu signature dari belakang dapur, durasi 20–25 detik, pakai audio yang sedang tren.',
                'caption' => "Di balik satu piring, ada tujuh tangan yang bekerja. 🍳\n\nMampir dan rasakan sendiri.",
                'hashtags' => ['papiama', 'kulinerjakarta', 'behindthescene'],
            ],
            [
                'offset' => -3, 'time' => '12:00', 'status' => 'tayang', 'format' => 'carousel',
                'title' => 'Carousel 5 menu terlaris bulan ini',
                'pic' => 'Rizky',
                'brief' => 'Lima slide, satu menu per slide, lengkap dengan harga dan alasan kenapa jadi favorit.',
                'caption' => 'Lima menu yang paling sering dipesan bulan ini. Nomor 3 selalu habis sebelum sore. 🔥',
                'hashtags' => ['papiama', 'menufavorit'],
            ],
            [
                'offset' => -1, 'time' => '18:00', 'status' => 'siap', 'format' => 'foto',
                'title' => 'Foto menu baru: Es Kopi Gula Aren',
                'pic' => 'Kayla',
                'brief' => 'Foto produk latar kayu, cahaya natural sore hari. Aset sudah jadi, tinggal publish.',
                'caption' => 'Menu baru. Manisnya pas, pahitnya dapat. ☕',
                'hashtags' => ['papiama', 'kopisusu', 'menubaru'],
            ],
            [
                'offset' => 1, 'time' => '19:00', 'status' => 'draf', 'format' => 'reels',
                'title' => 'Reels testimoni pelanggan akhir pekan',
                'pic' => 'Rizky',
                'brief' => 'Wawancara singkat 3 pelanggan di jam ramai. Masih proses editing, target selesai H-1.',
                'caption' => '',
                'hashtags' => ['papiama', 'testimoni'],
            ],
            [
                'offset' => 3, 'time' => '11:00', 'status' => 'draf', 'format' => 'carousel',
                'title' => 'Carousel promo paket hemat berdua',
                'pic' => 'Kayla',
                'brief' => 'Promo paket berdua untuk akhir pekan. Menunggu konfirmasi harga final dari owner.',
                'caption' => '',
                'hashtags' => ['papiama', 'promo', 'pakethemat'],
            ],
            [
                'offset' => 6, 'time' => '20:00', 'status' => 'ide', 'format' => 'reels',
                'title' => 'Reels resep rahasia sambal Papiama',
                'pic' => null,
                'brief' => 'Ide dari modul Rekomendasi: Reels jam 20.00 punya engagement tertinggi. Belum ada PIC.',
                'caption' => '',
                'hashtags' => ['papiama', 'sambal'],
            ],
            [
                'offset' => 10, 'time' => '17:00', 'status' => 'ide', 'format' => 'foto',
                'title' => 'Foto suasana cafe jam golden hour',
                'pic' => null,
                'brief' => 'Dokumentasi interior saat cahaya sore masuk dari jendela barat.',
                'caption' => '',
                'hashtags' => ['papiama', 'cafejakarta'],
            ],
            [
                'offset' => null, 'time' => null, 'status' => 'ide', 'format' => 'carousel',
                'title' => 'Carousel edukasi asal-usul biji kopi',
                'pic' => null,
                'brief' => 'Masih sebatas ide, belum dijadwalkan. Butuh riset sumber biji dari supplier.',
                'caption' => '',
                'hashtags' => ['papiama', 'edukasikopi'],
            ],
            [
                'offset' => -8, 'time' => '15:00', 'status' => 'batal', 'format' => 'foto',
                'title' => 'Foto kolaborasi dengan food blogger',
                'pic' => 'Rizky',
                'brief' => 'Dibatalkan karena jadwal blogger bentrok. Akan dijadwalkan ulang bulan depan.',
                'caption' => '',
                'hashtags' => ['papiama', 'kolaborasi'],
            ],
        ];

        $categoryKeys = $categories->keys()->all();

        foreach ($plans as $i => $plan) {
            ContentPlan::create([
                'instagram_account_id' => $accountId,
                'category_id' => $categoryKeys ? $categories[$categoryKeys[$i % count($categoryKeys)]] : null,
                'title' => $plan['title'],
                'format' => $plan['format'],
                'status' => $plan['status'],
                'brief' => $plan['brief'],
                'caption' => $plan['caption'] ?: null,
                'hashtags' => $plan['hashtags'],
                'pic' => $plan['pic'],
                'notes' => null,
                'scheduled_for' => $plan['offset'] === null
                    ? null
                    : $today->copy()->addDays($plan['offset'])->setTimeFromTimeString($plan['time']),
            ]);
        }
    }
}
