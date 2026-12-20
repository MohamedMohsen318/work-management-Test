<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ticket = $this->route('ticket');

        if (! $ticket instanceof Ticket) {
            return false;
        }

        abort_unless(Gate::allows('uploadAttachment', $ticket), 404);

        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:5120', 'mimes:pdf,png,jpg,jpeg,txt,doc,docx,xlsx,zip'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => __('tickets.validation.file_required'),
            'file.file' => __('tickets.validation.file_invalid'),
            'file.max' => __('tickets.validation.file_max'),
            'file.mimes' => __('tickets.validation.file_mimes'),
        ];
    }
}
