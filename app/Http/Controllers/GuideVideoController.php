<?php

namespace App\Http\Controllers;

use App\Models\GuideVideo;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Everyone can watch; only admins can add, edit or delete (see routes/web.php). */
class GuideVideoController extends Controller
{
    protected const MAX_MEGABYTES = 500;

    public function index(Request $request)
    {
        $visible = fn () => GuideVideo::visibleTo($request->user());

        return view('videos.index', [
            'videos' => $visible()
                ->when($request->filled('q'), fn ($query) => $query->where(fn ($w) => $w
                    ->where('title', 'like', '%'.$request->q.'%')
                    ->orWhere('description', 'like', '%'.$request->q.'%')))
                ->when($request->filled('category'), fn ($query) => $query->where('category', $request->category))
                ->latest('id')->paginate(12)->withQueryString(),
            'categories' => $visible()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function show(Request $request, GuideVideo $video)
    {
        abort_unless(GuideVideo::visibleTo($request->user())->whereKey($video->id)->exists(), 404);

        return view('videos.show', compact('video'));
    }

    public function create()
    {
        return $this->form(new GuideVideo(['audience' => 'all', 'is_published' => true]));
    }

    public function store(Request $request)
    {
        $video = GuideVideo::create($this->validated($request) + ['uploaded_by' => $request->user()->id]);

        return redirect()->route('videos.show', $video)->with('success', 'Guide video added.');
    }

    public function edit(GuideVideo $video)
    {
        return $this->form($video);
    }

    public function update(Request $request, GuideVideo $video)
    {
        $oldFile = $video->file_path;
        $video->update($this->validated($request, $video));

        if ($oldFile && $oldFile !== $video->file_path) {
            Storage::disk('public')->delete($oldFile);
        }

        return redirect()->route('videos.show', $video)->with('success', 'Guide video updated.');
    }

    public function destroy(GuideVideo $video)
    {
        $file = $video->file_path;
        $video->delete();

        if ($file) {
            Storage::disk('public')->delete($file);
        }

        return redirect()->route('videos.index')->with('success', 'Guide video deleted.');
    }

    /** The smaller of our own limit and what this server's PHP settings accept. */
    public static function maxUploadBytes(): int
    {
        return (int) min(self::MAX_MEGABYTES * 1024 * 1024, UploadedFile::getMaxFilesize());
    }

    protected function form(GuideVideo $video)
    {
        return view('videos.form', [
            'video' => $video,
            'maxBytes' => self::maxUploadBytes(),
            'categories' => GuideVideo::whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    protected function validated(Request $request, ?GuideVideo $video = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:5000'],
            'audience' => ['required', Rule::in(array_keys(GuideVideo::AUDIENCES))],
            'youtube_url' => ['nullable', 'string', 'max:255'],
            'video_file' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime,video/x-m4v', 'max:'.(self::MAX_MEGABYTES * 1024)],
        ], [
            'video_file.uploaded' => 'The video did not upload. It may be larger than this server allows.',
            'video_file.mimetypes' => 'Use an MP4, WebM or MOV video.',
        ]);

        $details = [
            'title' => $data['title'],
            'category' => $data['category'] ?? null,
            'description' => $data['description'] ?? null,
            'audience' => $data['audience'],
            'is_published' => $request->boolean('is_published'),
        ];

        if ($request->hasFile('video_file')) {
            $path = $request->file('video_file')->store('uploads/videos', 'public');
            if (!$path) {
                throw ValidationException::withMessages(['video_file' => 'The video could not be saved on the server.']);
            }

            return $details + ['file_path' => $path, 'youtube_id' => null];
        }

        if (!empty($data['youtube_url'])) {
            $youtubeId = GuideVideo::youtubeIdFrom($data['youtube_url']);
            if (!$youtubeId) {
                throw ValidationException::withMessages(['youtube_url' => 'That does not look like a YouTube video link.']);
            }

            return $details + ['file_path' => null, 'youtube_id' => $youtubeId];
        }

        if (!$video?->file_path && !$video?->youtube_id) {
            throw ValidationException::withMessages(['video_file' => 'Choose a video file or paste a YouTube link.']);
        }

        return $details;
    }
}
