<?php

namespace App\Http\Controllers;

use App\Models\Mitigation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MitigationController extends Controller
{
    private function isAdmin(): bool
    {
        $email = strtolower(auth()->user()->email);
        return str_ends_with($email, '@mitigasi.plus');
    }

    private function youtubeId(?string $url): ?string
    {
        if (!$url)
            return null;
        preg_match('~(youtu\.be/|v=|embed/)([A-Za-z0-9_-]{6,})~', $url, $m);
        return $m[2] ?? null;
    }

    private function generateYoutubeThumbnail(?string $videoUrl): ?string
    {
        $id = $this->youtubeId($videoUrl);
        return $id ? "https://img.youtube.com/vi/{$id}/hqdefault.jpg" : null;
    }

    public function index()
    {
        $articles = Mitigation::where('type', 'article')->latest()->get();
        $videos = Mitigation::where('type', 'video')->latest()->get();

        return view('mitigasi_index', [
            'articles' => $articles,
            'videos' => $videos,
            'isAdmin' => $this->isAdmin(),
        ]);
    }

    public function show($id)
    {
        $item = Mitigation::findOrFail($id);
        return view('mitigasi_show', compact('item'));
    }

    public function create()
    {
        if (!$this->isAdmin())
            abort(403, 'Khusus admin');
        return view('mitigasi_create');
    }

    public function edit($id)
    {
        if (!$this->isAdmin())
            abort(403, 'Khusus admin');
        $item = Mitigation::findOrFail($id);
        return view('mitigasi_edit', compact('item'));
    }

    public function store(Request $request)
    {
        if (!$this->isAdmin())
            abort(403, 'Khusus admin');

        $type = $request->input('type');

        $rules = [
            'type' => 'required|in:article,video',
            'title' => 'required|string|max:200',
            'category' => 'nullable|string|max:100',
        ];

        if ($type === 'article') {
            $rules['content'] = 'required|string';
            $rules['thumbnail_file'] = 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048';
        } else {
            $rules['video_url'] = 'required|string|max:255';
            $rules['description'] = 'nullable|string';
        }

        $data = $request->validate($rules);
        $data['user_id'] = auth()->id();

        // Artikel: simpan file upload -> thumbnail_url berisi path file
        if ($type === 'article' && $request->hasFile('thumbnail_file')) {
            $path = $request->file('thumbnail_file')->store('mitigations', 'public');
            $data['thumbnail_url'] = $path;
        }

        // Video: thumbnail otomatis dari YouTube
        if ($type === 'video') {
            $data['thumbnail_url'] = $this->generateYoutubeThumbnail($data['video_url']);
        }

        Mitigation::create($data);

        return redirect()->route('mitigasi.index')->with('ok', 'Konten mitigasi berhasil ditambahkan');
    }

    public function update(Request $request, $id)
    {
        if (!$this->isAdmin())
            abort(403, 'Khusus admin');

        $item = Mitigation::findOrFail($id);
        $type = $request->input('type', $item->type);

        $rules = [
            'type' => 'required|in:article,video',
            'title' => 'required|string|max:200',
            'category' => 'nullable|string|max:100',
        ];

        if ($type === 'article') {
            $rules['content'] = 'required|string';
            $rules['thumbnail_file'] = 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048';
        } else {
            $rules['video_url'] = 'required|string|max:255';
            $rules['description'] = 'nullable|string';
        }

        $data = $request->validate($rules);

        // jika tipe berubah, bersihkan field yang tidak dipakai
        if ($type === 'article') {
            $data['video_url'] = null;
            $data['description'] = null;

            // kalau upload baru, hapus file lama
            if ($request->hasFile('thumbnail_file')) {
                if ($item->thumbnail_url && !str_starts_with($item->thumbnail_url, 'http')) {
                    Storage::disk('public')->delete($item->thumbnail_url);
                }
                $path = $request->file('thumbnail_file')->store('mitigations', 'public');
                $data['thumbnail_url'] = $path;
            }
            // kalau tidak upload baru, biarkan thumbnail_url lama
        } else {
            $data['content'] = null;
            $data['thumbnail_url'] = $this->generateYoutubeThumbnail($data['video_url']);
        }

        $item->update($data);

        return redirect()->route('mitigasi.index')->with('ok', 'Konten mitigasi berhasil diperbarui');
    }

    public function destroy($id)
    {
        if (!$this->isAdmin())
            abort(403, 'Khusus admin');

        $item = Mitigation::findOrFail($id);
        
        if ($item->type === 'article' && $item->thumbnail_url && !str_starts_with($item->thumbnail_url, 'http')) {
            Storage::disk('public')->delete($item->thumbnail_url);
        }

        $item->delete();
        return back()->with('ok', 'Konten mitigasi berhasil dihapus');
    }
}
