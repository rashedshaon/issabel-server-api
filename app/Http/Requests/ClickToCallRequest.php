<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class ClickToCallRequest extends FormRequest { public function authorize(){return true;} public function rules(){return ['id'=>'required|string|max:100','extension'=>['required','regex:/^[0-9]{'.config('telephony.extension_min_length').','.config('telephony.extension_max_length').'}$/'],'phone_number'=>['required','string','regex:'.config('telephony.phone_pattern')]];} public function messages(){return ['phone_number.regex'=>'The phone number format is invalid.','extension.regex'=>'The extension format is invalid.'];} }
