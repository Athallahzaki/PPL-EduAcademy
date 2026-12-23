<div class="container">
    <h1>Hasil Kuis — {{ $attempt->quiz->title }}</h1>
    @if(session('success'))
        <p>{{ session('success') }}</p>
    @endif

    <p><strong>Nilai Akhir:</strong> {{ $attempt->score }}</p>
    <p><strong>Jawaban Benar:</strong> {{ $attempt->correct_count }} / {{ $attempt->total_questions }}</p>

    <hr>
    @foreach($attempt->answers as $idx => $ans)
        <div style="margin-bottom: 12px;">
            <strong>{{ $idx + 1 }}. {{ $ans->question->question_text }}</strong><br>
            Jawaban Anda: <b>{{ $ans->selected_option }}</b> |
            Kunci: <b>{{ $ans->question->correct_option }}</b> |
            Status: <b>{{ $ans->is_correct ? 'Benar' : 'Salah' }}</b>
        </div>
    @endforeach

    <a href="{{ route('student.quizzes.index') }}">Kembali ke Daftar Kuis</a>
</div>