<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpdateSeoGlobalSettings extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        $now = now();
        $seoSettings = [
            'seo_meta_title' => 'Wismaindo - Situs Pasang Iklan Properti Gratis, Jual Beli Barang & Jasa Terbaik di Indonesia',
            'seo_meta_desc' => 'Wismaindo adalah platform dan aplikasi iklan properti gratis terbaik di Indonesia. Pasang iklan jual properti rumah, perumahan, jual beli barang, hingga layanan jasa profesional dengan cepat laku tanpa biaya.',
            'seo_meta_keywords' => 'iklan properti gratis, iklan properti terbaik, iklan properti rumah, iklan agen properti, aplikasi iklan properti, iklan properti indonesia, pasang iklan properti gratis, situs iklan properti gratis, platform iklan properti gratis, iklan jual properti gratis, pasang iklan perumahan, pasang iklan gratis, pasang iklan olx, pasang iklan rumah123, pasang iklan fb, situs pasang iklan gratis, pasang iklan cepat laku, pasang iklan jual beli, pasang iklan jual barang, pasang iklan jasa, pasang iklan layanan',
        ];

        foreach ($seoSettings as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                [
                    'value' => $value,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Non-destructive rollback: keep user-configured SEO settings intact
    }
}
