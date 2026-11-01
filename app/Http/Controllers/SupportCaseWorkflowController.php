<?php

namespace App\Http\Controllers;

use App\Services\SupportCaseWorkflow;
use Illuminate\Http\Request;

class SupportCaseWorkflowController extends Controller
{
    public function update(Request $request,$ticket,SupportCaseWorkflow $workflow)
    {
        $workflow->update($request->user(),$ticket,$request->all());
        return back()->with('success','Support ownership and next update recorded.');
    }
}
