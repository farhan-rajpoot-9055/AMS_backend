<?php
namespace App\Traits;

use App\Models\Currency\ExchangeRateHistory;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

trait ExchangeRateTrait
{
    private function getCurrencyExchangeRates($base_currency, $exchanged_codes = null){

            $exchange_url = config('constants.CURRENCY_EXCHANGE_URL');
            $apiKey = config('constants.CURRENCY_EXCHANGE_API_KEY');
            if (!$exchange_url || !$apiKey) {
                return ['status' => false, 'message' => 'Exchange URL or API Key not found'];
            }
            $url = $exchange_url.'/'.$apiKey.'/latest/'.$base_currency;
            $history = ExchangeRateHistory::saveExchangeRateHistory($base_currency,$url);
            $response = $this->fetchExchangeRates($url);
            if($response['status']){
                $history->update(['status' => 1, 'response' => $response['data']]);
                return ['data' => (string)$response['data'], 'status' => true];
            }else{
                $history->update(['response' => json_encode(['message' => $response['message']])]);
                return ['data' => null, 'status' => false];
            }

    }

    /**
     * Fetch exchange rates from the API
     *
     * @param string $url
     * @return mixed
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    protected function fetchExchangeRates($url)
    {
        try{
        $client = new Client();
        $result = $client->get($url, [
            'headers' => [
                'Content-Type' => 'application/json',
                'accept' => 'application/json'
            ],
            'connect_timeout' => env('CONNECTION_TIME_OUT',5.0), // Connection timeout
            'timeout' => env('TIME_OUT',30.0), // Response timeout
        ]);

        if (200 !== $result->getStatusCode()) {
            return ['status' => false, 'data' => null, 'message' => 'response code not 200'];
        }
        return ['status' => true, 'data' => $result->getBody() , 'message' => null];
        } catch (RequestException $e) {
            return ['status' => false, 'data' => null, 'message' => $e->getCode().'--- '.$e->getMessage()];
        }
    }
}
