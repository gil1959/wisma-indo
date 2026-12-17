<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class HomeSeoSettingsSeeder extends Seeder
{
    public function run()
    {
        $defaults = [
            'home_seo_active' => '1',
            'home_seo_title' => 'Wismaindo — Situs Pasang Iklan Gratis untuk Properti, Barang & Jasa di Indonesia',
            'home_seo_left_content' => '<p><strong>Wismaindo</strong> hadir sebagai <strong>platform iklan properti gratis</strong> sekaligus <strong>aplikasi iklan properti</strong> modern yang memudahkan pemilik rumah, developer perumahan, maupun agen memasarkan properti di seluruh Indonesia. Mulai dari iklan rumah dijual, apartemen disewakan, ruko strategis, hingga tanah kavling dapat ditayangkan secara praktis agar <strong>pasang iklan cepat laku</strong>.</p>'
                . "\n"
                . '<p>Selain fokus pada <strong>iklan properti Indonesia</strong>, Wismaindo juga menjadi <strong>situs pasang iklan gratis</strong> serbaguna untuk kebutuhan <strong>pasang iklan jual beli</strong> barang baru/bekas serta promosi layanan jasa profesional — menjadikannya alternatif praktis dan ramah pengguna selain <em>pasang iklan OLX</em>, <em>pasang iklan Rumah123</em>, maupun <em>pasang iklan FB</em>.</p>',
            'home_seo_right_title' => 'Keunggulan Pasang Iklan di Wismaindo',
            'home_seo_right_content' => '<ul class="space-y-2 list-disc pl-5">' . "\n"
                . '    <li><strong>Gratis &amp; Cepat Tayang:</strong> Nikmati kemudahan <a href="/dijual" class="text-[#0194F3] font-semibold hover:underline">iklan jual properti gratis</a> dan <a href="/disewakan" class="text-[#0194F3] font-semibold hover:underline">sewa properti</a> langsung terhubung ke WhatsApp calon pembeli.</li>' . "\n"
                . '    <li><strong>Lengkap untuk Properti, Barang &amp; Jasa:</strong> Kelola katalog <a href="/properti" class="text-[#0194F3] font-semibold hover:underline">properti Indonesia</a> serta <a href="/barang-dan-jasa" class="text-[#0194F3] font-semibold hover:underline">jual beli barang &amp; jasa</a> dalam satu akun terpadu.</li>' . "\n"
                . '    <li><strong>Fitur Pendukung Lengkap:</strong> Dilengkapi <a href="/simulasi" class="text-[#0194F3] font-semibold hover:underline">Simulasi KPR</a>, <a href="/kemampuan-cicilan" class="text-[#0194F3] font-semibold hover:underline">Cek Kemampuan Cicilan</a>, serta <a href="/artikel" class="text-[#0194F3] font-semibold hover:underline">panduan &amp; tips properti</a>.</li>' . "\n"
                . '</ul>',
        ];

        foreach ($defaults as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
