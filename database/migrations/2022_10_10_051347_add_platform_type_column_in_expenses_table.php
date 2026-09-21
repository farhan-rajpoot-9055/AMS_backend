<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPlatformTypeColumnInExpensesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::disableForeignKeyConstraints();
        if (!Schema::hasColumn('expenses', 'platform_type'))
        {
            Schema::table('expenses', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }

        if (!Schema::hasColumn('expense_categories', 'platform_type'))
        {
            Schema::table('expense_categories', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }

        if (!Schema::hasColumn('expense_details', 'platform_type'))
        {
            Schema::table('expense_details', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }

        if (!Schema::hasColumn('expense_tags', 'platform_type'))
        {
            Schema::table('expense_tags', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }

        if (!Schema::hasColumn('expense_types', 'platform_type'))
        {
            Schema::table('expense_types', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }

//        if (!Schema::hasColumn('car_types', 'platform_type'))
//        {
//            Schema::table('car_types', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }

//        if (!Schema::hasColumn('currencies', 'platform_type'))
//        {
//            Schema::table('currencies', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }

//        if (!Schema::hasColumn('flight_preferences', 'platform_type'))
//        {
//            Schema::table('flight_preferences', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }

//        if (!Schema::hasColumn('invites', 'platform_type'))
//        {
//            Schema::table('invites', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }

//        if (!Schema::hasColumn('meal_preferences', 'platform_type'))
//        {
//            Schema::table('meal_preferences', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }

//        if (!Schema::hasColumn('roles', 'platform_type'))
//        {
//            Schema::table('roles', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }

//        if (!Schema::hasColumn('seat_preferences', 'platform_type'))
//        {
//            Schema::table('seat_preferences', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }

        if (!Schema::hasColumn('tags', 'platform_type'))
        {
            Schema::table('tags', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }

        if (!Schema::hasColumn('tags_details', 'platform_type'))
        {
            Schema::table('tags_details', function (Blueprint $table) {
                $table->string('platform_type')->nullable()->after('organization_id');
            });
        }

//        if (!Schema::hasColumn('taxes', 'platform_type'))
//        {
//            Schema::table('taxes', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }
//
//        if (!Schema::hasColumn('tax_group', 'platform_type'))
//        {
//            Schema::table('tax_group', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }
//
//        if (!Schema::hasColumn('tax_group_details', 'platform_type'))
//        {
//            Schema::table('tax_group_details', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('tax_id');
//            });
//        }

//        if (!Schema::hasColumn('time_preferences', 'platform_type'))
//        {
//            Schema::table('time_preferences', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }

//        if (!Schema::hasColumn('trips', 'platform_type'))
//        {
//            Schema::table('trips', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }
//
//        if (!Schema::hasColumn('trip_bus_rents', 'platform_type'))
//        {
//            Schema::table('trip_bus_rents', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }
//
//        if (!Schema::hasColumn('trip_car_rents', 'platform_type'))
//        {
//            Schema::table('trip_car_rents', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }
//
//        if (!Schema::hasColumn('trip_flights', 'platform_type'))
//        {
//            Schema::table('trip_flights', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }
//
//        if (!Schema::hasColumn('trip_hotels', 'platform_type'))
//        {
//            Schema::table('trip_hotels', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }
//
//        if (!Schema::hasColumn('trip_train_rents', 'platform_type'))
//        {
//            Schema::table('trip_train_rents', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }
//
//        if (!Schema::hasColumn('trip_types', 'platform_type'))
//        {
//            Schema::table('trip_types', function (Blueprint $table) {
//                $table->string('platform_type')->nullable()->after('organization_id');
//            });
//        }
        Schema::enableForeignKeyConstraints();
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::disableForeignKeyConstraints();
        if (Schema::hasColumn('expenses', 'platform_type')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('expense_categories', 'platform_type')) {
            Schema::table('expense_categories', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('expense_details', 'platform_type')) {
            Schema::table('expense_details', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('expense_tags', 'platform_type')) {
            Schema::table('expense_tags', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('expense_types', 'platform_type')) {
            Schema::table('expense_types', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

//        Schema::table('car_types', function (Blueprint $table) {
//            $table->dropColumn('platform_type');
//        });

//        if (Schema::hasColumn('currencies', 'platform_type')) {
//            Schema::table('currencies', function (Blueprint $table) {
//                $table->dropColumn('platform_type');
//            });
//        }

//        Schema::table('flight_preferences', function (Blueprint $table) {
//            $table->dropColumn('platform_type');
//        });

//        if (Schema::hasColumn('invites', 'platform_type')) {
//            Schema::table('invites', function (Blueprint $table) {
//                $table->dropColumn('platform_type');
//            });
//        }

//        Schema::table('meal_preferences', function (Blueprint $table) {
//            $table->dropColumn('platform_type');
//        });
//        if (Schema::hasColumn('roles', 'platform_type')) {
//            Schema::table('roles', function (Blueprint $table) {
//                $table->dropColumn('platform_type');
//            });
//        }

//        Schema::table('seat_preferences', function (Blueprint $table) {
//            $table->dropColumn('platform_type');
//        });

        if (Schema::hasColumn('expenses', 'platform_type')) {
            Schema::table('tags', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

        if (Schema::hasColumn('tags_details', 'platform_type')) {
            Schema::table('tags_details', function (Blueprint $table) {
                $table->dropColumn('platform_type');
            });
        }

//        if (Schema::hasColumn('taxes', 'platform_type')) {
//            Schema::table('taxes', function (Blueprint $table) {
//                $table->dropColumn('platform_type');
//            });
//        }

//        if (Schema::hasColumn('tax_group', 'platform_type')) {
//            Schema::table('tax_group', function (Blueprint $table) {
//                $table->dropColumn('platform_type');
//            });
//        }

//        if (Schema::hasColumn('tax_group_details', 'platform_type')) {
//            Schema::table('tax_group_details', function (Blueprint $table) {
//                $table->dropColumn('platform_type');
//            });
//        }

//        Schema::table('time_preferences', function (Blueprint $table) {
//            $table->dropColumn('platform_type');
//        });
//
//        Schema::table('trips', function (Blueprint $table) {
//            $table->dropColumn('platform_type');
//        });
//
//        Schema::table('trip_bus_rents', function (Blueprint $table) {
//            $table->dropColumn('platform_type');
//        });
//
//        Schema::table('trip_car_rents', function (Blueprint $table) {
//            $table->dropColumn('platform_type');
//        });
//
//        Schema::table('trip_flights', function (Blueprint $table) {
//            $table->dropColumn('platform_type');
//        });
//
//        Schema::table('trip_hotels', function (Blueprint $table) {
//            $table->dropColumn('platform_type');
//        });
//
//        Schema::table('trip_train_rents', function (Blueprint $table) {
//            $table->dropColumn('platform_type');
//        });
//
//        Schema::table('trip_types', function (Blueprint $table) {
//            $table->dropColumn('platform_type');
//        });
        Schema::enableForeignKeyConstraints();
    }
}
