<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Db;
class OrganizationTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('organization_types')->insert([
            ['label' => 'Web Services'],
            ['label' => 'Video Game'],
            ['label' => 'Utilities'],
            ['label' => 'Travel'],
            ['label' => 'Transportation'],
            ['label' => 'Tourism'],
            ['label' => 'Telecommunications'],
            ['label' => 'Technology'],
            ['label' => 'Sports'],
            ['label' => 'Service'],
            ['label' => 'Retail'],
            ['label' => 'Real Estate'],
            ['label' => 'Publishing'],
            ['label' => 'Public Relations'],
            ['label' => 'Public Administration'],
            ['label' => 'Pharmaceutical'],
            ['label' => 'Music'],
            ['label' => 'Motion Pictures & Video'],
            ['label' => 'Medical Devices & Supplies'],
            ['label' => 'Media & Broadcasting'],
            ['label' => 'Manufacturing'],
            ['label' => 'Legal Services'],
            ['label' => 'Journalism & News'],
            ['label' => 'Insurance'],
            ['label' => 'Information Technology'],
            ['label' => 'Information'],
            ['label' => 'Health'],
            ['label' => 'Food & Beverage'],
            ['label' => 'Fine Arts'],
            ['label' => 'Financial Services'],
            ['label' => 'Fashion'],
            ['label' => 'Entertainment & Recreation'],
            ['label' => 'Energy'],
            ['label' => 'Employment'],
            ['label' => 'Electronics'],
            ['label' => 'Education'],
            ['label' => 'Consumer Products'],
            ['label' => 'Consulting'],
            ['label' => 'Construction'],
            ['label' => 'Computer'],
            ['label' => 'Communications'],
            ['label' => 'Chemical'],
            ['label' => 'Biotechnology'],
            ['label' => 'Beauty & Cosmetics'],
            ['label' => 'Banking'],
            ['label' => 'Auto'],
            ['label' => 'Apparel & Accessories'],
            ['label' => 'Air Transportation'],
            ['label' => 'Agriculture & Agribusiness'],
            ['label' => 'Aerospace'],
            ['label' => 'Advertising'],
            ['label' => 'Accounting'],
            ['label' => 'Accommodations']
        ]);
    }
}
