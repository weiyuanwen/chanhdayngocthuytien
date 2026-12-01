<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StorefrontPublicationJob;
use App\Support\AdminPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicationController extends Controller
{
    public function download(Request $request, StorefrontPublicationJob $publication): BinaryFileResponse
    {
        abort_unless(AdminPermission::allows($request->user(), 'articles'), 403);
        abort_unless($publication->candidate_path && preg_match('~^storefront-releases/candidate-admin-[0-9]+-[0-9a-f-]+\\.json$~D', $publication->candidate_path), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($publication->candidate_path), 404);

        return response()->download($disk->path($publication->candidate_path), 'candidate-'.$publication->id.'.json', [
            'Cache-Control' => 'no-store',
            'Content-Type' => 'application/json',
        ]);
    }
}
