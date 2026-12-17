<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddArticleAdSlotSettingsKeys extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel `settings` menggunakan struktur key-value dengan kolom `value` bertipe LONGTEXT NULL.
     * Migration ini memastikan 3 key slot iklan artikel tersedia secara default (nullable).
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        $now = now();
        $keys = [
            'ad_slot_article_1',
            'ad_slot_article_2',
            'ad_slot_article_3',
        ];

        foreach ($keys as $key) {
            DB::table('settings')->insertOrIgnore([
                'key' => $key,
                'value' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        DB::table('settings')->whereIn('key', [
            'ad_slot_article_1',
            'ad_slot_article_2',
            'ad_slot_article_3',
        ])->delete();
    }
}
