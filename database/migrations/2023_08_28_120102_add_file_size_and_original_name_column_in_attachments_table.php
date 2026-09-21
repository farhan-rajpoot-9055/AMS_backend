<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFileSizeAndOriginalNameColumnInAttachmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('attachments', function (Blueprint $table) {
            if (!Schema::hasColumn('attachments','file_size')) {
                $table->string('file_size')->after('attachment_type')->nullable();;
            }
            if (!Schema::hasColumn('attachments', 'file_original_name')) {
                $table->string('file_original_name')->nullable()->after('file_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('attachments', function (Blueprint $table) {
            //
        });

        if (Schema::hasColumn('attachments', 'file_size')) {
            Schema::table('attachments', function (Blueprint $table) {
                $table->dropColumn('file_size');
            });
        }
        if (Schema::hasColumn('attachments', 'file_original_name')) {
            Schema::table('attachments', function (Blueprint $table) {
                $table->dropColumn('file_original_name');
            });
        }
    }
}
