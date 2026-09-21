<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Setting;
use App\Models\Account\AccountGroup;
use App\Models\Account\Account;
use App\Models\Country;
use App\Models\Currency\GlobalCurrency;
use App\Models\Currency\Currency;
use App\Models\DeliveryMethod;
use App\Models\FiscalYear;
use App\Models\Item\ItemUnit;
use App\Models\Organization\OrganizationType;
use App\Models\PaymentMode;
use App\Models\Tax;
use App\Models\Invoice\InvoiceTerm;
use App\Models\FlightPreference;
use App\Models\MealPreference;
use App\Models\TripType;
use App\Models\TimePreference;
use App\Models\SeatPreference;
use App\Models\CarType;
use App\Models\ExpenseType;
use App\Models\ExpenseCategory;
use App\Models\ExpenseDepartment;
use App\Models\WorldAirport;
use App\Models\WorldAirline;
use Database\Seeders\InvoicetermSeeder;
use Database\Seeders\PreferenceSeeder;


class DatabaseSeerderOnlyForIMS extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        if(DB::connection()->getDatabaseName() !== 'ims_live') {
            // Seed the default settings
            $settings = Setting::defaultSettings();
            foreach ($settings as $setting) {
              Setting::firstOrCreate($setting);
            }
            $this->command->info('Default Settings added.');

            $json = File::get("database/data/countryList.json");
            $countrydata = json_decode($json, true);
            foreach ($countrydata  as $country) {
            Country::firstOrCreate($country);
            }

            $this->command->warn('Added Country List :)');

            $json = File::get("database/data/currencyList.json");
            $data = json_decode($json, true);
            $length = count($data);
            foreach ($data  as $globalCurrency) {
              GlobalCurrency::firstOrCreate($globalCurrency);
            }

            $this->command->warn('Added Global Currency List :)');

            // Seed the default Delivery Methods
            $delivery_methods = DeliveryMethod::defaultDeliveryMethods();

            foreach ($delivery_methods as $delivery_method) {
                DeliveryMethod::firstOrCreate($delivery_method);
            }

            $this->command->warn('Added Default Delivery Methods :)');


            // Seed the default Fiscal Years
            $fiscal_years = FiscalYear::defaultFiscalYears();

            foreach ($fiscal_years as $fiscal_year) {
              FiscalYear::firstOrCreate($fiscal_year);
            }

            $this->command->warn('Added Default Fiscal Years :)');


            // Seed the default Item Units
            $item_units = ItemUnit::defaultItemUnits();

            foreach ($item_units as $item_unit) {
              ItemUnit::firstOrCreate($item_unit);
            }

            $this->command->warn('Added Default Item Units :)');


            // Seed the default Organization Types
            $organization_types = OrganizationType::defaultOrganizationTypes();

            foreach ($organization_types as $organization_type) {
              OrganizationType::firstOrCreate($organization_type);
            }

            $this->command->warn('Added Default Organization Types :)');


            // Seed the default Payment Modes
            $payment_modes = PaymentMode::defaultPaymentModes();

            foreach ($payment_modes as $payment_mode) {
              PaymentMode::firstOrCreate($payment_mode);
            }

            $this->command->warn('Added Default Payment Modes :)');


            // Seed the default Taxes
            // $taxes = Tax::defaultTaxes();

            // foreach ($taxes as $tax) {
            //   Tax::firstOrCreate($tax);
            // }

            // $this->command->warn('Added Default Taxes :)');

            // Seed the default Expense Categories
//            $catcount = 1;
//            $expenseCategories = ExpenseCategory::defaultExpenseCategories();
//
//            foreach ($expenseCategories as $expenseCategory) {
//                if($expenseCategory['expensetype'] !== NULL){
//                    $expenseType = ExpenseType::where(['name'=>trim(str_replace('"', "", $expenseCategory['expensetype']))])->get();
//                    if($expenseType !== NULL && isset($expenseType[0]->id)){
//                      $expenseCategory['expense_type_id'] = $expenseType[0]->id;
//                    }
//                }
//
//                if($catcount <= 10){
//                    $expenseCategory['is_active'] = 1;
//                    ExpenseCategory::firstOrCreate($expenseCategory);
//                }else{
//                    $expenseCategory['is_active'] = 0;
//                    ExpenseCategory::firstOrCreate($expenseCategory);
//                }
//                $catcount++;
//            }
//
//            $this->command->warn('Added Default Expense Categories :)');

            $this->call(ExpenseCategorySeeder::class);
            $this->call(InvoicetermSeeder::class);
            $this->call(RoleSeeder::class);
            // $this->call(PreferenceSeeder::class);
            $this->call(GeneralModulesSeeder::class);
            $this->call(GeneralCategorySeeder::class);
            $this->call(BusinessTypeSeeder::class);
            $this->call(PlatfromTypeForItemUnitsAndInvoiceTermsSeeder::class);
            $this->call(CreatedByPlatformInDefaultUserOrganizationsSeeder::class);
            $this->call(CreatedByPlatformInOrganizationUserSeeder::class);
            $this->call(OrganizationsPackagePlanSeeder::class);

            $this->command->warn('All done :)');
        }

    }

    /**
     * Create a user with given role
     *
     * @param $role
     */
    private function createUser($role)
    {
        $user = User::factory()->create();
        $user->assignRole($role);
    
        if( $role->name == 'Admin' ) {
            $this->command->info('Here is your admin details to login:');
            $this->command->warn($user->email);
            $this->command->warn('Password is "password"');
        }
    }
}
