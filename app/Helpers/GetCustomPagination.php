<?php

function GetCustomPagination($items,$page,$view){
    $totalItems = count($items);
    $server = $_SERVER;
    $protocol = current(explode('/',$server['SERVER_PROTOCOL']));
    if(isset($server['SCRIPT_URI']) && $server['SCRIPT_URI']){
        $info = $server['SCRIPT_URI'];
    }elseif(isset($server['REQUEST_URI']) && $server['REQUEST_URI']){
        $info = $server['REQUEST_URI'];
    }else{
        $info = $server['PATH_INFO'];
    }
    //dd($info);
    $path = strtolower($protocol).'://'.$server['HTTP_HOST'].$info;
    $totalPages = (ceil($totalItems/$view) == 0) ? 1 : ceil($totalItems/$view);
    if((int)$page == 1){
        $from = 1;
        $to = $view;
        $data = array_slice( $items, 0, $view );
    } else {
        $p = ($page-1) * $view;
        $from = $p + 1;
        $to = ($totalPages != (int)$page) ? $p + $view : $totalItems;
        $data = array_slice( $items, $p, $view );
    }
    return [
        'current_page' => $page,
        'data' => $data,
        'first_page_url' => $path.'?page=1',
        'from' => $from,
        'last_page' => $totalPages,
        'last_page_url' => $path.'?page='.$totalPages,
        'next_page_url' => ($totalPages != (int)$page) ? $path.'?page='.($page+1) : null,
        'path' => $path,
        'per_page' => $view,
        'prev_page_url' => (1 != (int)$page)?$path.'?page='.($page-1) : null,
        'to' => $to,
        'total' => $totalItems,
    ];
}