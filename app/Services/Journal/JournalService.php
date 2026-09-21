<?php

namespace App\Services\Journal;

use App\Models\Journal\Journal;
use App\Models\Organization\Organization;

class JournalService
{

    /**
     * Accounts list
     * @param $view
     * @param $page
     * @param $sortBy
     * @param $orderBy
     * @param $date_range
     * @param $start
     * @param $end
     *
     * @return array
     */
    public function list($sortBy, $orderBy, $date_range, $start, $end, $page, $view){
        $organizationId = request()->_current_user->current_organization_id;
        $date = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone, 'Y-m-d');
        $dateRange = DateRangeFilter($date_range, $date, $start, $end);
        $journal = Journal::where('organization_id',$organizationId)
            ->where('display_entry', true)->with('journalEntry')
            ->whereBetween('transaction_date', [$dateRange['start'], $dateRange['end']])
            ->orderBy($sortBy, $orderBy);
        $journal = ($view) ? $journal->paginate($view) : $journal->get();
        $totalJournal = count($journal);
        $message = ($totalJournal > 0) ? 'Journal record found' : 'No record found';
        $showOnboardScreen = Organization::getShowOnboardScreen($organizationId, 'journal');
        $data = [
            'journal' => $journal,
            'total'   => $totalJournal,
        ];
        return [
            'message' => $message,
            'show_onboard_screen' => $showOnboardScreen,
            'data'  => $data
        ];
    }

    /**
     * PDF
     *
     * @param $type
     * @param $sortBy
     * @param $orderBy
     * @param $date_range
     * @param $start
     * @param $end
     * @param $page
     * @param $view
     * 
     * @return mixed
     */
    public function pdf($type, $sortBy, $orderBy, $date_range, $start, $end, $page, $view)
    {
        $organizationId = request()->_current_user->current_organization_id;
        $organization = Organization::where('id',$organizationId)->first();
        $journal = $this->list($sortBy, $orderBy, $date_range, $start, $end, null, null);
        $date = convertTimeToUserZone(date('Y-m-d H:i:s'), request()->get('_current_organization')->time_zone, 'Y-m-d');
        $dateRange = DateRangeFilter($date_range, $date, $start, $end);
        if($type === 'pdf') {
            return \PDF::loadView('new-pdf.journal-pdf', [
                'journal' => $journal['data']['journal'],
                'organization' => $organization,
                'dateRange' => $dateRange
            ])->download('Journal');
        } else {
            return [
                'body' => view('new-pdf.journal-pdf')
                    ->with([ 'journal' => $journal['data']['journal'], 'organization' => $organization])->render()
            ];
        }
    }

}
