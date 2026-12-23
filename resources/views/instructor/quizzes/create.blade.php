<div class="container">
    <h1>Buat Kuis Baru</h1>
    <form action="{{ route('instructor.quizzes.store') }}" method="POST">
        @csrf
        <div>
            <label>Judul Kuis</label><br>
            <input type="text" name="title" value="{{ old('title') }}" required>
        </div>
        <div>
            <label>Deskripsi</label><br>
            <textarea name="description">{{ old('description') }}</textarea>
        </div>
        <div>
            <label>
                <input type="checkbox" name="is_published" value="1" checked> Publikasikan Kuis
            </label>
        </div>
        <button type="submit">Simpan Kuis</button>
    </form>
</div>