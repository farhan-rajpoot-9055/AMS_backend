<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSlugAndNameColumnsInModulesPermissionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
            Schema::table('modules_permissions', function (Blueprint $table) {
                if(!Schema::hasColumn('modules_permissions', 'name')){
                $table->string('name')->nullable()->after('general_modules_id');
            }
                if(!Schema::hasColumn('modules_permissions', 'slug')){
                $table->string('slug')->nullable()->after('name');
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
        Schema::table('modules_permissions', function (Blueprint $table) {
            if(Schema::hasColumn('modules_permissions', 'name')){
                $table->dropColumn('name');
            }
            if(Schema::hasColumn('modules_permissions', 'slug')){
                $table->dropColumn('slug');
            }
            });

    }
}
