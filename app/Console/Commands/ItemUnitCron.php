<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Item\ItemUnit;
use App\Models\Item\Item;
use Illuminate\Support\Str;
class ItemUnitCron extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'itemUnit:cron';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $units=ItemUnit::whereRaw('LENGTH(name) > ?', [16])->get();

        foreach ($units as $unit) {
            $length=  Str::limit($unit->name, 15,'');
            $itemUnit = ItemUnit::where('id',$unit->id)->update([
                'name'=>$length
            ]);
            Item::where('unit',$unit->name)->update([
                'unit'=>$length
            ]);
        }
        
    }
}
