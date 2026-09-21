<?php

namespace App\Http\Controllers\Currency;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\CurrencyService;
use App\Http\Requests\Currency\AddCurrencyRequest;
use App\Http\Requests\Currency\UpdateCurrencyRequest;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpKernel\Exception\HttpException;


class CurrencyController extends Controller
{
    /**
     * @var CurrencyService
     */
    private $currencyService;

    /**
     * CurrencyController constructor.
     */
    public function __construct()
    {
        $this->currencyService = new CurrencyService;
    }

    /**
     * fetches and sorts currency list for an organization
     * Api: GET/ currencies
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $sortBy = $request->input('sort_by') ?: 'created_at';
            $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'asc' : 'desc';
            return response()->json($this->currencyService->list($sortBy, $orderBy, $request->input('view')));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Fetches data required for adding new currency to the organization
     * API: GET/ currencies/create
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function create()
    {
        try {
            return response()->json($this->currencyService->getCreateData());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Adds a new currency to the organization
     * API: POST/ currencies
     *
     * @param AddCurrencyRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(AddCurrencyRequest $request)
    {
        try {
            return response()->json([
                'message' => 'Currency added successfully.',
                'data' => $this->currencyService->store($request->all())
            ]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Fetches currency information required for editing
     * API: GET/ currencies/{id}/edit
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function edit($id)
    {
        try {
            return response()->json($this->currencyService->getEditData((int)$id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Updates currency information
     * API: PUT/ currencies/{id}
     *
     * @param UpdateCurrencyRequest $request
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateCurrencyRequest $request, $id)
    {
        try {
            $this->currencyService->update($request->all(), (int)$id);
            return response()->json([
                'message' => 'Currency updated successfully.',
            ]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Deletes an organization currency based on its currencyId
     * API: DELETE/ currencies/{id}
     *
     * @param integer $id
     * @return boolean
     */
    public function destroy($id)
    {
        try {
            $this->currencyService->destroy((int)$id);
            return response()->json(['message' => 'Currency deleted successfully.']);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

}
