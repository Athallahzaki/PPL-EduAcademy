<div class="container">
    <h1>{{ $quiz->title }}</h1>
    <p>{{ $quiz->description }}</p>

    <form action="{{ route('student.quizzes.submit', $quiz) }}" method="POST">
        @csrf
        @foreach($quiz->questions as $idx => $q)
            <fieldset style="margin-bottom: 16px;">
                <legend>Soal {{ $idx + 1 }}. {{ $q->question_text }}</legend>
                @foreach(['A' => $q->option_a, 'B' => $q->option_b, 'C' => $q->option_c, 'D' => $q->option_d] as $key => $label)
                    <label style="display:block;">
                        <input type="radio" name="answers[{{ $q->id }}]" value="{{ $key }}" required>
                        {{ $key }}. {{ $label }}
                    </label>
                @endforeach
            </fieldset>
        @endforeach
        <button type="submit">Kirim Jawaban</button>
    </form>
</div>