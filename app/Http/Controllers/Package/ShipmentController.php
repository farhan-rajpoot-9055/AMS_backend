<?php
namespace App\Http\Controllers\Package;

use App\Http\Controllers\Controller;
use App\Http\Requests\SendMailRequest;
use DB;
use App\Services\Package\ShipmentService;
use App\Http\Requests\Package\ShipmentRequest;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ShipmentController extends Controller
{
    protected $shipmentService;
    /**
     * shipmentcontroller constractor
     */
    public function __construct()
    {
        $this->shipmentService = new ShipmentService;
    }

    /**
     * get data for shipment create
     * api: get/ shipments/create
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function create()
    {
        try {
            $salesOrderId = request()->salesOrderId ? request()->salesOrderId : null;
            $package_id = request()->package_id ? request()->package_id : null;
            return response()->json($this->shipmentService->getCreateData($salesOrderId,$package_id));
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }
        catch(\Exception $e) {
            if(config('app.debug')){
                 return response()->json([ 'message' => $e->getMessage(), 'trace'=> $e->getTrace() ], 500);
            }
            return response()->json( ["message" => "Oops! Something went wrong."], 500 );
        }
    }

    /**
     * shipment store
     * api: post/ shipments
     *
     * @param ShipmentRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store( ShipmentRequest $request)
    {
        try {
            $shipment = $this->shipmentService->store($request->all());
            return response()->json([ "message"=>"Shipment created successfully.","data"=> $shipment]);
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }
        catch (\PDOException $e) {
            DB::rollBack();
            if(config('app.debug')){
                 return response()->json(['message' => $e->getMessage(), 'trace'=> $e->getTrace()], 500);
            }
            return response()->json( ["message" => "Oops! Something went wrong."], 500 );
        }
        catch(\Exception $e) {
            if(config('app.debug')){
                 return response()->json([ 'message' => $e->getMessage(), 'trace'=> $e->getTrace() ], 500);
            }
            return response()->json( [ "message" => "Oops! Something went wrong."], 500 );
        }
    }

    /**
     * get shipment detail
     * api: get/ shipments/{$packageId}
     *
     * @param integer $packageId
     * @return \Illuminate\Http\JsonResponse
     */
    public function show( $packageId )
    {
        try {
            $shipment = $this->shipmentService->show($packageId);
            return response()->json( ["data" => $shipment] );
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }
        catch(\Exception $e) {
            if(config('app.debug')){
                 return response()->json([ 'message' => $e->getMessage(), 'trace'=> $e->getTrace() ], 500);
            }
            return response()->json( ["message" => "Oops! Something went wrong."], 500 );
        }
    }


    /**
     * delete shipment
     * api: delete/ shipments/{$packageId}
     *
     * @param integer $packageId
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy( $packageId )
    {
        try {
            if ($this->shipmentService->destroy( $packageId)) {
                return response()->json(['message' => 'Shipment deleted successfully.']);
            }
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }
        catch (\PDOException $e) {
            DB::rollBack();
            if(config('app.debug')){
                 return response()->json(['message' => $e->getMessage(), 'trace'=> $e->getTrace()], 500);
            }
            return response()->json( ["message" => "Oops! Something went wrong."], 500 );
        }
        catch (\Exception $e) {
            if (config('app.debug')) {
                return response()->json(['message' => $e->getMessage(), 'trace' => $e->getTrace()], 500);
            }
            return response()->json(["message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * shipment deliver
     * api: put/ shipments/deliver/{$packageId}
     *
     * @param integer $packageId
     * @return \Illuminate\Http\JsonResponse
     */
    public function deliver( $packageId )
    {
        try {
            $this->shipmentService->deliver( $packageId );
            return response()->json([ "message"=>"Shipment delivered successfully."]);

        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }
        catch (\PDOException $e) {
            DB::rollBack();
            if(config('app.debug')){
                 return response()->json(['message' => $e->getMessage(), 'trace'=> $e->getTrace()], 500);
            }
            return response()->json([ "message" => "Oops! Something went wrong."], 500);
        }
        catch(\Exception $e) {
            if(config('app.debug')){
                 return response()->json(['message' => $e->getMessage(), 'trace'=> $e->getTrace()], 500);
            }
            return response()->json([ "message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * shipment undeliver
     * api: put/ shipments/undeliver/{$packageId}
     *
     * @param integer $packageId
     * @return \Illuminate\Http\JsonResponse
     */
    public function undeliver( $packageId )
    {
        try {
            $this->shipmentService->undeliver( $packageId );
            return response()->json([ "message"=>"Shipment undelivered successfully."]);

        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }
        catch (\PDOException $e) {
            DB::rollBack();
            if(config('app.debug')){
                 return response()->json(['message' => $e->getMessage(), 'trace'=> $e->getTrace()], 500);
            }
            return response()->json([ "message" => "Oops! Something went wrong."], 500);
        }
        catch(\Exception $e) {
            if(config('app.debug')){
                 return response()->json(['message' => $e->getMessage(), 'trace'=> $e->getTrace()], 500);
            }
            return response()->json([ "message" => "Oops! Something went wrong."], 500);
        }
    }

    /**
     * PDF generate
     *
     * @param integer $id
     * @param Request $request
     * @return JsonResponse
     */
    public function pdf(Request $request, $id)
    {
        try {
            if($request->get('download') == true){
                return response()->json('data:application/pdf;base64,'.base64_encode($this->shipmentService->pdf($id,'pdf')));
            }else{
                return response()->json(base64_encode($this->shipmentService->pdf($id,'pdf')));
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
     * Print generate
     *
     * @param integer $id
     * @return JsonResponse
     */
    public function print($id)
    {
        try {
            return response()->json($this->shipmentService->pdf($id,'print'));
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
     * Ready mail
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     * @throws \Throwable
     */
    public function readyMail($id)
    {
        try {
            return response()->json($this->shipmentService->readyMail($id));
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
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendMail(SendMailRequest $request, $id)
    {
        try {
            $this->shipmentService->sendMail(
                $id,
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
}
