<?php

namespace App\Http\Controllers\Modules;

use App\Http\Controllers\Controller;
use App\Services\Modules\ModulesPermissionsService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ModulesPermissionsController extends Controller
{
    private $modulesPermissionsService;

    public function __construct()
    {
        $this->modulesPermissionsService = new ModulesPermissionsService();
    }

    /**
     * Get all taxes of an organization
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $sortBy = $request->input('sort_by') ?: 'organization_id';
            $orderBy = $request->input('order_by') ? strtolower($request->input('order_by')) : 'asc';
            return response()->json($this->modulesPermissionsService->list($sortBy, $orderBy, $request->input('view')));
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
     * get organization details
     * api: get/ organization/{id}
     *
     * @return JsonResponse
     */
    public function show()
    {

        try {
            return response()->json($this->modulesPermissionsService->show());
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
     * Add a new role
     *
     * @param AddImsOrganizationModulesInBooksFormRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        try {
            return response()->json([
                "data" => $this->modulesPermissionsService->store($request->all()),
                "message" => "Modules Permissions created successfully."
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
     * Fetch data required for edit
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function edit($id)
    {
        try {
            return response()->json($this->modulesPermissionsService->edit((int)$id));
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
     * Update a premission
     *
     * @param UpdateRoleFormRequest $request
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        try {
            $this->modulesPermissionsService->update($request->all(), $id);
            return response()->json([
                "message" => "Modules Permissions updated successfully."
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
     * Delete role
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->modulesPermissionsService->destroy((int)$id);
            return response()->json([
                "message" => "Modules Permissions deleted successfully."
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

    public function generalModules(Request $request)
    {
        try {
            return response()->json($this->modulesPermissionsService->generalModules());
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
     * update general Modules preference
     * api: put/ preferences/general_modules
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateGeneralModulesPreference(Request $request)
    {
        try {
            return response()->json($this->modulesPermissionsService->unshareGeneralModulesPreference($request->all()));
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
     * update general Modules preference
     * api: put/ preferences/general_modules
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function unshareModulePermissions($org_id)
    {
        try {
            return response()->json($this->modulesPermissionsService->unshareModulesPermissions($org_id));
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
