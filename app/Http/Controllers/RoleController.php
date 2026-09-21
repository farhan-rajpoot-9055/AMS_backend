<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Organization\OrganizationUser;
use App\Http\Requests;
use App\Services\Role\RoleService;
use Illuminate\Http\Request;
use DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Http\Requests\Role\AddRoleFormRequest;
use App\Http\Requests\Role\UpdateRoleFormRequest;

class RoleController extends Controller
{
    /**
     * @var RoleService
     */
    private $roleService;

    /**
     * RoleController constructor.
     */
    public function __construct()
    {
        $this->roleService = new RoleService();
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
            $sortBy = $request->input('sort_by') ?: 'name';
            $orderBy = $request->input('order_by') ? strtolower($request->input('order_by')) : 'asc';
            $search = $request->input('search') ? $request->input('search') : null;
            return response()->json($this->roleService->list($sortBy, $orderBy, $request->input('view'), $search));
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
     * Fetch data required for create
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function create()
    {
        try {
            return response()->json($this->roleService->create());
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
     * @param AddRoleFormRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(AddRoleFormRequest $request)
    {

        try {
            return response()->json([
                "data" => $this->roleService->store($request->all()),
                "message" => "Role created successfully."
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
            return response()->json($this->roleService->edit((int)$id));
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
     * Update a role
     *
     * @param UpdateRoleFormRequest $request
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(UpdateRoleFormRequest $request, $id)
    {
        try {
            $this->roleService->update($request->all(), $id);
            return response()->json([
                "message" => "Role updated successfully."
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
            $this->roleService->destroy((int)$id);
            return response()->json([
                "message" => "Role deleted successfully."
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
            return response()->json($this->roleService->currentUserRoles());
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
