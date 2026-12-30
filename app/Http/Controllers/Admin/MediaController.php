<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    public const FILE_EXTENSIONS = 'jpg,jpeg,png,gif,webp,avif,ico,pdf,txt,csv,doc,docx,xls,xlsx,ppt,pptx,zip,mp3,wav,mp4,webm';
    public const FILE_MIMETYPES = 'image/jpeg,image/png,image/gif,image/webp,image/avif,image/x-icon,image/vnd.microsoft.icon,application/pdf,text/plain,text/csv,application/csv,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-powerpoint,application/vnd.openxmlformats-officedocument.presentationml.presentation,application/zip,application/x-zip-compressed,audio/mpeg,audio/wav,audio/x-wav,video/mp4,video/webm';

    public function index(Request $request)
    {
        $initialTab = $request->query('view') === 'uploads' ? 'uploads' : 'library';

        $type = $request->query('type', 'all');
        $date = $request->query('date', 'all');
        $search = $request->query('search');
        $selectedId = $request->query('selected');

        $trash = $request->query('view') === 'trash';
        $query = Media::query()->latest();
        if ($trash) {
            $query->onlyTrashed();
        }

        if ($type === 'images') {
            $query->where('mime_type', 'like', 'image/%');
        } elseif ($type === 'video') {
            $query->where('mime_type', 'like', 'video/%');
        } elseif ($type === 'audio') {
            $query->where('mime_type', 'like', 'audio/%');
        } elseif ($type === 'documents') {
            $query->where(function ($q) {
                $q->where('mime_type', 'like', 'application/%')
                  ->orWhere('mime_type', 'like', 'text/%');
            });
        }

        if (!empty($date) && $date !== 'all' && preg_match('/^\d{4}-\d{2}$/', $date)) {
            [$year, $month] = explode('-', $date);
            $query->whereYear('created_at', (int) $year)->whereMonth('created_at', (int) $month);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('original_name', 'like', "%{$search}%")
                  ->orWhere('alt_text', 'like', "%{$search}%");
            });
        }

        $perPage = \App\Support\AdminScreenOptions::perPage($request, 'media', 72, 1, 200);
        $mediaItems = $query->paginate($perPage)->withQueryString();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'items' => $mediaItems->items(),
                'pagination' => [
                    'current_page' => $mediaItems->currentPage(),
                    'last_page' => $mediaItems->lastPage(),
                    'total' => $mediaItems->total(),
                ]
            ]);
        }

        $dateOptions = Media::query()
            ->when($trash, fn ($q) => $q->onlyTrashed())
            ->selectRaw('YEAR(created_at) as y, MONTH(created_at) as m')
            ->groupBy('y', 'm')
            ->orderByDesc('y')
            ->orderByDesc('m')
            ->get()
            ->mapWithKeys(function ($row) {
                $val = sprintf('%04d-%02d', $row->y, $row->m);
                return [$val => \Illuminate\Support\Carbon::createFromDate((int) $row->y, (int) $row->m, 1)->format('F Y')];
            });

        return view('admin.media.index', compact('mediaItems', 'type', 'date', 'dateOptions', 'search', 'selectedId', 'trash', 'initialTab'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => ($request->boolean('image_picker') || $request->boolean('profile_photo'))
                ? 'required|image|mimes:jpg,jpeg,png,webp|extensions:jpg,jpeg,png,webp|max:5120'
                : 'required|file|extensions:' . self::FILE_EXTENSIONS . '|mimetypes:' . self::FILE_MIMETYPES . '|max:51200',
            'alt_text' => 'nullable|string|max:255',
            'title' => 'nullable|string|max:255',
        ]);

        $uploadedFile = $request->file('file');
        $originalName = $uploadedFile->getClientOriginalName();
        $extension = strtolower($uploadedFile->getClientOriginalExtension());
        $mimeType = $uploadedFile->getMimeType();
        $fileSize = $uploadedFile->getSize();
        $title = $request->input('title', pathinfo($originalName, PATHINFO_FILENAME));

        $subDir = now()->format('Y') . '/' . now()->format('m');
        $uploadDir = public_path('uploads' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $subDir));
        File::ensureDirectoryExists($uploadDir, 0755, true);

        $baseFilename = substr(Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'file', 0, 180);
        $start = Media::withTrashed()->where('original_name', $originalName)->exists() ? 1 : 0;
        $dimensions = null;

        // Auto-convert JPEG, JPG, PNG to WebP
        if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
            $sourceImage = null;
            if (in_array($extension, ['jpg', 'jpeg'])) {
                $sourceImage = @imagecreatefromjpeg($uploadedFile->getRealPath());
            } elseif ($extension === 'png') {
                $sourceImage = @imagecreatefrompng($uploadedFile->getRealPath());
                if ($sourceImage) {
                    imagepalettetotruecolor($sourceImage);
                    imagealphablending($sourceImage, true);
                    imagesavealpha($sourceImage, true);
                }
            }

            if ($sourceImage) {
                $w = imagesx($sourceImage);
                $h = imagesy($sourceImage);
                $dimensions = "{$w}x{$h}";

                // Save as WebP with 85 quality
                $targetFilename = $this->reserveFilename($uploadDir, $baseFilename, 'webp', $start);
                $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $targetFilename;
                if (!imagewebp($sourceImage, $targetPath, 85) || !filesize($targetPath)) {
                    File::delete($targetPath);
                    throw new \RuntimeException('Could not save the converted image.');
                }
                imagedestroy($sourceImage);

                $savedPath = 'uploads/' . $subDir . '/' . $targetFilename;
                $savedMime = 'image/webp';
                $savedSize = filesize($targetPath);
            } else {
                // Fallback regular save
                $targetFilename = $this->reserveFilename($uploadDir, $baseFilename, $extension, $start);
                $uploadedFile->move($uploadDir, $targetFilename);
                $savedPath = 'uploads/' . $subDir . '/' . $targetFilename;
                $savedMime = $mimeType;
                $savedSize = $fileSize;
            }
        } else {
            // WebP, SVG, PDF, Video, Audio
            $targetFilename = $this->reserveFilename($uploadDir, $baseFilename, $extension, $start);
            $uploadedFile->move($uploadDir, $targetFilename);
            $savedPath = 'uploads/' . $subDir . '/' . $targetFilename;
            $savedMime = $mimeType;
            $savedSize = $fileSize;

            if (str_starts_with($mimeType, 'image/')) {
                $imageInfo = @getimagesize(public_path($savedPath));
                if ($imageInfo) {
                    $dimensions = "{$imageInfo[0]}x{$imageInfo[1]}";
                }
            }
        }

        $suffix = substr(pathinfo($targetFilename, PATHINFO_FILENAME), strlen($baseFilename));
        if (!$request->filled('title') && $suffix !== '') {
            $title .= $suffix;
        }
        $media = Media::create([
            'filename' => $targetFilename,
            'original_name' => $originalName,
            'title' => $title,
            'path' => $savedPath,
            'disk' => 'public',
            'mime_type' => $savedMime,
            'size' => $savedSize,
            'dimensions' => $dimensions,
            'alt_text' => $request->input('alt_text'),
            'user_id' => auth()->id(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'media' => $media,
                'message' => 'File uploaded and converted to WebP successfully.',
            ]);
        }

        return redirect()->route('admin.media.index')->with('success', 'File "' . $originalName . '" uploaded and converted to WebP successfully.');
    }

    public function update(Request $request, Media $media)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'alt_text' => 'nullable|string|max:255',
            'caption' => 'nullable|string',
        ]);

        $media->update($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'media' => $media,
                'message' => 'Attachment details updated successfully.',
            ]);
        }

        return redirect()->route('admin.media.index', ['selected' => $media->id])->with('success', 'Media asset updated successfully.');
    }

    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        $count = Media::whereKey($validated['ids'])->delete();
        $message = trans_choice('{0} No files were moved to Trash.|{1} One file moved to Trash.|[2,*] :count files moved to Trash.', $count);

        return redirect()->route('admin.media.index')->with('success', $message);
    }

    public function bulkRestore(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        $count = Media::onlyTrashed()->whereKey($validated['ids'])->restore();
        $message = trans_choice('{0} No files were restored.|{1} One file restored.|[2,*] :count files restored.', $count);

        return redirect()->route('admin.media.index', ['view' => 'trash'])->with('success', $message);
    }

    public function bulkForceDelete(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        $items = Media::onlyTrashed()->whereKey($validated['ids'])->get();
        $count = 0;
        foreach ($items as $media) {
            if ($media->path && File::exists(public_path($media->path))) {
                File::delete(public_path($media->path));
            }
            if ($media->original_backup_path && File::exists(public_path($media->original_backup_path))) {
                File::delete(public_path($media->original_backup_path));
            }
            $media->forceDelete();
            $count++;
        }

        $message = trans_choice('{0} No files were permanently deleted.|{1} One file permanently deleted.|[2,*] :count files permanently deleted.', $count);

        return redirect()->route('admin.media.index', ['view' => 'trash'])->with('success', $message);
    }

    public function destroy(Request $request, Media $media)
    {
        $media->delete();

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true, 'id' => $media->id]);
        }

        return redirect()->route('admin.media.index')->with('success', 'Media moved to Trash.');
    }

    public function restore(int $id)
    {
        Media::onlyTrashed()->findOrFail($id)->restore();

        return redirect()->route('admin.media.index', ['view' => 'trash'])->with('success', 'Media restored.');
    }

    /**
     * Dedicated Cropping Studio View
     */
    public function crop(Media $media)
    {
        if (!$media->is_image) {
            return redirect()->route('admin.media.index')->with('error', 'Only images can be cropped.');
        }

        return view('admin.media.crop', compact('media'));
    }

    /**
     * Save Cropped Image
     */
    public function cropSave(Request $request, Media $media)
    {
        $fullPath = public_path($media->path);
        if (!File::exists($fullPath)) {
            return back()->with('error', 'Original image file not found on disk.');
        }

        $info = getimagesize($fullPath);
        if (!$info) {
            return back()->with('error', 'Invalid image data.');
        }

        $maxW = max(10, (int) $info[0]);
        $maxH = max(10, (int) $info[1]);

        $validated = $request->validate([
            'x' => 'required|numeric|min:0|max:' . $maxW,
            'y' => 'required|numeric|min:0|max:' . $maxH,
            'width' => 'required|numeric|min:10|max:' . $maxW,
            'height' => 'required|numeric|min:10|max:' . $maxH,
        ]);

        $mime = $info['mime'];
        $src = null;
        if ($mime === 'image/jpeg') {
            $src = imagecreatefromjpeg($fullPath);
        } elseif ($mime === 'image/png') {
            $src = imagecreatefrompng($fullPath);
        } elseif ($mime === 'image/webp') {
            $src = imagecreatefromwebp($fullPath);
        }

        if (!$src) {
            return back()->with('error', 'Could not open image for cropping.');
        }

        $cropX = max(0, (int) $validated['x']);
        $cropY = max(0, (int) $validated['y']);
        $cropW = min((int) $validated['width'], max(10, $maxW - $cropX));
        $cropH = min((int) $validated['height'], max(10, $maxH - $cropY));

        $cropped = imagecrop($src, ['x' => $cropX, 'y' => $cropY, 'width' => $cropW, 'height' => $cropH]);
        imagedestroy($src);

        if (!$cropped) {
            return back()->with('error', 'Crop operation failed.');
        }

        $subDir = now()->format('Y') . '/' . now()->format('m');
        $uploadDir = public_path('uploads' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $subDir));
        File::ensureDirectoryExists($uploadDir, 0755, true);

        // Preserve original uncropped file once so user can restore later
        $backupRelPath = $media->original_backup_path;
        if (empty($backupRelPath)) {
            $originalsDir = public_path('uploads' . DIRECTORY_SEPARATOR . 'originals');
            if (!File::exists($originalsDir)) {
                File::makeDirectory($originalsDir, 0755, true);
            }
            $backupFilename = $media->id . '-' . basename($media->path);
            $backupFullPath = $originalsDir . DIRECTORY_SEPARATOR . $backupFilename;
            File::copy($fullPath, $backupFullPath);
            $backupRelPath = 'uploads/originals/' . $backupFilename;
        }

        $baseName = Str::slug(pathinfo($media->filename, PATHINFO_FILENAME)) ?: ('media-' . $media->id);
        $newFilename = $baseName . '.webp';
        $newRelPath = 'uploads/' . $subDir . '/' . $newFilename;
        $newPath = $uploadDir . DIRECTORY_SEPARATOR . $newFilename;

        // Avoid overwriting another media record's file if a different record shares the name
        if ($newRelPath !== $media->path && File::exists($newPath)) {
            $newFilename = $baseName . '-' . time() . '.webp';
            $newRelPath = 'uploads/' . $subDir . '/' . $newFilename;
            $newPath = $uploadDir . DIRECTORY_SEPARATOR . $newFilename;
        }

        imagewebp($cropped, $newPath, 90);
        imagedestroy($cropped);

        if ($media->path !== $newRelPath && File::exists($fullPath)) {
            File::delete($fullPath);
        }

        $media->update([
            'filename' => $newFilename,
            'path' => $newRelPath,
            'original_backup_path' => $backupRelPath,
            'mime_type' => 'image/webp',
            'size' => filesize($newPath),
            'dimensions' => "{$cropW}x{$cropH}",
        ]);

        return redirect()->route('admin.media.index', ['selected' => $media->id])->with('success', 'Image cropped successfully.');
    }

    private function reserveFilename(string $directory, string $stem, string $extension, int $start = 0): string
    {
        for ($number = $start; ; $number++) {
            $name = $stem . ($number ? '-' . $number : '') . ($extension !== '' ? '.' . $extension : '');
            $path = $directory . DIRECTORY_SEPARATOR . $name;
            $handle = @fopen($path, 'xb');
            if ($handle !== false) {
                fclose($handle);
                return $name;
            }
            if (!file_exists($path)) {
                throw new \RuntimeException('Could not reserve an upload filename.');
            }
        }
    }

    public function restoreOriginal(Media $media)
    {
        if (empty($media->original_backup_path)) {
            return back()->with('error', 'No original backup found for this image.');
        }

        $backupFullPath = public_path($media->original_backup_path);
        if (!File::exists($backupFullPath)) {
            return back()->with('error', 'Original backup file is missing on disk.');
        }

        $subDir = now()->format('Y') . '/' . now()->format('m');
        $uploadDir = public_path('uploads' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $subDir));
        File::ensureDirectoryExists($uploadDir, 0755, true);

        $backupName = preg_replace('/^\d+-/', '', basename($media->original_backup_path));
        $restoredFilename = $this->reserveFilename($uploadDir, pathinfo($backupName, PATHINFO_FILENAME), pathinfo($backupName, PATHINFO_EXTENSION));
        $restoredRelPath = 'uploads/' . $subDir . '/' . $restoredFilename;
        $restoredFullPath = $uploadDir . DIRECTORY_SEPARATOR . $restoredFilename;

        $currentFullPath = public_path($media->path);
        if (File::exists($currentFullPath)) {
            File::delete($currentFullPath);
        }

        File::move($backupFullPath, $restoredFullPath);

        $info = @getimagesize($restoredFullPath);
        $dims = $info ? ($info[0] . 'x' . $info[1]) : $media->dimensions;
        $mime = $info['mime'] ?? (mime_content_type($restoredFullPath) ?: $media->mime_type);

        $media->update([
            'filename' => $restoredFilename,
            'path' => $restoredRelPath,
            'original_backup_path' => null,
            'mime_type' => $mime,
            'size' => filesize($restoredFullPath),
            'dimensions' => $dims,
        ]);

        return redirect()->route('admin.media.index', ['selected' => $media->id])->with('success', 'Original image restored.');
    }
}


