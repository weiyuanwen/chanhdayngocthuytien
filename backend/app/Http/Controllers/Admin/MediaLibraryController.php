<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use App\Models\WebsiteSetting;
use App\Support\AdminPermission;
use App\Support\MediaLibrary;
use App\Support\R2Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaLibraryController extends Controller
{
    private function authorizeEditor(Request $request): void
    {
        abort_unless(AdminPermission::allows($request->user(), 'articles'), 403);
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorizeEditor($request);
        $items = MediaAsset::query()->latest('id')->paginate(24);

        return response()->json($items);
    }

    public function preview(Request $request, MediaAsset $media, string $size): BinaryFileResponse|StreamedResponse
    {
        $this->authorizeEditor($request);

        $source = Storage::disk('public')->path($media->path);
        if (! is_readable($source) && $media->disk === 'r2') {
            abort_unless(isset(MediaLibrary::MIMES[$media->mime_type]), 404);

            try {
                $stream = R2Media::disk(WebsiteSetting::current())->readStream($media->path);
            } catch (\Exception) {
                abort(404);
            }

            abort_unless(is_resource($stream), 404);

            return response()->stream(static function () use ($stream): void {
                try {
                    fpassthru($stream);
                } finally {
                    fclose($stream);
                }
            }, 200, [
                'Content-Type' => $media->mime_type,
                'Cache-Control' => 'private, max-age=3600',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        abort_unless(is_file($source) && is_readable($source), 404);

        $preview = MediaLibrary::previewPath($media->sha256, $source, $size === 'small' ? 256 : 640);
        $response = new BinaryFileResponse($preview ?? $source, headers: [
            'Content-Type' => $preview ? 'image/webp' : $media->mime_type,
            'Cache-Control' => 'private, max-age=3600',
        ], public: false);
        $response->isNotModified($request);

        return $response;
    }

    public function upload(Request $request): JsonResponse
    {
        $this->authorizeEditor($request);
        $validated = $request->validate(['image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:8192']]);
        $media = MediaLibrary::register($validated['image'], $request->user()->id);

        return response()->json([
            'id' => $media->id, 'url' => $media->public_url, 'name' => $media->filename,
            'size' => $media->size_bytes, 'sha256' => $media->sha256,
        ], 201);
    }

    public function update(Request $request, MediaAsset $media): JsonResponse
    {
        $this->authorizeEditor($request);
        $input = $request->validate(['alt_text' => ['nullable', 'string', 'max:255']]);
        $media->update($input);

        return response()->json(['id' => $media->id, 'alt_text' => $media->alt_text]);
    }

    public function destroy(Request $request, MediaAsset $media): JsonResponse
    {
        $this->authorizeEditor($request);
        // Archive only. Immutable bytes remain available to already-published pages.
        $media->update(['archived_at' => now()]);

        return response()->json(['id' => $media->id, 'archived' => true]);
    }

    public function restore(Request $request, MediaAsset $media): JsonResponse
    {
        $this->authorizeEditor($request);
        $media->update(['archived_at' => null]);

        return response()->json(['id' => $media->id, 'archived' => false]);
    }
}
