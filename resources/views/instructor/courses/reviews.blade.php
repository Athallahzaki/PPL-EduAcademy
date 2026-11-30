<x-instructor.course-layout :course="$course" title="Reviews - {{ $course->title }}">
    <div class="space-y-6">
        <section class="rounded-xl border border-slate-100 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900">Student reviews</h2>
            <p class="mt-2 text-sm text-slate-600">
                Average rating:
                <span class="font-bold text-indigo-600">{{ number_format($averageRating, 1) }}/5</span>
            </p>
        </section>

        <div class="space-y-3">
            @forelse ($reviews as $review)
                <article class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $review->student?->name ?? 'Student unavailable' }}</p>
                            <p class="mt-1 text-sm text-amber-500">
                                {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                                <span class="ml-1 text-slate-500">{{ $review->rating }}/5</span>
                            </p>
                        </div>
                        <time class="text-xs text-slate-500">{{ $review->created_at?->format('d M Y') }}</time>
                    </div>
                    @if ($review->review !== null && $review->review !== '')
                        <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $review->review }}</p>
                    @endif
                </article>
            @empty
                <div class="rounded-xl border border-slate-100 bg-white p-6 text-sm text-slate-500 shadow-sm">
                    No reviews for this course yet.
                </div>
            @endforelse
        </div>

        {{ $reviews->links() }}
    </div>
</x-instructor.course-layout>
