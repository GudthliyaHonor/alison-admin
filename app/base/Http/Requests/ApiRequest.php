<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Key\Constants as KeyConstants;

class ApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'status' => KeyConstants::SYS_INPUT_INVALID,
                'msg' => '请求参数校验失败',
                'success' => false,
                'data' => [
                    'errors' => $validator->errors()->toArray(),
                ],
            ], 422)
        );
    }
}
