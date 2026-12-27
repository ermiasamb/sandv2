<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class EvidenceController
{
    public function show(Request $request, string $attachment): Response
    {
        $attachment = Attachment::where('uuid', $attachment)->firstOrFail();
        abort_unless($request->user()->can('view', $attachment), 403);
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);
        return Storage::disk($attachment->disk)->response($attachment->path, $attachment->original_name, ['Content-Type' => $attachment->mime, 'Cache-Control' => 'private, no-store']);
    }
}
