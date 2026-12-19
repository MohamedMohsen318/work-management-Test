<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreAttachmentRequest extends FormRequest
{
    /**
     * The policy runs before the rules do, so a ticket the user may not see
     * answers 404 whether or not the body is valid. Answering 422 there would
     * confirm that the ticket exists.
     */
    public function authorize(): bool
    {
        $ticket = $this->route('ticket');

        if (! $ticket instanceof Ticket) {
            return false;
        }

        abort_unless(Gate::allows('uploadAttachment', $ticket), 404);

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
