<?php

namespace Modules\WebPushNotification\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\WebPushNotification\Models\NotificationTemplate;

class TemplateRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:150',
            'subject' => 'required|string|max:255',
            'body' => 'nullable|string',
            'variables' => ['nullable', 'json', function ($attribute, $value, $fail) {
                try {
                    NotificationTemplate::normalizeVariables($value);
                } catch (\Throwable $exception) {
                    $fail('Variables must be a JSON object of names and descriptions, or a list of name/description objects.');
                }
            }],
            'is_active' => 'nullable|in:0,1',
        ];
    }
}
