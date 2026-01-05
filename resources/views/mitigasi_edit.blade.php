@extends('layouts.app', ['title' => 'Edit Mitigasi | Mitigasi+'])

@section('content')
    <div class="max-w-4xl mx-auto py-10 px-4">
        <div class="bg-white border rounded-xl shadow p-6">
            <h2 class="text-2xl font-extrabold mb-6">Edit Mitigasi</h2>

            @if($errors->any())
                <div class="mb-4 bg-red-100 border border-red-300 text-red-700 px-4 py-3 rounded">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.mitigasi.update', $item->id) }}" enctype="multipart/form-data">
                @csrf

                <div class="mb-4">
                    <label class="block font-semibold mb-2">Tipe</label>
                    <select name="type" id="typeSelect" class="w-full border rounded-md px-4 py-2" required>
                        <option value="article" @selected($item->type === 'article')>Artikel (Teks)</option>
                        <option value="video" @selected($item->type === 'video')>Video (YouTube)</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block font-semibold mb-2">Judul</label>
                    <input name="title" value="{{ old('title', $item->title) }}" class="w-full border rounded-md px-4 py-2"
                        required>
                </div>

                <div class="mb-4">
                    <label class="block font-semibold mb-2">Kategori</label>
                    <input name="category" value="{{ old('category', $item->category) }}"
                        class="w-full border rounded-md px-4 py-2" placeholder="Contoh: Gempa, Banjir">
                </div>

                {{-- THUMBNAIL ARTIKEL (UPLOAD) --}}
                <div id="articleThumbBox" class="mb-4">
                    <label class="block font-semibold mb-2">Thumbnail Artikel (Opsional jika ingin ganti)</label>

                    <input type="file" name="thumbnail_file" accept="image/*" class="w-full border rounded-md px-4 py-2">

                    @php
                        $thumb = $item->thumbnail_url;
                        $thumbSrc = $thumb
                            ? (str_starts_with($thumb, 'http') ? $thumb : asset('storage/' . $thumb))
                            : null;
                    @endphp

                    @if($item->type === 'article' && $thumbSrc)
                        <div class="mt-3">
                            <p class="text-xs text-gray-500 mb-2">Thumbnail saat ini:</p>
                            <img src="{{ $thumbSrc }}" class="w-56 h-36 object-cover rounded-md border" alt="thumbnail">
                        </div>
                    @endif

                    <p class="text-xs text-gray-500 mt-2">
                        Upload JPG/PNG/WEBP maks 2MB.
                    </p>
                </div>

                {{-- ARTICLE --}}
                <div id="articleBox" class="mb-4">
                    <label class="block font-semibold mb-2">Konten Artikel</label>
                    <textarea name="content" rows="8"
                        class="w-full border rounded-md px-4 py-2">{{ old('content', $item->content) }}</textarea>
                </div>

                {{-- VIDEO --}}
                <div id="videoBox" class="hidden">
                    <div class="mb-4">
                        <label class="block font-semibold mb-2">Video URL (YouTube)</label>
                        <input name="video_url" value="{{ old('video_url', $item->video_url) }}"
                            class="w-full border rounded-md px-4 py-2" placeholder="https://www.youtube.com/embed/VIDEO_ID">
                        <p class="text-xs text-gray-500 mt-2">
                            Thumbnail video otomatis diambil dari YouTube.
                        </p>
                    </div>

                    <div class="mb-4">
                        <label class="block font-semibold mb-2">Deskripsi</label>
                        <textarea name="description" rows="5"
                            class="w-full border rounded-md px-4 py-2">{{ old('description', $item->description) }}</textarea>
                    </div>
                </div>

                <button class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-6 py-2 rounded-lg">
                    Update
                </button>
                <a href="{{ route('mitigasi.index') }}" class="ml-3 text-gray-600 hover:underline">Kembali</a>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const typeSelect = document.getElementById('typeSelect');
            const articleBox = document.getElementById('articleBox');
            const articleThumb = document.getElementById('articleThumbBox');
            const videoBox = document.getElementById('videoBox');

            function toggle() {
                if (typeSelect.value === 'video') {
                    articleBox.classList.add('hidden');
                    articleThumb.classList.add('hidden');
                    videoBox.classList.remove('hidden');
                } else {
                    videoBox.classList.add('hidden');
                    articleBox.classList.remove('hidden');
                    articleThumb.classList.remove('hidden');
                }
            }

            typeSelect.addEventListener('change', toggle);
            toggle();
        });
    </script>
@endsection