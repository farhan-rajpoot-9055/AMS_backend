<?php

namespace App\Services\SalesReturn;

use App\Models\ImportExportLog;
use App\Models\SalesReturn\CreditNotes;
use App\Models\Warehouse;
use App\Services\ActivityLogService;
use App\Traits\CSVTraits;


class CreditNotesImportExportService
{
    use CSVTraits;

     private $activityLogService;

    public function __construct()
    {
        $this->activityLogService = new ActivityLogService();
    }

    /**
     * Export invoice
     *
     * @param string $filter
     * @param null|string $startingDate
     * @param null|string $endingDate
     * @return string
     */
    public function export($filter, $startingDate = null, $endingDate = null)
    {
        $organization_id = request()->_current_user->current_organization_id;
        $allCreditNotes = [];
        $importLog = ImportExportLog::createLog('export', 'credit_notes', date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        $creditNotes = CreditNotes::where('organization_id', $organization_id);
        if ($filter == 'custom') {
            $creditNotes = $creditNotes->whereBetween('credit_note_date', [$startingDate, $endingDate]);
        }
        $countCreditNotes = (clone $creditNotes)->count();
        if ($countCreditNotes == 0) {
            $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'description' => 'There are no credit notes to export.']);
            abort(422, 'There are no credit notes to export.');
        }
        $creditNotes->with([
            'contact' => function ($query) {
                $query->select(['id', 'display_name', 'contact_type_id']);
            },
            'creditNoteDetails',
        ])->chunkById(config('constants.CSV_CHUNK_RECORDS_LIMIT'), function ($creditNotes) use (&$allCreditNotes) {
            $allCreditNotes = array_merge($allCreditNotes, $this->getExportAbleCreditNotes($creditNotes));
        });
        $this->activityLogService->store('Export Credit Notes', 'downloaded', request()->_current_user->id, 'credit_notes', 'Export Credit Notes', 'CreditNotes');
        $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'total_records' => count($allCreditNotes)]);
        return $this->arrayToCSV($allCreditNotes);
    }
    /**
     * Export sales order current view
     *
     * @param string $ids
     * @return string
     */
    public function exportCurrentView($ids)
    {
        $importLog = ImportExportLog::createLog('export', 'credit_notes', date("Y-m-d H:i:s"), null, 0,
            request()->_current_user->id, request()->_current_user->current_organization_id);
        $organization_id = request()->_current_user->current_organization_id;
        $creditNotes = CreditNotes::where('organization_id', $organization_id)->whereIn('id',$ids)
            ->with([
                'contact' => function ($query) {
                    $query->select(['id', 'display_name', 'contact_type_id']);
                },
                'creditNoteDetails',
            ])->get();

        if ($creditNotes->isEmpty()) {
            $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'description' => 'There are no credit notes to export.']);
            abort(422, 'There are no credit notes to export.');
        }

        $items = $this->getExportAbleCreditNotes($creditNotes);
        $this->activityLogService->store('Export Sales Return', 'downloaded', request()->_current_user->id,'sales_return', 'Export Sales Return', 'Sales Return');
        $importLog->update(['end_time' => date("Y-m-d H:i:s"), 'total_records' => count($items)]);
        return $this->arrayToCSV($items);
    }

    public function getExportAbleCreditNotes($creditNotes){
        $exportable = [];
        foreach ($creditNotes as $creditNote) {
            if(!isset($creditNote['contact']['display_name'])){
                continue;
            }
            foreach ($creditNote['creditNoteDetails'] as $creditDetail) {
                $data['Created At'] = $creditNote['credit_note_date'];
                $data['Last Updated at'] = $creditNote['updated_at'];
                $data['Credit Note No.'] = $creditNote['credit_note_no'];
                $data['Invoice No.'] = $creditNote['invoice_no'];
                $data['Customer Name'] = $creditNote['contact']['display_name'];
                $data['Status'] = $creditNote['status'];
                $data['Warehouse Name'] = $this->getWareHouseName($creditDetail['items'], $creditDetail['warehouse_id']);;
                //item level
                $data['Item Name'] = $creditDetail['items']['name'];
                $data['Item unit'] = $creditDetail['items']['unit'];
                $data['Credits'] = $creditDetail['credits'];
                $data['Return Charges'] = $creditDetail['return_charges'];
                //$data['Add Back to Stock'] = ($return['add_back_stock'] == 0) ? 'No' : 'Yes';
                //$data['Return Reason'] = ($return['return_reason'] !== 'Other') ? $return['return_reason'] : $return['return_reason_description'];
                $exportable[] = $data;
            }
        }
        return $exportable;
    }

    public function getWareHouseName($item, $warehouse_id){
        $name = '';
        foreach($item['stocks'] as $stock){
            if($stock['warehouse_id'] == $warehouse_id){
                $name = $stock['warehouse']['name'];
                break;
            }
        }
        if($name == ''){
            $wareHouse = Warehouse::where('id', $warehouse_id)->first();
            return $wareHouse->name;
        }
        return $name;
    }
}
