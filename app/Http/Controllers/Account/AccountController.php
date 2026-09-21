<?php


namespace App\Http\Controllers\Account;

use App\Http\Requests\Account\AccountBulkDeleteRequest;
use App\Http\Requests\Account\EditAccountRequest;
use Illuminate\Http\Request;

use App\Http\Controllers\Controller;
use App\Services\Account\AccountService;
use App\Http\Requests\Account\AddAccountRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    /**
     * @var AccountService
     */
    private $accountService;

    /**
     * AccountController constructor.
     */
    public function __construct(){
        $this->accountService = new AccountService;
    }

    /**
     * Get list of accounts
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request){
        try {
            $view = (int)request()->view ?: null;
            $page = $request->input('page') ? $request->input('page') : null;
            $sortBy = $request->input('sort_column') ?: 'created_at';
            $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'asc' : 'desc';
            $search = request()->search ? request()->search : null;
            $category_id = $request->input('account_category_id');
            $type_id = $request->input('account_type_id');
            $subtype_id = $request->input('account_subtype_id');
            $added_by = $request->input('added_by') ? $request->input('added_by') : 'all';
            $screenResolution = $request->input('resolution');
            $isApplied = request()->is_applied;
            return response()->json($this->accountService->list($page, $view, $sortBy, $orderBy,$search,$category_id,$type_id,$subtype_id,$added_by, $screenResolution,$isApplied));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Fetches account sub accounts
     * API: GET/ accounts/sub_accounts/{id}
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSubAccounts($id){
        try {
            return response()->json($this->accountService->getSubAccounts($id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    public function systemSettings(){
      try {
        return response()->json($this->accountService->systemSettings());
      } catch (HttpException $e) {
        return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
      } catch (\Exception $e) {
        if (config('app.debug')) {return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
        }
        return response()->json("Oops! Something went wrong.", 500);
      }
    }

    /**
     * Fetches account categories list required for new account create
     * API: GET/ accounts
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function create(Request $request){
        try {
            $type = $request->input('type') ? $request->input('type') : null;
            return response()->json($this->accountService->getCreateData($type));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Fetches account types list required for new account create
     * API: GET/ accounts/types/{category_id}
     *
     * @param integer $category_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAccountTypes($category_id){
        try {
            return response()->json($this->accountService->getAccountTypes($category_id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Fetches account subtypes list required for new account create
     * API: GET/ accounts/subtypes/{type_id}
     *
     * @param integer $type_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAccountSubTypes($type_id){
        try {
            return response()->json($this->accountService->getAccountSubTypes($type_id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * fetches account transactions If account only has opening balance
     * API: GET/ accounts/opening_transactions/{account_id}
     *
     * @param integer $accountId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getHasOnlyOpeningBalance($accountId){
        try {
            return response()->json($this->accountService->getHasOnlyOpeningBalance($accountId));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Fetches parent accounts list required for new account create
     * API: GET/ accounts/parent/{cat_id}/{type_id}/{subType_id}
     *
     * @param integer $cat_id
     * @param integer $type_id
     * @param integer $subType_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function getParentAccounts(Request $request,$cat_id, $type_id, $subType_id){
        try {
            $account_id = $request->input('account_id') ? $request->input('account_id') : null;
            $type = $request->input('type') ? $request->input('type') : null;
            return response()->json($this->accountService->getParentAccounts($account_id,$cat_id, $type_id, $subType_id,$type));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Creates a new inventory account
     * API: POST/ accounts
     *
     * @param AddAccountRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(AddAccountRequest $request){
        try {
            return response()->json([
                'message' => 'Account created successfully.',
                'data' => $this->accountService->store($request->all())
            ]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Fetches inventory account edit data
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function edit($id){
        try {
            return response()->json($this->accountService->getEditData($id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Updates a particular inventory account
     *
     * @param EditAccountRequest $request
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(EditAccountRequest $request, $id){
        try {
            $this->accountService->update($request->all(), $id);
            return response()->json(['message' => 'Account updated successfully.'], 201);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Deletes a particular inventory account
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id){
        try {
            $this->accountService->destroy((int)$id);
            return response()->json(['message' => 'Account deleted successfully.'], 200);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => 'Oops! Something went wrong.'], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Item Bulk delete
     *
     * @param AccountBulkDeleteRequest $request
     * @return JsonResponse
     */
    public function bulkDestroy(AccountBulkDeleteRequest $request)
    {
        try {
            return response()->json($this->accountService->bulkDestroy($request->ids));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }
    /**
     * mark a single item as active
     *
     * @param $id
     * @return JsonResponse
     */
    public function markAsActive($id)
    {
        try {
            return response()->json($this->accountService->markAsActiveOrInactive((int)$id, 'active'));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * mark a single item as inactive
     *
     * @param $id
     * @return JsonResponse
     */
    public function markAsInactive($id)
    {
        try {
            return response()->json($this->accountService->markAsActiveOrInactive((int)$id, 'inactive'));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

}
