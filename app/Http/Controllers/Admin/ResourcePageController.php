<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;use Illuminate\Support\Facades\DB;
class ResourcePageController extends Controller { public function show($resource){$allowed=['extensions'=>'extensions','caller-ids'=>'caller_id_mappings','audio-files'=>'audio_assets','webhook-deliveries'=>'webhook_deliveries','api-logs'=>'api_request_logs','failed-jobs'=>'failed_jobs','audit-logs'=>'audit_logs','admin-users'=>'users'];if(!isset($allowed[$resource])){abort(404);}$rows=DB::table($allowed[$resource])->orderBy('id','desc')->paginate(30);return view('admin.resource',['title'=>ucwords(str_replace('-',' ',$resource)),'rows'=>$rows]);} }
