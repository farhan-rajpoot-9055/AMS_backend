<?php

namespace App\Http\Controllers\Item;

use App\Http\Controllers\Controller;
use App\Http\Requests;
use App\Http\Requests\Item\AddItemFormRequest;
use App\Http\Requests\Item\BulkItemStatusChangeFormRequest;
use App\Http\Requests\Item\ItemBulkDeleteRequest;
use App\Http\Requests\Item\ItemExportRequest;
use App\Http\Requests\Item\ItemExportCurrentViewRequest;
use App\Http\Requests\Item\ItemImageUpdateRequest;
use App\Http\Requests\Item\ItemImportHeaderRequest;
use App\Http\Requests\Item\ItemImportRequest;
use App\Http\Requests\Item\UpdateItemFormRequest;
use App\Http\Requests\Item\AddPrimaryImageRequest;
use App\Http\Requests\NotesUpdateRequest;
use App\Models\Attachment;
use App\Models\Invoice\Invoice;
use App\Models\Item\Item;
use App\Services\Account\AccountGroupService;
use App\Services\AttachmentService;
use App\Services\CheckLimitService;
use App\Services\Item\ItemImportExportService;
use App\Services\Item\ItemService;
use App\Traits\AttachmentLimitTrait;
use App\Traits\CSVTraits;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use App\Http\Requests\Attachment\AttachmentCreateRequest;

class ItemController extends Controller
{
    use CSVTraits;
    use AttachmentLimitTrait;

    private $itemService;
    private $itemImportExportService;
    private $accountGroupService;
    private $checkLimitService;
    protected $attachmentService;

    /**
     * ItemController constructor.
     */
    public function __construct()
    {
        $this->itemService = new ItemService();
        $this->itemImportExportService = new ItemImportExportService();
        $this->accountGroupService = new AccountGroupService();
        $this->checkLimitService = new CheckLimitService();
        $this->attachmentService = new AttachmentService();
    }

    /**
     * Fetch list of items
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $sortBy = $request->input('sort_by') ?: 'created_at';
            $orderBy = strtolower($request->input('order_by')) != 'desc' ? 'asc' : 'desc';
            $stockStatus = strtolower($request->input('stock_status')) ?: 'all';
            $screenResolution = $request->input('resolution');
//            if (!in_array($stockStatus, ['lowstock', 'outofstock', 'inventory', 'noninventory', 'services', 'active', 'inactive', 'all', 'tracked', 'untracked', 'market_place', 'woocom', 'books', 'ims'])) {
//
//                $stockStatus = 'all';
//            }
            $search = $request->input('search') ? $request->input('search') : null;
            $type = $request->input('type') ? $request->input('type') : 'all';
            $status = $request->input('status') ? $request->input('status') : 'all';
            $category_id = $request->input('category_id') ;
            $page = $request->input('page') ? $request->input('page') : null;
            $isApplied = request()->is_applied;
            return response()->json($this->itemService->list($sortBy, $orderBy, $stockStatus, $type, $status, $category_id, (int)$request->input('view'), $search, $page,$screenResolution, $isApplied));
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
     * Get form data required for adding a new item
     *
     * @return JsonResponse
     */
    public function create()
    {
        try {
            $status = $this->checkItemsLimits('create');
            if($status['status']) {
                return response()->json($this->itemService->getCreateData());
            } else {
                return response()->json($status, 400);
            }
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
     * Add a new item
     *
     * @param AddItemFormRequest $request
     * @return JsonResponse
     */
    public function store(AddItemFormRequest $request)
    {
        try {
            $status = $this->checkItemsLimits('store');
            if($status['status']) {
                if(isset($request->is_cloned) && $request->is_cloned== true){
                    $message = "Product cloned successfully.";
                }else{
                    $message = "Product created successfully.";
                }
                return response()->json([
                    "message" => $message,
                    "data" => $this->itemService->store($request->all())
                ]);
            } else {
                return response()->json($status, 400);
            }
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
     *
     *
     * @param $id
     * @return JsonResponse
     */
    public function show($id)
    {
        try {
            return response()->json($this->itemService->show((int)$id));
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
     * Product marketing content (name, SKU, price, description, image url)
     * for the frontend to use when sharing a product via WhatsApp.
     *
     * @param $id
     * @return JsonResponse
     */
    public function whatsappShareContent($id)
    {
        try {
            return response()->json(['data' => $this->itemService->getWhatsappShareContent((int)$id)]);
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
     * Get form data required for item edit
     *
     * @param $id
     * @return JsonResponse
     */
    public function edit($id)
    {
        try {
            return response()->json($this->itemService->getEditData((int)$id));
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
     * Update an item
     *
     * @param UpdateItemFormRequest $request
     * @param $id
     * @return JsonResponse
     */
    public function update(UpdateItemFormRequest $request, $id)
    {
        try {
            $this->itemService->update($request->all(), (int)$id);
            return response()->json([
                "message" => "Product updated successfully."
            ]);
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
     * Delete an item
     *
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->itemService->destroy((int)$id);
            return response()->json([
                "message" => "Product deleted successfully."
            ]);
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
     * Item Bulk delete
     *
     * @param ItemBulkDeleteRequest $request
     * @return JsonResponse
     */
    public function bulkDestroy(ItemBulkDeleteRequest $request)
    {
        try {
            return response()->json($this->itemService->bulkDestroy($request->ids));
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
     *
     *
     * @param $id
     * @return JsonResponse
     */
    public function itemAdjustmentDetails($id)
    {
        try {
            return response()->json($this->itemService->adjustmentDetails((int)$id));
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
     * Get transaction history
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function transaction($id)
    {
        try {
            $stockStatus = request()->filter ? strtolower(request()->filter) : 'sales_order';
            $status = request()->status ? strtolower(request()->status) : 'all';
            $page = request()->input('page') ? request()->input('page') : null;
            return response()->json($this->itemService->transaction((int)$id, $stockStatus, $status,(int)request()->input('view'),$page));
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
     * Get form data required for item clone
     *
     * @param $id
     * @return JsonResponse
     */
    public function getCloneItemData($id)
    {
        try {
            $status = $this->checkItemsLimits('create');
            if($status['status']) {
                return response()->json($this->itemService->getEditData((int)$id,'clone'));
            } else {
                return response()->json($status, 400);
            }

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
     * update item images
     *
     * @param ItemImageUpdateRequest $request
     * @param integer $id
     * @return JsonResponse
     */
    public function itemImageUpdate(ItemImageUpdateRequest $request, $id)
    {
        try {
            $itemImages = $this->itemService->itemImageUpdate($request->all(), (int)$id);
            return response()->json([
                "message" => "Product images updated successfully.",
                "data" => $itemImages
            ]);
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
            return response()->json($this->itemService->markAsActiveOrInactive((int)$id, 'active'));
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
     * mark selected items as active
     *
     * @param BulkItemStatusChangeFormRequest $request
     * @return JsonResponse
     */
    public function bulkMarkAsActive(BulkItemStatusChangeFormRequest $request)
    {
        try {
            return response()->json($this->itemService->bulkMarkAsActiveOrInactive($request->input('ids'), 'active'));
            //return response()->json(["message" => "Marked as active .But No Action on IMS Items"]);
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
            return response()->json($this->itemService->markAsActiveOrInactive((int)$id, 'inactive'));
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
     * mark selected items as inactive
     *
     * @param BulkItemStatusChangeFormRequest $request
     * @return JsonResponse
     */
    public function bulkMarkAsInactive(BulkItemStatusChangeFormRequest $request)
    {
        try {
            return response()->json($this->itemService->bulkMarkAsActiveOrInactive($request->input('ids'), 'inactive'));
            //return response()->json(["message" => "Marked as inactive."]);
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
     * Export Items
     *
     * @param ItemExportRequest $request
     * @return JsonResponse
     */
    public function export(ItemExportRequest $request)
    {
        try {
            return response()->json(
                $this->itemImportExportService->export(
                    strtolower($request->input('stock_status')),
                    $request->input('starting_date'),
                    $request->input('ending_date')
                )
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Export Current View Items
     *
     * @param ItemExportCurrentViewRequest $request
     * @return JsonResponse
     */
    public function exportCurrentView(ItemExportCurrentViewRequest $request)
    {
        try {
            return response()->json(
                $this->itemImportExportService->exportCurrentView(
                    $request->input('item_ids')
                )
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Return CSV file headers and necessary labels
     *
     * @param ItemImportHeaderRequest $request
     * @return string JSON
     */
    public function importHeader(ItemImportHeaderRequest $request)
    {
        try {
            $importHead = $this->itemImportExportService->importHeader($request->file('file'),$request->input('importType'));

            if($importHead["csvHeaders"][0] == null){
                return response()->json(['message' => 'Column Headers are not added in file, please add properly in csv file'], 400);
            }
            //return response()->json($this->itemImportExportService->importHeader($request->file('file')));
            return response()->json($importHead);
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
     * Import summary preview
     *
     * @param ItemImportRequest $request
     * @return string JSON
     */
    public function importPreview(ItemImportRequest $request)
    {
        try {
            return response()->json(
                $this->itemImportExportService->importPreview(
                    $this->csvToArray($request->file('file'), $request->input('importType')),
                    json_decode($request->input('map'), true),
                    $request->input('duplicate'),
                    $request->input('importType')
                )
            );
        } catch (HttpException $e) {
            return response()->json(['message' => str_replace('Undefined index:', 'Missing column:', $e->getMessage())], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => str_replace('Undefined index:', 'Missing column:', $e->getMessage()), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Import CSV and save to database
     *
     * @param ItemImportRequest $request
     * @return string JSON
     */
    public function import(ItemImportRequest $request)
    {
        try {
            $status = $this->checkItemsLimits('create');
            if($status['status']) {
                DB::beginTransaction();

                $data = $this->itemImportExportService->import(
                    $this->csvToArray($request->file('file'), $request->input('importType')),
                    json_decode($request->input('map'), true),
                    $request->input('duplicate'),
                    $request->input('importType')
                );
                DB::commit();

                if ($data['imported'] == 0) {
                    abort(400, 'No items were imported.');
                }

                return response()->json([
                    'message' => 'Items imported successfully.',
                    'data' => $data
                ]);
            } else {
                return response()->json($status, 400);
            }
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

    /**
     * generate sku
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function skuGenerate()
    {
        try {
            return response()->json($this->itemService->skuGenerate());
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
     * Returns list of account groups specified by type [either sales or purchase account groups]
     * @param Request $request
     * @return JsonResponse
     */
    public function accountGroupList(Request $request)
    {
        try {
            return response()->json(!in_array(strtolower($request->type), ['sales', 'purchase']) ?
                [] :
                $this->accountGroupService->list($request->type));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    public function checkItemsLimits ($type)
    {
        $status = $this->checkLimitService->checkLimit('items', $type);
        return $status;
    }

    /**
     * Add item primary_image
     *
     * @param AddPrimaryImageRequest $request
     * @return JsonResponse
     */
    public function set_primary_image(AddPrimaryImageRequest $request)
    {
        try {
            return response()->json([
                "message" => "Product primary image added successfully.",
                "data" => $this->itemService->set_primary_image($request->all())
            ]);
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
     * Update an item note
     *
     * @param Request $request
     * @param $id
     * @return JsonResponse
     */
    public function updateProductNote(NotesUpdateRequest $request, $id)
    {
        try {
            $this->itemService->updateProductNote($request->all(), (int)$id);
            return response()->json([
                "message" => "Product note updated successfully."
            ]);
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
     * Update items category
     *
     * @param Request $request
     * @param $id
     * @return JsonResponse
     */
    public function bulkCategoryAssign(Request $request)
    {
        try {
            $this->itemService->bulkCategoryAssign($request->all());
            return response()->json([
                "message" => "Product updated successfully."
            ]);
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
     * Create new Item attachments
     *
     * @param AttachmentCreateRequest $request
     * @return JsonResponse
     */
    public function storeAttachments(AttachmentCreateRequest $request)
    {
        try {
            $subjectId = $request->input('subjectId');
            $item = Item::where('id',$subjectId)->first();
            if(config('constants.IMS_DATA_EDIT') == false) {
                if ($item->platform_type == 'ims') {
                    abort(403, "you cannot upload attachment against IMS item");
                }
            }
            // check if item had already attached 10 attachments
            $countAttachments = $this->checkAttachmentLimit($item->id, 'item', $item->organization_id);
            if(!$countAttachments['status']){
                abort(403,$countAttachments['message']);
            }
            $files = $request->input('files');
            $name = ($request->input('name'))  ? $request->input('name') : null;
            $size = filesize($files[0]);
            $file_original_name = $files[0]->getClientOriginalName();
            $file = [
                'file' => $files[0],
                'size' => $size,
                'name' => $file_original_name
              ];
            return response()->json([
                'message' => 'Attachment uploaded successfully.',
                'data' => $this->attachmentService->store([$file], $subjectId, 'item', $name)
            ]);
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
     * download Item attachment
     * api: get/ items/{attachment_id}/download-attachment
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function downloadAttachment($id)
    {
        try {
            return response()->json($this->attachmentService->downloadFile((int)$id));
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
     * download Item attachment
     * api: get/ items/{item_id}/download-all
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function downloadAllAttachments($id)
    {
        try {
            return response()->json($this->attachmentService->downloadAllFiles((int)$id, 'item'));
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
     * delete Item attachment
     * api: delete/ Item/attachment/{attachment_id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroyAttachment($id)
    {
        try {
            $this->attachmentService->destroy((int)$id);
            return response()->json(['message' => 'Product Attachment deleted successfully.']);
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
     * delete bills all attachment
     * api: delete/ items/attachment/delete_all/{item_id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroyAllAttachments($id)
    {
        try {
            $this->attachmentService->destroyAll((int)$id, 'item');
            return response()->json(['message' => 'Product all attachments deleted successfully.']);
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

