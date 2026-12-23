<div class="container">
    <h1>Edit Kuis: {{ $quiz->title }}</h1>

    @if(session('success'))
        <p>{{ session('success') }}</p>
    @endif

    <form action="{{ route('instructor.quizzes.update', $quiz) }}" method="POST">
        @csrf
        @method('PUT')
        <div>
            <label>Judul Kuis</label><br>
            <input type="text" name="title" value="{{ old('title', $quiz->title) }}" required>
        </div>
        <div>
            <label>Deskripsi</label><br>
            <textarea name="description">{{ old('description', $quiz->description) }}</textarea>
        </div>
        <div>
            <label>
                <input type="checkbox" name="is_published" value="1" {{ $quiz->is_published ? 'checked' : '' }}> Publikasikan Kuis
            </label>
        </div>
        <button type="submit">Update Kuis</button>
    </form>

    <hr>

    <h2>Tambah Soal Pilihan Ganda</h2>
    <form action="{{ route('instructor.quizzes.questions.store', $quiz) }}" method="POST">
        @csrf
        <div>
            <label>Pertanyaan</label><br>
            <textarea name="question_text" required></textarea>
        </div>
        <div><label>Pilihan A</label><br><input type="text" name="option_a" required></div>
        <div><label>Pilihan B</label><br><input type="text" name="option_b" required></div>
        <div><label>Pilihan C</label><br><input type="text" name="option_c" required></div>
        <div><label>Pilihan D</label><br><input type="text" name="option_d" required></div>
        <div>
            <label>Kunci Jawaban</label><br>
            <select name="correct_option" required>
                <option value="A">A</option>
                <option value="B">B</option>
                <option value="C">C</option>
                <option value="D">D</option>
            </select>
        </div>
        <div>
            <label>Bobot Poin</label><br>
            <input type="number" name="points" value="1" min="1" max="100">
        </div>
        <button type="submit">Tambah Soal</button>
    </form>

    <hr>

    <h2>Daftar Soal ({{ $quiz->questions->count() }})</h2>
    @foreach($quiz->questions as $idx => $q)
        <div style="margin-bottom: 12px;">
            <strong>{{ $idx + 1 }}. {{ $q->question_text }}</strong> (Kunci: <b>{{ $q->correct_option }}</b>, Poin: {{ $q->points }})
            <ul>
                <li>A. {{ $q->option_a }}</li>
                <li>B. {{ $q->option_b }}</li>
                <li>C. {{ $q->option_c }}</li>
                <li>D. {{ $q->option_d }}</li>
            </ul>
            <form action="{{ route('instructor.quizzes.questions.destroy', [$quiz, $q]) }}" method="POST">
                @csrf
                @method('DELETE')
                <button type="submit">Hapus Soal</button>
            </form>
        </div>
    @endforeach
</div>