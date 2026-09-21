<?php

namespace App\Http\Middleware;

use Closure;

class Cors
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle( $request, Closure $next )
    {
        $domains = ['http://localhost:3000','http://localhost:8000', 'http://localhost:3001','http://localhost:3002',
            'https://www.seebiz.com', 'https://api.seebiz.com' ,'http://inventory.seebiz.com', 'https://dev.seebiz.com',
            'https://dev.api.seebiz.com', 'https://dev.inventory.seebiz.com', 'https://qa.seebiz.com', 'https://qa.api.seebiz.com',
            'https://qa.inventory.seebiz.com','https://books.seebiz.cloud','https://www.books.seebiz.cloud',
            'https://imsapi.seebiz.cloud','https://inventory.seebiz.cloud'];
        if( isset( $request->server()[ 'HTTP_ORIGIN' ] ) ) {
            $origin = $request->server()[ 'HTTP_ORIGIN' ];
            if( in_array( $origin, $domains ) ) {
                header( 'Access-Control-Allow-Origin: ' . $origin );
                header( 'Access-Control-Allow-Methods: ' . 'GET, POST, PUT ,DELETE' );
                header( 'Access-Control-Allow-Headers: Origin, Content-Type, Authorization, Organization' );
            }
        }
        return $next( $request );
    }
}
