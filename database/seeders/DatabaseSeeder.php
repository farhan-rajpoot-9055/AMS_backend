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
use Database\Seeders\WarehouseSeeder;


class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        // Ask for db migration refresh, default is no

        if ($this->command->confirm('Do you wish to refresh migration before seeding, it will clear all old data ?')) {
            if(DB::connection()->getDatabaseName() !== 'ims_live') {
                // Call the php artisan migrate:refresh
                $this->command->call('migrate:fresh');
                $this->command->warn("Data cleared, starting from blank database.");
            }
        }

        if(DB::connection()->getDatabaseName() !== 'ims_live') {

            // Seed the default settings
            $settings = Setting::defaultSettings();
            foreach ($settings as $setting) {
              Setting::firstOrCreate($setting);
            }
            $this->command->info('Default Settings added.');



//            $this->call(CurrencySeeder::class);

            // Seed the default permissions
            /*$permissions = Permission::defaultPermissions();

            foreach ($permissions as $perms) {
                Permission::firstOrCreate(['name' => $perms]);
            }

            $this->command->info('Default Permissions added.');*/

            // Confirm roles needed
            //        if ($this->command->confirm('Create Roles for user, default is admin and user? [y|N]', true)) {
            //
            //            // Ask for roles from input
            //            $input_roles = $this->command->ask('Enter roles in comma separate format.', 'Admin,User');
            //
            //            // Explode roles
            //            $roles_array = explode(',', $input_roles);
            //
            //            // add roles
            //            foreach($roles_array as $role) {
            //                $role = Role::firstOrCreate(['name' => trim($role)]);
            //                if( $role->name == 'Admin' ) {
            //                    // assign all permissions
            //                    $role->syncPermissions(Permission::all());
            //                    $this->command->info('Admin granted all the permissions');
            //                } else {
            //                    // for others by default only read access
            //                    $role->syncPermissions(Permission::where('name', 'LIKE', 'view_%')->get());
            //                }
            //
            //                // create one user for each role
            //                $this->createUser($role);
            //            }
            //
            //            $this->command->info('Roles ' . $input_roles . ' added successfully');
            //
            //        } else {
            //            Role::firstOrCreate(['name' => 'User']);
            //            $this->command->info('Added only default user role.');
            //        }

            // Seed the default AccountGroup
            /*$accountgroups = AccountGroup::defaultAccountGroup();

            foreach ($accountgroups as $accountgroup) {
                AccountGroup::firstOrCreate(['name' => $accountgroup['name'], 'type' => $accountgroup['type'], 'is_active' => 1]);
            }

            $this->command->warn('Added Account Groups :)');

            // Seed the default Account
            $accounts = Account::defaultAccount();

            foreach ($accounts as $account) {
                Account::firstOrCreate(['title' => $account['name'], 'account_group_id' => $account['account_group_id'], 'is_active' => 1]);
            }

            $this->command->warn('Added Accounts :)');
            //$accountgroup = AccountGroup::factory()->create();*/
            $this->call(UserSeeder::class);

            $json = File::get("database/data/countryList.json");
            $countrydata = json_decode($json, true);
            foreach ($countrydata as $country) {
            Country::firstOrCreate($country);
            }

            $this->command->warn('Added Country List :)');

            $json = File::get("database/data/currencyList.json");
            $data = json_decode($json, true);
            $length = count($data);
            // for ($i = 0; $i < $length; $i++) {
            //   $data[$i]['id'] = $i + 1;
            // }
            // foreach ($data as $globalCurrency) {
            // GlobalCurrency::firstOrCreate($globalCurrency);
            // }

            foreach($data as $index=>$currency){
                echo $index . ' --- '.$currency['name']. ' --- '.$currency['symbol']. ' --- '.$currency['currency_code'];
                echo "\n\r";
                $currencyFound = GlobalCurrency::where([
                    'currency_code'=>$currency['currency_code'],
                    'name' => $currency['name'],
                    'symbol' => $currency['symbol']
                    ])->first();
                if($currencyFound){
                    echo "currency found";
                    echo "\n\r";
                    continue;
                }else{
                    echo "currency not found";
                    echo "\n\r";
                    GlobalCurrency::create($currency);
                }
            }

            $this->command->warn('Added Global Currency List :)');

            // Seed the default Currency
            /*$currencies = Currency::defaultCurrency();

            foreach ($currencies as $currency) {
                Currency::firstOrCreate($currency);
            }

            $this->command->warn('Added Default Currencies :)');*/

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
            $taxes = Tax::defaultTaxes();

            foreach ($taxes as $tax) {
              Tax::firstOrCreate($tax);
            }

            $this->command->warn('Added Default Taxes :)');


            //Start seeder to populate data for plateform specific

            // Seed the default World Airports
            /*$airports = File::get("database/data/airports.txt");
            $airports_final = explode("\r\n", $airports);

            $airCount = 0;
            foreach ($airports_final as $airport){
                $airportCSV = explode(",", $airport);
                //dd(trim(str_replace('"', "", $airportCSV[3])));
                $country = Country::where(['country_name'=>trim(str_replace('"', "", $airportCSV[3]))])->first();
                //echo trim(str_replace('"', "", $airportCSV[3]))."----->".$country->id;

                $airportArray = '';
                $airportArray = array(
                        'airport_id'=>trim(str_replace('"', "", $airportCSV[0])),
                        'name'=>trim(str_replace('"', "", $airportCSV[1])),
                        'city'=>trim(str_replace('"', "", $airportCSV[2])),
                        'country_id'=>($country->id) ? $country->id : NULL,
                        'iata_code'=>(trim(str_replace('"', "", $airportCSV[4])) !== "\N") ? trim(str_replace('"', "", $airportCSV[4])) : NULL,
                        'icao_code'=>(trim(str_replace('"', "", $airportCSV[5])) !== "\N") ? trim(str_replace('"', "", $airportCSV[5])) : NULL,
                        'latitude'=>(trim(str_replace('"', "", $airportCSV[6])) !== "\N") ? trim(str_replace('"', "", $airportCSV[6])) : NULL,
                        'longitude'=>(trim(str_replace('"', "", $airportCSV[7])) !== "\N") ? trim(str_replace('"', "", $airportCSV[7])) : NULL,
                        'altitude'=>(trim(str_replace('"', "", $airportCSV[8])) !== "\N") ? trim(str_replace('"', "", $airportCSV[8])) : NULL,
                        'time_zone'=>(trim(str_replace('"', "", $airportCSV[11])) !== "\N") ? trim(str_replace('"', "", $airportCSV[11])) : NULL,
                        'timezone_offset'=>(trim(str_replace('"', "", $airportCSV[9])) !== "\N") ? trim(str_replace('"', "", $airportCSV[9])) : NULL,
                        'daylight_savings_time'=>(trim(str_replace('"', "", $airportCSV[10])) !== "U" && trim(str_replace('"', "", $airportCSV[10])) !== "\N") ? trim(str_replace('"', "", $airportCSV[10])) : NULL,
                        'is_active'=>1,
                    );
                //print_r($airportCSV);
                //print_r($airportArray);
                $airCount++;
                WorldAirport::firstOrCreate($airportArray);
            }
            //echo $airCount;
            //dd("Airport data testing");

            $this->command->warn('Added '.$airCount.' World Airports :)');
            */

            // Seed the default World Airlines
            /*$airlines = File::get("database/data/airlines.txt");
            $airlines_final = explode("\r\n", $airlines);

            $airlinesCount = 0;
            foreach ($airlines_final as $airline){
                $airlineCSV = explode(",", $airline);
                //dd(trim(str_replace('"', "", $airlineCSV[3])));
                $country = Country::where(['country_name'=>trim(str_replace('"', "", $airlineCSV[6]))])->first();
                //echo trim(str_replace('"', "", $airlineCSV[6]))."----->".$country->id;

              $airlineArray = '';
              $airlineArray = array(
                'open_flight_id'=>trim(str_replace('"', "", $airlineCSV[0])),
                'name'=>trim(str_replace('"', "", $airlineCSV[1])),
                'short_name'=>(trim(str_replace('"', "", $airlineCSV[2])) !== "\N") ? trim(str_replace('"', "", $airlineCSV[2])) : NULL,
                'country_id'=>(isset($country->id)) ? $country->id : NULL,
                'iata_code'=>(trim(str_replace('"', "", $airlineCSV[3])) !== "\N") ? trim(str_replace('"', "", $airlineCSV[3])) : NULL,
                'icao_code'=>(trim(str_replace('"', "", $airlineCSV[4])) !== "\N") ? trim(str_replace('"', "", $airlineCSV[4])) : NULL,
                'call_sign'=>(trim(str_replace('"', "", $airlineCSV[5])) !== "\N") ? trim(str_replace('"', "", $airlineCSV[5])) : NULL,
                'operational'=>(trim(str_replace('"', "", $airlineCSV[7])) !== "\N") ? trim(str_replace('"', "", $airlineCSV[7])) : NULL,
                'is_active'=>(trim(str_replace('"', "", $airlineCSV[7])) !== "N") ? 1 : 0,
              );
              //print_r($airlineCSV);
              //print_r($airlineArray);
              $airlinesCount++;
              WorldAirline::firstOrCreate($airlineArray);
            }
            //echo $airlinesCount;
            //dd("Airline data testing");

            $this->command->warn('Added '.$airlinesCount.' World Airlines :)');
    */

            // Seed the default Flight Preferences
            /*        $flightPreferences = FlightPreference::defaultFlightPreferences();

                    foreach ($flightPreferences as $flightPreference) {
                        FlightPreference::firstOrCreate($flightPreference);
                    }

                    $this->command->warn('Added Default Flight Preferences :)');*/

            // Seed the default Meal Preferences
            /*$mealPreferences = MealPreference::defaultMealPreferences();

            foreach ($mealPreferences as $mealPreference) {
                MealPreference::firstOrCreate($mealPreference);
            }

            $this->command->warn('Added Default Meal Preferences :)');*/


            // Seed the default Trip Types
            /*$tripTypes = TripType::defaultTripTypes();

            foreach ($tripTypes as $tripType) {
                TripType::firstOrCreate($tripType);
            }

            $this->command->warn('Added Default Trip Types :)');*/

            // Seed the default Time Preferences
            /*$timePreferences = TimePreference::defaultTimePreferences();

            foreach ($timePreferences as $timePreference) {
                TimePreference::firstOrCreate($timePreference);
            }

            $this->command->warn('Added Default Time Preferences :)');*/

            // Seed the default Seat Preferences
            /*$seatPreferences = SeatPreference::defaultSeatPreferences();

            foreach ($seatPreferences as $seatPreference) {
                SeatPreference::firstOrCreate($seatPreference);
            }

            $this->command->warn('Added Default Seat Preferences :)');*/


            // Seed the default Car Types
            /*$carTypes = CarType::defaultCarTypes();

            foreach ($carTypes as $carType) {
                CarType::firstOrCreate($carType);
            }

            $this->command->warn('Added Default Car Types :)');*/


            // Seed the default Expense Types
            /*$expenseTypes = ExpenseType::defaultExpenseTypes();

            foreach ($expenseTypes as $expenseType) {
                ExpenseType::firstOrCreate($expenseType);
            }

            $this->command->warn('Added Default Expense Types :)');*/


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
            $this->call(ExpenseCategorySeeder::class);

//            $this->command->warn('Added Default Expense Categories :)');


            /*// Seed the default Expense Departments
            $expenseDepartments = ExpenseDepartment::defaultExpenseDepartments();

            foreach ($expenseDepartments as $expenseDepartment) {
                ExpenseDepartment::firstOrCreate($expenseDepartment);
            }

            $this->command->warn('Added Default Expense Departments :)');*/

            $this->call(InvoicetermSeeder::class);

//            $this->call(FiscalYearSeeder::class);

            $this->call(RoleSeeder::class);

            $this->call(PackagePlanSeeder::class);
            $this->call(ContactTypeSeeder::class);

//            $this->call(OrganizationTypeSeeder::class);
            $this->call(OrganizationSeeder::class);
            $this->call(OrganizationUserSeeder::class);
            $this->call(CurrencySeeder::class);

            $this->call(AccountSeeder::class);
            $this->call(AccountGroupSeeder::class);
            $this->call(PreferenceSeeder::class);
            $this->call(WarehouseSeeder::class);
            $this->call(GeneralModulesSeeder::class);
            $this->call(GeneralCategorySeeder::class);
            $this->call(BusinessTypeSeeder::class);
            $this->call(PlatfromTypeForItemUnitsAndInvoiceTermsSeeder::class);
            $this->call(CreatedByPlatformInDefaultUserOrganizationsSeeder::class);
            $this->call(CreatedByPlatformInOrganizationUserSeeder::class);
            $this->call(BooksPreferenceSeeder::class);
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
