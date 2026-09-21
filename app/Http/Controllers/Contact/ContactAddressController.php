<?php

namespace App\Http\Controllers\Contact;

use App\Http\Controllers\Controller;
use App\Http\Requests;
use App\Http\Requests\Contact\ContactAddressCreateRequest;
use App\Http\Requests\Contact\ContactAddressUpdateRequest;
use App\Services\ContactAddressService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ContactAddressController extends Controller
{
    private $contactAddressService;

    public function __construct()
    {
        $this->contactAddressService = new ContactAddressService;
    }

    /**
     * Get all contact addresses
     *
     * @param integer $contactId
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request, $contactId)
    {
        try {
            return response()->json(
                $this->contactAddressService->list((int)$contactId, $request->input('view'))
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Get create data for contact addresses creation
     *
     * @param integer $contactId
     * @return JsonResponse
     */
    public function create($contactId)
    {
        try {
            return response()->json($this->contactAddressService->getCreateData((int)$contactId));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Create a new contact address
     *
     * @param ContactAddressCreateRequest $request
     * @param integer $contactId
     * @return JsonResponse
     */
    public function store(ContactAddressCreateRequest $request, $contactId)
    {
        try {
            return response()->json(
                [
                    'message' => 'Contact address created successfully.',
                    'data' => $this->contactAddressService->store($request->all(), (int)$contactId)
                ]
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Get a specific contact address of an organization
     *
     * @param integer $contactId
     * @param integer $contactAddressId
     * @return JsonResponse
     */
    public function show($contactId, $contactAddressId)
    {
        try {
            return response()->json($this->contactAddressService->show((int)$contactId, (int)$contactAddressId));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Get a specific contact address of an organization for editing
     *
     * @param integer $contactId
     * @param integer $contactAddressId
     * @return JsonResponse
     */
    public function edit($contactId, $contactAddressId)
    {
        try {
            return response()->json($this->contactAddressService->getEditData((int)$contactId, (int)$contactAddressId));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Update a specific contact address of an organization
     *
     * @param ContactAddressUpdateRequest $request
     * @param integer $contactId
     * @param integer $contactAddressId
     * @return JsonResponse
     */
    public function update(ContactAddressUpdateRequest $request, $contactId, $contactAddressId)
    {
        try {
            $data = $this->contactAddressService->update($request->all(), (int)$contactId, (int)$contactAddressId);

            return response()->json(['message' => 'Contact address updated successfully.','contact_address' => $data]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }

    }

    /**
     * Delete a specific contact address of an organization
     *
     * @param integer $contactId
     * @param integer $contactAddressId
     * @return JsonResponse
     */
    public function destroy($contactId, $contactAddressId)
    {
        try {
            $data = $this->contactAddressService->destroy((int)$contactId, (int)$contactAddressId);

            return response()->json(['message' => 'Contact address deleted successfully.','contact_address' => $data]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Mark additional address as billing or shipping address
     *
     * @param integer $contactId
     * @param integer $contactAddressId
     * @param string $markType
     * @return JsonResponse
     */
    public function markAs($contactId, $contactAddressId, $markType)
    {
        try {
            DB::beginTransaction();

            $this->contactAddressService->markAs((int)$contactId, (int)$contactAddressId, $markType);

            DB::commit();

            return response()->json(['message' => 'Contact address type updated successfully.']);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => __('response.catch')], 500);
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

}
