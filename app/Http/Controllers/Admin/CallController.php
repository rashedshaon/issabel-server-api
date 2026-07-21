<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use App\Models\CallRequest;
class CallController extends Controller { public function index(){return view('admin.calls.index',['calls'=>CallRequest::latest()->paginate(30)]);}public function show(CallRequest $call){$call->load(['client','events','legs']);return view('admin.calls.show',compact('call'));} }
