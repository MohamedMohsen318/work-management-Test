<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttachmentRequest;
use App\Models\Media;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            ->with('status', __('tickets.flash.attachment_uploaded'));
    }

    public function destroy(Request $request, Ticket $ticket, Media $media, AttachmentService $service): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        abort_unless(Gate::allows('deleteAttachment', $ticket), 404);
        abort_unless($this->belongsTo($ticket, $media), 404);

        $service->destroy($media);

        return redirect()
            ->route('tickets.show', ['ticket' => $ticket, 'tab' => 'attachments'])
            ->with('status', __('tickets.flash.attachment_deleted'));
    }

    public function download(Request $request, Ticket $ticket, Media $media): StreamedResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        abort_unless(Gate::allows('downloadAttachment', $ticket), 404);
        abort_unless($this->belongsTo($ticket, $media), 404);

        $disk = Storage::disk(Media::disk());
        $path = (string) $media->file;

        abort_unless($disk->exists($path), 404);

        return $disk->download($path, (string) $media->name);
    }

    private function belongsTo(Ticket $ticket, Media $media): bool
    {
        return (int) $media->model_id === $ticket->id
            && (string) $media->model_type === $ticket->getMorphClass();
    }
}
