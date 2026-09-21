<?php

namespace App\Services;

class EmailCheckService
{
    /**
     * @param string $email
     *
     * Check Mail
     *
     * @return array
     */
    public function checkEmail($email)
    {
        $domain = explode('@', $email);
        if (checkdnsrr($domain[1], 'MX')) {
            //domain found
            return [ 'status' => true ];
        } else{
            // domain not found
            return [ 'status' => false ];
        }
    }
}
