<?php

namespace App\Http\Controllers\Contact;

use App\Http\Controllers\Controller;
use App\Http\Requests;
use App\Http\Requests\Contact\ContactPersonCreateRequest;
use App\Http\Requests\Contact\ContactPersonUpdateRequest;
use App\Services\ContactPersonService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ContactPersonController extends Controller
{
    private $contactPersonService;

    public function __construct()
    {
        $this->contactPersonService = new ContactPersonService;
    }

    /**
     * Get all contact persons of an organization
     *
     * @param integer $contactId
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request, $contactId)
    {
        try {
            $sortBy = $request->input('sort_by') ?: 'created_at';
            $orderBy = $request->input('order_by') ? strtolower($request->input('order_by')) : 'desc';

            return response()->json($this->contactPersonService->list((int)$contactId, $sortBy, $orderBy, $request->input('view')));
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
     * Create a new contact person of an organization
     *
     * @param ContactPersonCreateRequest $request
     * @param integer $contactId
     * @return JsonResponse
     */
    public function store(ContactPersonCreateRequest $request, $contactId)
    {
        try {
            return response()->json(
                [
                    'message' => 'Contact person created successfully.',
                    'data' => $this->contactPersonService->store($request->all(), (int)$contactId)
                ]
            );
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
     * Get a specific contact person of an organization
     *
     * @param integer $contactId
     * @param integer $contactPersonId
     * @return JsonResponse
     */
    public function show($contactId, $contactPersonId)
    {
        try {
            return response()->json($this->contactPersonService->show((int)$contactId, (int)$contactPersonId));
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
     * Get a specific contact person of an organization for editing
     *
     * @param integer $contactId
     * @param integer $contactPersonId
     * @return JsonResponse
     */
    public function edit($contactId, $contactPersonId)
    {
        try {
            return response()->json($this->contactPersonService->getEditData((int)$contactId, (int)$contactPersonId));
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
     * Update a specific contact person of an organization
     *
     * @param ContactPersonUpdateRequest $request
     * @param integer $contactId
     * @param integer $contactPersonId
     * @return JsonResponse
     */
    public function update(ContactPersonUpdateRequest $request, $contactId, $contactPersonId)
    {
        try {
            $data = $this->contactPersonService->update($request->all(), (int)$contactId, (int)$contactPersonId);

            return response()->json(['message' => 'Contact person updated successfully.','contact_person' => $data]);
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
     * Delete a specific contact person of an organization
     *
     * @param integer $contactId
     * @param integer $contactPersonId
     * @return JsonResponse
     */
    public function destroy($contactId, $contactPersonId)
    {
        try {
            $data = $this->contactPersonService->destroy((int)$contactId, (int)$contactPersonId);
            return response()->json(['message' => 'Contact person deleted successfully.','contact_person' => $data]);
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
     * Make primary contact person
     *
     * @param integer $contactId
     * @param integer $contactPersonId
     * @return JsonResponse
     */
    public function makePrimaryContact($contactId, $contactPersonId)
    {
        try {
            DB::beginTransaction();

            $this->contactPersonService->makePrimary((int)$contactId, (int)$contactPersonId);

            DB::commit();

            return response()->json(['message' => 'Primary contact changed successfully.']);
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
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
