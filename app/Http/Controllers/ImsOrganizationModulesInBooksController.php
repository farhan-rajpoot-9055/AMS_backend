<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests;
use App\Models\Organization\OrganizationUser;
use App\Services\ImsOrganizationModulesInBooks\ImsOrganizationModulesInBooksService;
use Symfony\Component\HttpKernel\Exception\HttpException;
use DB;
use Illuminate\Http\Request;
class ImsOrganizationModulesInBooksController extends Controller
{
    /**
     * @var ims Organization Modules In Books
     */
    private $imsOrganizationModulesInBooksService;

    /**
     * Ims Organization Modules In Books Controller constructor.
     */
    public function __construct()
    {
        $this->imsOrganizationModulesInBooksService = new ImsOrganizationModulesInBooksService();
    }

    /**
     * Fetch role list
     *
     * @param Request $request
     * @param bool $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $sortBy = $request->input('sort_by') ?: 'organization_id';
            $orderBy = $request->input('order_by') ? strtolower($request->input('order_by')) : 'asc';
            return response()->json($this->imsOrganizationModulesInBooksService->list($sortBy, $orderBy, $request->input('view')));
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
     * Add a new role
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        try {
            return response()->json([
                "message" => $this->imsOrganizationModulesInBooksService->store($request->all()),
//                "message" => "Modules Permissions created successfully."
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
            return response()->json($this->imsOrganizationModulesInBooksService->edit((int)$id));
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
     * @param Request $request
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        try {
            $this->imsOrganizationModulesInBooksService->update($request->all(), $id);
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
            $this->imsOrganizationModulesInBooksService->destroy((int)$id);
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

    /**
     * Get current user role
     * @return \Illuminate\Http\JsonResponse
     */
    public function currentUserRoles()
    {
        try {
            return response()->json($this->imsOrganizationModulesInBooksService->currentUserRoles());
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
