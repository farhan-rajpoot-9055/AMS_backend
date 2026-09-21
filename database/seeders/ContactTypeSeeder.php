<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Contact\ContactType;
use Illuminate\Support\Facades\DB;

class ContactTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $contact_type_count = ContactType::count();
        if($contact_type_count == 0) {
            DB::table('contact_types')->insert([
                [

                    'platform_type' => config('app.platform_type'),
                    'contact_type' => 'vendor'
                ],
                [

                    'platform_type' => config('app.platform_type'),
                    'contact_type' => 'customer'
                ]
            ]);
        }
    }
}
