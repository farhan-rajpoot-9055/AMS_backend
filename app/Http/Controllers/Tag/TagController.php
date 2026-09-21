<?php

namespace App\Http\Controllers\Tag;

use App\Http\Controllers\Controller;
use App\Services\Tag\TagService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TagController extends Controller
{
    private $tagService;

    public function __construct()
    {
        $this->tagService = new TagService;
    }

    /**
     * Get all Tags of an organization
     * api: get/ tags
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $sortBy = $request->input('sort_by') ?: 'name';
            $orderBy = $request->input('order_by') ? strtolower($request->input('order_by')) : 'asc';
            $view = $request->input('view') ?$request->input('view'): null;
            $search = request()->search ? request()->search : null;
            return response()->json($this->tagService->listTags($sortBy, $orderBy, $view, $search));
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
     * Create a new Tag of an organization
     * api: post/ tags
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request)
    {
        try {
            return response()->json([
                'message' => 'Tag created successfully.',
                'data' => $this->tagService->store($request->all())
            ]);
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
     * Get a specific Tag of an organization
     * api: get/ tags/{id}
     *
     * @param integer $tagId
     * @return JsonResponse
     */
    public function show($tagId)
    {
        try {
            return response()->json($this->tagService->show((int)$tagId));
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
     * Get a specific Tag of an organization for editing
     * api: get/ tags/{id}/edit
     *
     * @param integer $tagId
     * @return JsonResponse
     */
    public function edit($tagId)
    {
        try {
            return response()->json($this->tagService->getEditData((int)$tagId));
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
     * Update a specific Tag of an organization
     * api: put/ tags/{id}
     *
     * @param Request $request
     * @param integer $tagId
     * @return JsonResponse
     */
    public function update(Request $request, $tagId)
    {
        try {
            $this->tagService->update($request->all(), (int)$tagId);
            return response()->json(['message' => 'Tag updated successfully.']);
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
     * Delete a specific Tag of an organization
     * api: delete/ tags/{id}
     *
     * @param integer $tagId
     * @return JsonResponse
     */
    public function destroy($tagId)
    {
        try {
            $this->tagService->destroy((int)$tagId);
            return response()->json(['message' => 'Tag deleted successfully.']);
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
     * Tag mark as active
     * api: put/ tags/{id}/active
     *
     * @param integer $tagId
     * @return JsonResponse
     */
    public function markAsActive($tagId)
    {
        try {
            return response()->json([
                'message' => 'Tag Active successfully.',
                'data'=>$this->tagService->markAsActiveOrInactive((int)$tagId, 'active')
            ]);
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
     * Tag mark as inactive
     * api: put/ tags/{id}/inactive
     *
     * @param integer $tagId
     * @return JsonResponse
     */
    public function markAsInactive($tagId)
    {
        try {
            return response()->json([
                'message' => 'Tag Inactive successfully.',
                'data'=>$this->tagService->markAsActiveOrInactive((int)$tagId, 'inactive')
            ]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

}
