<?php
namespace App\Http\Controllers\Package;


use App\Http\Controllers\Controller;
use App\Services\AttachmentService;
use App\Services\Package\PackageImportExportService;
use App\Http\Requests\Attachment\AttachmentCreateRequest;
use App\Traits\AttachmentLimitTrait;
use Illuminate\Http\Request;
use PDF;
use App\Traits\PackagePdfTrait;
use App\Services\Package\PackageService;
use App\Http\Requests\Package\PackageCreateRequest;
use App\Http\Requests\Package\PackageUpdateRequest;
use Symfony\Component\HttpKernel\ExceptionHttpException;
use App\Http\Requests\Package\PackageBulkDeleteRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\SendMailRequest;
use App\Http\Requests\Package\PackageExportRequest;
use App\Http\Requests\Package\PackageExportCurrentViewRequest;
use Illuminate\Http\JsonResponse;
use Exception;
use PDOException;

class PackageController extends Controller
{

    use AttachmentLimitTrait;
    protected $packageService;
    protected $packageImportExportService;
    protected $attachmentService;
    /**
     * packageController constractor
     */
    public function __construct()
    {
        $this->packageService = new PackageService;
        $this->packageImportExportService = new PackageImportExportService;
        // $this->attachmentService = new AttachmentService();
    }
    
    public function create()
    {
        // return 'hello';
        try {
            return response()->json($this->packageService->getCreateData());
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch(\Exception $e) {
            if(config('app.debug')){
                 return response()->json([ 'message' => $e->getMessage(), 'trace'=> $e->getTrace() ], 500);
            }
            return response()->json( ["message" => "Oops! Something went wrong."], 500 );
        }
    }

    public function store(PackageCreateRequest $request)
    {
        try {
            $package = $this->packageService->store($request->all());
            return response()->json(["message" => "Package created successfully.", "data" => $package]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * get package list
     * api: get/ packages
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        try {
            $view = (int)request()->view ?: 20;
            $orderBy = request()->order_by ? strtolower(request()->order_by) : 'desc';
            $filter = request()->filter ?: 'all';
            $sortBy = request()->sort_by ?: 'created_at';
            $search = request()->search ? request()->search : null;
            $page = request()->page ? request()->page : 1;
            $start = (isset(request()->start) && request()->start) ? request()->start : null;
            $end = (isset(request()->end) && request()->end) ? request()->end : null;
            $contact = (isset(request()->contactId) && request()->contactId) ? request()->contactId : null;
            return response()->json($this->packageService->list($filter, $sortBy, $orderBy, $view, $page, $search, $start, $end, $contact));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * get package details
     * api: get/ packages/{id}
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            return response()->json($this->packageService->show($id));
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
     * get data for package edit
     * api: put/ packages/{id}
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function edit($id)
    {
        try {
            return response()->json($this->packageService->getEditData($id));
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
     * package update
     * api: put/ packages/{id}
     *
     * @param PackageUpdateRequest $request
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        try {
            $this->packageService->update($request->all(), $id);
            return response()->json(["message" => "package updated successfully."]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * PDF generate
     *
     * @param integer $packageId
     * @param Request $request
     * @return JsonResponse
     */
    public function pdf(Request $request, $packageId)
    {
        try {
            if($request->get('download') == true){
                return response()->json('data:application/pdf;base64,'.base64_encode($this->packageService->pdf($packageId, 'pdf')));
            }else{
                return response()->json(base64_encode($this->packageService->pdf($packageId, 'pdf')));
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }
    /**
     * PDF generate and store Jpg
     *
     * @param integer $packageId
     * @return JsonResponse
     */
    public function pdfMobile($packageId)
    {
        try {

            return response()->json($this->packageService->pdfMobile($packageId));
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
     * Printed Jpg delete
     *
     * @param integer $id
     * @param string $folderdate
     * @return JsonResponse
     */
    public function pdfMobileDelete($id, $folderdate)
    {
        try {
            return response()->json($this->packageService->pdfMobileDelete($id, $folderdate));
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
     * Print generate
     *
     * @param integer $packageId
     * @return \Illuminate\Http\JsonResponse
     */
    public function print($packageId)
    {
        try {
            return response()->json($this->packageService->pdf($packageId, 'print'));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * package delete 
     * api: delete/ packages/{id}
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $this->packageService->destroy((int)$id);
            return response()->json(['message' => 'Package deleted successfully.']);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * package bulk delete
     * api: delete/ packages
     *
     * @param PackageBulkDeleteRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function bulkDestroy(PackageBulkDeleteRequest $request)
    {
        try {
            return response()->json($this->packageService->bulkDestroy($request->all()));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\PDOException $e) {
            DB::rollBack();
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Ready mail
     *
     * @param integer $packageId
     * @return \Illuminate\Http\JsonResponse
     * @throws \Throwable
     */
    public function readyMail($packageId)
    {
        try {
            return response()->json($this->packageService->readyMail($packageId));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    /**
     * Sent mail
     *
     * @param SendMailRequest $request
     * @param integer $packageId
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendMail(SendMailRequest $request, $packageId)
    {
        try {
            $this->packageService->sendMail(
                $packageId,
                $request->input('email'),
                $request->input('subject'),
                $request->input('body'),
                $request->input('cc'),
                $request->input('files'),
                json_decode($request->input('defaultFileStatus'))
            );
            return response()->json('Sent',200);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }

    public function export( PackageExportRequest $request){
        try {
            return response()->json(
                $this->packageImportExportService->export(
                    strtolower($request->input('filter')),
                    $request->input('starting_date'),
                    $request->input('ending_date')
                )
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => "Oops! Something went wrong."], 500);
        }
    }

    public function exportCurrentView( PackageExportCurrentViewRequest $request){
        try {
            return response()->json(
                $this->packageImportExportService->exportCurrentView(
                    $request->input('package_ids')
                )
            );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * Create new package attachments
     *
     * @param AttachmentCreateRequest $request
     * @return JsonResponse
     */
    public function storeAttachments(AttachmentCreateRequest $request)
    {
        try {
            $subjectId = $request->input('subjectId');
            $countAttachments = $this->checkAttachmentLimit($subjectId, 'package', request()->get('_current_user')->current_organization_id);
            if(!$countAttachments['status']){
                abort(403,$countAttachments['message']);
            }
            $files = $request->input('files');
            $size = filesize($files[0]);
            $file_original_name = $files[0]->getClientOriginalName();
            $name = ($request->input('name'))  ? $request->input('name') : null;
            $file = [
                'file' => $files[0],
                'size' => $size,
                'name' => $file_original_name
              ];
            return response()->json([
                'message' => 'Attachment uploaded successfully.',
                'data' => $this->attachmentService->store([$file], $subjectId, 'package', $name)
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
     * download package attachment
     * api: get/ package/{id}/download-attachment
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
     * download package attachment
     * api: get/ packages/{id}/download-all
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function downloadAllAttachments($id)
    {
        try {
            return response()->json($this->attachmentService->downloadAllFiles((int)$id, 'package'));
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
     * delete packages attachment
     * api: delete/ packages/attachment/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroyAttachment($id)
    {
        try {
            $this->attachmentService->destroy((int)$id);
            return response()->json(['message' => 'Package Attachment deleted successfully.']);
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
     * delete packages all attachment
     * api: delete/ packages/attachment/delete_all/{id}
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function destroyAllAttachments($id)
    {
        try {
            $this->attachmentService->destroyAll((int)$id, 'package');
            return response()->json(['message' => 'Package all attachments deleted successfully.']);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        } catch (Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(['message' => __('response.catch')], 500);
        }
    }
    public function pdftoimage(){
        return 'hello';
    }
}
