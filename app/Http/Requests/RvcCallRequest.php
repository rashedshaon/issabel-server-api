<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class RvcCallRequest extends FormRequest { public function authorize(){return true;} public function rules(){return ['id'=>'required|string|max:100','phone_number'=>['required','string','regex:'.config('telephony.phone_pattern')],'caller_id'=>'nullable|digits_between:1,32','audio_url'=>'required|url|max:2048|starts_with:https://'];} public function messages(){return ['phone_number.regex'=>'The phone number format is invalid.','audio_url.starts_with'=>'The audio URL must use HTTPS.'];} }
