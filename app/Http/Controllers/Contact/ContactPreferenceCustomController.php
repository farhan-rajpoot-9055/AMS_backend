<?php

namespace App\Http\Controllers\Contact;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Contact\ContactPreferenceCustomField;

class ContactPreferenceCustomController extends Controller
{

    public function get(Request $request, $id = false)
    {
        if ($id){
            return response()->json(ContactPreferenceCustomField::find($id));
        }else{
            return response()->json(ContactPreferenceCustomField::all());
        }
    }

    public function create(Request $request)
    {
        $contactPreferenceCustomField = ContactPreferenceCustomField::create([
            'field_label'    => $request->input('field_label'),
            'field_type'     => $request->input('field_type'), 
            'created_by'     => $request->_current_user->current_organization_id,
            'organization_id' => $request->_current_user->id,
            'platform_type' => config('app.platform_type'),
        ]);

        return response()->json($contactPreferenceCustomField);
    }

    public function update(Request $request, $id)
    {
        $contactPreferenceCustomField = ContactPreferenceCustomField::find($id)->update([
            'field_label'    => $request->input('field_label'),
            'field_type'     => $request->input('field_type')
        ]);

        return response()->json($contactPreferenceCustomField);
    }


    public function delete($id)
    {
        $contactPreferenceCustomField = ContactPreferenceCustomField::destroy($id);

        return response()->json($contactPreferenceCustomField);
    }
}
