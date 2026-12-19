<?php

namespace NimbusSage\LibrenmsRrdOps\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;

final class RenameDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'device_id' => ['required', 'integer', 'exists:devices,device_id'],
            'new_hostname' => ['required', 'ip'],
            'confirm' => ['required', 'string'],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $current = DB::table('devices')->where('device_id', $this->integer('device_id'))->value('hostname');

                if ($this->string('confirm')->toString() !== $current) {
                    $validator->errors()->add('confirm', 'Type the current hostname to confirm.');
                }
            },
        ];
    }
}
