<?php

function CheckSharedDatabase($table)
{

    $results = $table::whereJsonContains('platform_type' , 'ims')->first();

            if($results){
                return  true;
            }else{
                return false;
            }
}