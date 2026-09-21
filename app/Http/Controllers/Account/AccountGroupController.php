<?php

namespace App\Http\Controllers\Account;

use App\Http\Requests;
use App\Http\Controllers\Controller;
use App\Services\Account\AccountGroupService;
use App\Http\Requests\Account\AddAccountGroupRequest;
use App\Http\Requests\Account\EditAccountGroupRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class AccountGroupController extends Controller
{
    private $accountGroupService;

    public function __construct(){
        $this->accountGroupService = new AccountGroupService;
    }

    /**
     * Get list of account group
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request){
        try {
            $view = (int)request()->view ?: null;
            $page = $request->input('page') ? $request->input('page') : null;
            return response()->json($this->accountGroupService->list('all'));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json("Oops! Something went wrong.", 500);
        }
    }

    /**
     * Creates a new account group
     * API: POST/ accountGroups
     *
     * @param AddAccountGroupRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(AddAccountGroupRequest $request){
        try {
            return response()->json([
                'message' => 'Inventory account created successfully.',
                'data' => $this->accountGroupService->store($request->all())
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
     * Fetches inventory account group edit data
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function edit($id){
        try {
            return response()->json($this->accountGroupService->getEditData($id));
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
     * Updates a particular account group
     *
     * @param EditAccountGroupRequest $request
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(EditAccountGroupRequest $request, $id){
        try {
            $this->accountGroupService->update($request->all(), $id);
            return response()->json(['message' => 'Account Group updated successfully.'], 201);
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
     * Deletes a particular account group
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id){
        try {
            $this->accountGroupService->destroy((int)$id);
            return response()->json(['message' => 'Account Group deleted successfully.'], 200);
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
}
