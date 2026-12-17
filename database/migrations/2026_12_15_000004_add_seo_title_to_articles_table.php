<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddSeoTitleToArticlesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('articles') && !Schema::hasColumn('articles', 'seo_title')) {
            Schema::table('articles', function (Blueprint $table) {
                $table->string('seo_title', 255)->nullable()->after('meta_title');
            });

            // Salin nilai meta_title lama ke seo_title jika sudah ada
            DB::table('articles')
                ->whereNull('seo_title')
                ->whereNotNull('meta_title')
                ->where('meta_title', '!=', '')
                ->update(['seo_title' => DB::raw('meta_title')]);
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('articles') && Schema::hasColumn('articles', 'seo_title')) {
            Schema::table('articles', function (Blueprint $table) {
                $table->dropColumn('seo_title');
            });
        }
    }
}
