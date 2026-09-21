<?php

function EncryptDecryptString($string, $action = 'encrypt')
{
    $encrypt_method = "AES-256-CBC";
    $secret_key = '9867vtfa,mn76gbouiymnb123(*@^%utiy'; // user define private key
    $secret_iv = 'mnbzvxtgjbe0(*^&'; // user define secret key
    $key = hash('sha256', $secret_key);
    $iv = substr(hash('sha256', $secret_iv), 0, 16); // sha256 is hash_hmac_algo
    if ($action == 'encrypt') {
        $output = openssl_encrypt($string, $encrypt_method, $key, 0, $iv);
        $output = base64_encode($output);
    } else if ($action == 'decrypt') {
        $output = openssl_decrypt(base64_decode($string), $encrypt_method, $key, 0, $iv);
    }
    return $output;
}