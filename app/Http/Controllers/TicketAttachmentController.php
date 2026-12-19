<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttachmentRequest;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

class TicketAttachmentController extends Controller
{
    public function store(StoreAttachmentRequest $request, Ticket $ticket, AttachmentService $service): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        abort_unless(Gate::allows('uploadAttachment', $ticket), 404);

        $file = $request->file('file');

        if (! $file instanceof UploadedFile) {
            abort(422);
        }

        $service->store($ticket, $file);

        return redirect()
            ->route('tickets.show', ['ticket' => $ticket, 'tab' => 'attachments'])
            ->with('status', 'تم رفع الملف.');
    }
}
