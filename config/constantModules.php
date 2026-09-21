<?php
//$arr_modules = [
//    'Item'=>'items',
//    'Contact'=>'contacts',
//    'Estimates'=>'estimates',
//    'Expense'=>'expenses',
//    'Invoices'=>'invoices',
//    'SalesOrder'=>'sales_orders',
//    'Payment Received'=>'advance_payments',
//    'Purchase Order'=>'purchase_orders',
//    'Bills'=>'bills',
//    'Package'=>'packages',
//];
//return $arr_modules;
        $arr_modules = [
            'Item'=>[
                'Item'=>'items',
                'Item_ass'=>[
//                    'items_association',
                    'item_adjustments',
                    'item_adjustment_details',
//                    'item_attribute_options',
                    'item_group_tax',
                    'item_primary_images',
                    'item_units',
                    ]
            ],
            'Contact'=>[
                'Contact'=>'contacts',
                'Contact_ass'=>[
                    'contact_addresses',
//                    'contact_comments',
                    'contact_custom_fields',
                    'contact_persons',
                    'contact_preference_custom_fields'
                ]
            ],
            'Estimates'=>[
                'Estimates'=>'estimates',
                'Estimates_ass'=>[
                    'estimate_item_details'
                ]
            ],
//            'Expense'=>[
//                'Expense'=>'expenses',
//                'Expense_ass'=>[
//                    'expense_categories',
//                    'expense_departments',
//                    'expense_details',
//                    'expense_tags',
//                    'expense_types'
//                ]
//            ],
            'Invoices'=>[
                'Invoices'=>'invoices',
                'Invoices_ass'=>[
                    'invoice_item_details',
                    'invoice_payment_records',
                    'invoice_terms'
                ]
            ],
            'SalesOrder'=>[
                'SalesOrder'=>'sales_orders',
                'SalesOrder_ass'=>[
                    'sales_order_item_details'
                ]
            ],
            'PaymentReceived'=>[
                'PaymentReceived'=>'advance_payments',
                ],
            'Purchase Order'=>[
                'Purchase Order'=>'purchase_orders',
                'Purchase Order_ass'=>[
                    'purchase_order_item_details'
                ]
            ],
            'Bills'=>[
                'Bills'=>'bills',
                'Bills_ass'=>[
                    'bill_item_details',
                    'bill_payment_records',
                    'bill_receive',
                    ]
            ],
            'Package'=>[
                'Package'=>'packages',
                'Package_ass'=>[
                    'package_item_details'
                ]
            ],
            ];
        return $arr_modules;


//echo '<pre>';
//$arr_modules = [
//    'Item'=>[
//        'Item'=>'items',
//        'Item_ass'=>[
//            'item_unit'
//        ]
//    ],
//    'Contact'=>[
//        'Contact'=>'contacts',
//        'Contact_ass'=>[
//            'contact_addresses',
//            'contact_comments',
//            'contact_custom_fields',
//            'contact_persons',
//            'contact_preference_custom_fields'
//        ]
//    ],
//    'Estimates'=>'estimates',
//    'Expense'=>'expenses',
//    'Invoices'=>'invoices',
//    'SalesOrder'=>'sales_orders',
//    'Payment Received'=>'advance_payments',
//    'Purchase Order'=>'purchase_orders',
//    'Bills'=>'bills',
//    'Package'=>'packages',
//    ];
//foreach($arr_modules as $index => $arr_module){
//    echo '1) '.$index.'<br>';
//    if(is_array($arr_module)){
//        foreach($arr_module as $index2 => $module){
//            if(!is_array($module)){
//                echo '&nbsp &nbsp &nbsp &nbsp &nbsp2) '.$index2.' => '.$module.'<br>';
//            }
//            if(is_array($module)){
//                echo '&nbsp &nbsp &nbsp &nbsp &nbsp3) '.$index2.' => '.'<br>';
//                foreach($module as $index3 => $ass_arr){
//                    echo '&nbsp &nbsp &nbsp &nbsp &nbsp &nbsp &nbsp &nbsp &nbsp &nbsp4) '.$index3.' => '.$ass_arr;
//                    echo '<br>';
//                }
//            }
//        }
//    }
//}
//?>

