<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MediaController extends Controller
{
    private const LIMIT = 10 * 1024 * 1024 * 1024;

    private const MIMES = ['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/webm', 'video/quicktime'];

    public function index(Request $request): Response
    {
        $folder = MediaEntry::query()->findOrFail($request->integer('folder', 1));
        abort_unless($folder->type === 'folder', 404);

        $breadcrumbs = [];
        $current = $folder;
        while ($current) {
            $breadcrumbs[] = ['id' => $current->id, 'name' => $current->name];
            $current = $current->parent;
        }
        $breadcrumbs = array_reverse($breadcrumbs);

        return Inertia::render('Admin/Media/Index', [
            'folder' => $folder->only('id', 'name'),
            'breadcrumbs' => $breadcrumbs,
            'entries' => MediaEntry::query()->where('parent_id', $folder->id)
                ->orderBy('type')->orderBy('name')->get(['id', 'type', 'name', 'mime_type', 'size']),
            'usedBytes' => (int) MediaEntry::query()->where('type', 'file')->sum('size'),
            'limitBytes' => self::LIMIT,
        ]);
    }

    public function storeFolder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'parent_id' => ['required', 'integer', 'exists:media_entries,id'],
            'name' => ['required', 'string', 'max:255', 'not_regex:/[\\\\\/\x00-\x1F]/'],
        ]);
        $name = trim($data['name']);
        if (in_array($name, ['', '.', '..'], true)) {
            throw ValidationException::withMessages(['name' => 'Nama folder tidak valid.']);
        }

        DB::transaction(function () use ($data, $name) {
            $parent = MediaEntry::query()->lockForUpdate()->findOrFail($data['parent_id']);
            if ($parent->type !== 'folder') {
                throw ValidationException::withMessages(['parent_id' => 'Pilih folder yang valid.']);
            }
            if ($parent->children()->where('name', $name)->exists()) {
                throw ValidationException::withMessages(['name' => 'Nama sudah digunakan dalam folder ini.']);
            }
            $parent->children()->create(['type' => 'folder', 'name' => $name]);
        });

        return back()->with('success', 'Folder berhasil dibuat.');
    }

    public function storeFiles(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'parent_id' => ['required', 'integer', 'exists:media_entries,id'],
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['required', File::types(['jpg', 'jpeg', 'png', 'webp', 'mp4', 'webm', 'mov'])->max(500 * 1024)],
        ]);

        // ponytail: Upload dibatasi 10 file per permintaan; unggah batch berikutnya jika perlu.
        $paths = [];
        try {
            DB::transaction(function () use ($data, &$paths) {
                MediaEntry::query()->whereKey(1)->lockForUpdate()->firstOrFail();
                $parent = MediaEntry::query()->findOrFail($data['parent_id']);
                if ($parent->type !== 'folder') {
                    throw ValidationException::withMessages(['parent_id' => 'Pilih folder yang valid.']);
                }
                $used = (int) MediaEntry::query()->where('type', 'file')->sum('size');
                foreach ($data['files'] as $file) {
                    $size = $file->getSize();
                    if ($used + $size > self::LIMIT) {
                        throw ValidationException::withMessages(['files' => 'Kapasitas Media Manager maksimal 10 GB. Hapus file lain terlebih dahulu.']);
                    }
                    $name = trim(basename(str_replace('\\', '/', $file->getClientOriginalName())));
                    if ($name === '' || $parent->children()->where('name', $name)->exists()) {
                        throw ValidationException::withMessages(['files' => 'Nama file kosong atau sudah digunakan di folder ini.']);
                    }
                    $mime = $file->getMimeType();
                    if (! in_array($mime, self::MIMES, true)) {
                        throw ValidationException::withMessages(['files' => 'Format gambar atau video tidak didukung.']);
                    }
                    $path = $file->storeAs('media-manager', Str::uuid().'.'.$file->extension(), 'local');
                    if ($path === false) {
                        throw ValidationException::withMessages(['files' => 'Gagal menyimpan file. Periksa kapasitas server.']);
                    }
                    $paths[] = $path;
                    $parent->children()->create([
                        'type' => 'file', 'name' => $name, 'path' => $path,
                        'mime_type' => $mime, 'size' => $size,
                    ]);
                    $used += $size;
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($paths);
            throw $exception;
        }

        return back()->with('success', 'File berhasil diunggah.');
    }

    public function preview(MediaEntry $mediaEntry): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        abort_unless($mediaEntry->type === 'file' && in_array($mediaEntry->mime_type, self::MIMES, true), 404);
        abort_unless(Storage::disk('local')->exists($mediaEntry->path), 404);

        // BinaryFileResponse mendukung HTTP Range untuk seek video.
        return response()->file(Storage::disk('local')->path($mediaEntry->path), [
            'Content-Type' => $mediaEntry->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    public function download(MediaEntry $mediaEntry): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless($mediaEntry->type === 'file' && Storage::disk('local')->exists($mediaEntry->path), 404);

        return Storage::disk('local')->download($mediaEntry->path, $mediaEntry->name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(MediaEntry $mediaEntry): RedirectResponse
    {
        abort_if($mediaEntry->id === 1, 403);
        $paths = DB::transaction(function () use ($mediaEntry) {
            MediaEntry::query()->whereKey(1)->lockForUpdate()->firstOrFail();
            $entries = [$mediaEntry->fresh()];
            for ($i = 0; $i < count($entries); $i++) {
                foreach ($entries[$i]->children as $child) {
                    $entries[] = $child;
                }
            }
            $paths = [];
            foreach (array_reverse($entries) as $entry) {
                if ($entry->type === 'file') {
                    $paths[] = $entry->path;
                }
                $entry->delete();
            }

            return $paths;
        });

        // ponytail: DB dan filesystem bukan satu transaksi; log bila penghapusan blob gagal untuk pembersihan manual.
        if ($paths && ! Storage::disk('local')->delete($paths)) {
            Log::error('Media Manager: gagal menghapus file dari storage', ['paths' => $paths]);
        }

        return redirect()->route('admin.media.index')->with('success', 'Item berhasil dihapus.');
    }
}
