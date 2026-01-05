<?php

namespace App\Http\Controllers;

use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NewsController extends Controller
{
    private function isAdmin(): bool
    {
        $email = strtolower(auth()->user()->email ?? '');
        return str_ends_with($email, '@mitigasi.plus');
    }

    // USER: halaman berita
    public function indexUser()
    {
        // yang sudah approved
        $news = News::with('author')
            ->where('status', 'approved')
            ->latest()
            ->get();

        return view('news_user', compact('news'));
    }

    // USER: kirim laporan (pending)
    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'content' => ['required', 'string', 'max:2000'],
            'location' => ['required', 'string', 'max:150'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'], // 2MB
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('news', 'public'); // storage/app/public/news
        }

        News::create([
            'user_id' => auth()->id(),
            'title' => $data['title'],
            'content' => $data['content'],
            'location' => $data['location'],
            'photo_path' => $photoPath,
            'status' => 'pending',
        ]);

        return back()->with('ok', 'Berita berhasil ditambahkan dan menunggu persetujuan admin.');
    }

    // USER: detail berita (hanya approved)
    public function show($id)
    {
        $item = News::with('author')->findOrFail($id);

        if ($item->status !== 'approved') {
            abort(403, 'Berita belum dipublikasikan.');
        }

        return view('news_show', compact('item'));
    }

    // ADMIN: daftar laporan masuk + berita
    public function indexAdmin()
    {
        if (!$this->isAdmin())
            abort(403);

        $pending = News::with('author')->where('status', 'pending')->latest()->get();
        $approved = News::with('author')->where('status', 'approved')->latest()->get();
        $rejected = News::with('author')->where('status', 'rejected')->latest()->get();

        return view('news_admin', compact('pending', 'approved', 'rejected'));
    }

    public function approve($id)
    {
        if (!$this->isAdmin())
            abort(403);

        $news = News::findOrFail($id);
        $news->status = 'approved';
        $news->save();

        return back()->with('ok', 'Berita berhasil dipublikasikan.');
    }

    public function reject($id)
    {
        if (!$this->isAdmin())
            abort(403);

        $news = News::findOrFail($id);
        $news->status = 'rejected';
        $news->save();

        return back()->with('ok', 'Berita berhasil ditolak.');
    }

    public function edit($id)
    {
        if (!$this->isAdmin())
            abort(403);

        $item = News::with('author')->findOrFail($id);
        return view('news_edit', compact('item'));
    }

    public function update(Request $request, $id)
    {
        if (!$this->isAdmin())
            abort(403);

        $item = News::findOrFail($id);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'content' => ['required', 'string', 'max:2000'],
            'location' => ['required', 'string', 'max:150'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        if ($request->hasFile('photo')) {
            $item->photo_path = $request->file('photo')->store('news', 'public');
        }

        $item->title = $data['title'];
        $item->content = $data['content'];
        $item->location = $data['location'];
        $item->save();

        return redirect()->route('admin.news')->with('ok', 'Berita berhasil diperbarui.');
    }

    public function destroy($id)
    {
        if (!$this->isAdmin())
            abort(403);

        News::where('id', $id)->delete();
        return back()->with('ok', 'Berita berhasil dihapus.');
    }

    public function storeAdmin(Request $request)
    {
        if (!$this->isAdmin())
            abort(403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'content' => ['required', 'string', 'max:2000'],
            'location' => ['required', 'string', 'max:150'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('news', 'public');
        }

        News::create([
            'user_id' => auth()->id(),
            'title' => $data['title'],
            'content' => $data['content'],
            'location' => $data['location'],
            'photo_path' => $photoPath,
            'status' => 'approved',
        ]);

        return back()->with('ok', 'Berita admin berhasil dipublikasikan.');
    }

}
