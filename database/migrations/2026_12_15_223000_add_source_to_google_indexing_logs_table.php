<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSourceToGoogleIndexingLogsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('google_indexing_logs') && !Schema::hasColumn('google_indexing_logs', 'source')) {
            Schema::table('google_indexing_logs', function (Blueprint $table) {
                $table->string('source', 50)->default('manual:bulk')->after('action_type')->index();
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('google_indexing_logs') && Schema::hasColumn('google_indexing_logs', 'source')) {
            Schema::table('google_indexing_logs', function (Blueprint $table) {
                $table->dropColumn('source');
            });
        }
    }
}
