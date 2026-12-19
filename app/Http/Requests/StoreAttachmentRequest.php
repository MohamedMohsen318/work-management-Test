<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:5120', 'mimes:pdf,png,jpg,jpeg,txt,doc,docx,xlsx,zip'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'اختر ملفًا لرفعه.',
            'file.file' => 'الملف المرفوع غير صالح.',
            'file.max' => 'حجم الملف أكبر من 5 ميجابايت.',
            'file.mimes' => 'نوع الملف غير مسموح.',
        ];
    }
}
