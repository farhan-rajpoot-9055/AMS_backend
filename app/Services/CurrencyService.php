<?php

namespace App\Services;

use App\Models\Currency\Currency;
use App\Models\Currency\ExchangeRateHistory;
use App\Models\Currency\GlobalCurrency;
use App\Models\Organization\Organization;
use App\Traits\ExchangeRateTrait;
use Illuminate\Support\Facades\DB;

class CurrencyService
{
    use ExchangeRateTrait;
    /**
     * fetches and sorts organizations' currencies
     *
     * @param string $sortBy
     * @param string $orderBy
     * @param string $view
     * @return mixed
     */
    public function list($sortBy = 'created_at', $orderBy = 'desc', $view = null)
    {
        $organizationId = request()->get('_current_user')->current_organization_id;

        $result = Currency::where('organization_id', $organizationId)->orderBy($sortBy, $orderBy)->select('*', DB::raw('(name) AS label'));

        if ($view) {
            return $result->paginate($view);
        }

        return $result->get();
    }

    /**
     * Fetches list of global currencies required for creating new currency
     *
     * @return mixed
     */
    public function getCreateData()
    {
        return GlobalCurrency::all();
    }

    /**
     * Adds a new currency for the organization
     *
     * @param array $data
     * @return mixed
     */
    public function store($data)
    {
            $organizationId = request()->get('_current_user')->current_organization_id;
            $doesCurrencyCodeExist = Currency::where('currency_code', $data['currency_code'])
                ->where('organization_id', $organizationId)
                ->exists();
            if ($doesCurrencyCodeExist) {
                abort(422, 'Currency code already exists.');
            }

            $globalCurrency = GlobalCurrency::where(['id' => $data['global_currency_id']])->first();

        $currency = Currency::create([
            'name' => $data['name'],
            'currency_code' => $data['currency_code'],
            'exchange_rate' => $data['exchange_rate'],
            'latest_exchange_rate' => $data['exchange_rate'],
            'symbol' => $globalCurrency->symbol,
            'created_by' => request()->get('_current_user')->id,
            'organization_id' => $organizationId
        ]);
        $this->updateLiveExchangeRate($currency);
        return $currency;
    }

    /**
     * Fetches Golobal currency Code information required for Currency
     *
     * @param integer $id
     * @return mixed
     *
     */
    public function getGlobalCurrencyCode($id)
    {
        $currencyInfo = GlobalCurrency::where('id', $id)
            ->first();
        if (!$currencyInfo) {
            abort(404, "Currency not found.");
        }
        $currencyInfo = $currencyInfo->currency_code;
        return $currencyInfo;
    }

    /**
     * Fetches currency information required for editing
     *
     * @param integer $id
     * @return mixed
     *
     */
    public function getEditData($id)
    {

        $currencyInfo = Currency::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();

        if (!$currencyInfo) {
            abort(404, __('currency.not_found'));
        }

        $globalCurrencies = GlobalCurrency::orderBy('currency_code','asc')->get();

        return [
            'currency' => $currencyInfo,
            'global_currencies' => $globalCurrencies
        ];
    }

    /**
     * Updates currency by its id
     *
     * @param array $data
     * @param integer $id
     * @return boolean
     */
    public function update($data, $id)
    {
        $currencyInfo = Currency::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$currencyInfo) {
            abort(404, __('currency.not_found'));
        }

        $doesCurrencyCodeExist = Currency::where('currency_code', $data['currency_code'])
            ->whereNotIn('id',[$id])
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->exists();
        if ($doesCurrencyCodeExist) {
            abort(422, __('currency.already_code_exists'));
        }

        $globalCurrency = GlobalCurrency::where(['id' => $data['global_currency_id']])->first();
        if($globalCurrency){
            $currencyInfo->update([
                'name' => $globalCurrency->name,
                'currency_code' => $globalCurrency->currency_code,
                'symbol' => $globalCurrency->symbol,
                'exchange_rate' => $data['exchange_rate']
            ]);
            $this->updateLiveExchangeRate($currencyInfo);
            return $currencyInfo;
        }else{
            abort(404, __('currency.not_found'));
        }
    }

    /**
     * Deletes a currency by its id
     *
     * @param integer $id
     */
    public function destroy($id)
    {
        $currencyInfo = Currency::where('id', $id)
            ->where('organization_id', request()->get('_current_user')->current_organization_id)
            ->first();
        if (!$currencyInfo) {
            abort(404, "Currency not found.");
        }
        if (Currency::isCurrencyInUse((int)$id)) {
            abort(422, "Currency is already in use.");
        }

        $currencyInfo->delete();
    }

    public function getOrganizationBaseCurrency()
    {
        return Currency::getOrganizationBaseCurrency();
    }

    /**
     * Get Base Currency of Organization.
     *
     * @return mixed
     */
    public function getBaseCurrencyData()
    {
        $organizationId = request()->_current_user->current_organization_id;
        $base_currency_id = Organization::where('id', $organizationId)->pluck('base_currency_id');
        $base_currency = Currency::where('id', $base_currency_id)->where('organization_id', $organizationId)->select('*', DB::raw('(name) AS label'))->first();
        return $base_currency;
    }

    public function updateLiveExchangeRate($currency)
    {
        $orgBaseCurrency = $this->getOrganizationBaseCurrency();
        if($currency->id === $orgBaseCurrency->id){
            $currency->update(['latest_exchange_rate' => 1]);
            return $currency;
        }
        $exchangeRateHistory = ExchangeRateHistory::where(['status'=> 1, 'base_currency_code' => $orgBaseCurrency->currency_code])
            ->orderBy('id','desc')->first();
        if($exchangeRateHistory) {
            $exchangeRateCodes = json_decode($exchangeRateHistory->response, true);
        }
        else{
            $response = $this->getCurrencyExchangeRates($orgBaseCurrency->currency_code);
            if ($response['status'] === false) {
                return $currency;
            }
            $exchangeRateCodes = json_decode($response['data'], true);
        }
        $exchangeRates = $exchangeRateCodes['conversion_rates'];
        foreach ($exchangeRates as $key => $value) {
            if($currency->currency_code === $key){
                $currency->update(['latest_exchange_rate' => $value]);
                break;
            }
        }
        return $currency;
    }
}
