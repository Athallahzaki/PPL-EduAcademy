@props(['course', 'reviews', 'averageRating', 'ownReview'])

@php
    $otherReviews = collect($reviews)
        ->reject(fn ($review) => $review->student_id === auth()->id());
    $totalReviews = $otherReviews->count() + ($ownReview ? 1 : 0);
@endphp

<section class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm" aria-labelledby="course-reviews-heading">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h2 id="course-reviews-heading" class="text-lg font-bold text-slate-900">Course Reviews &amp; Ratings</h2>
            <p class="mt-1 text-sm text-slate-600">
                <span class="font-semibold text-indigo-600">{{ number_format($averageRating, 1) }}</span>
                out of 5 · {{ $totalReviews }} {{ \Illuminate\Support\Str::plural('review', $totalReviews) }}
            </p>
        </div>
    </div>

    <div x-data="{ editing: @js(! $ownReview || $errors->any()), showDeleteModal: false }" class="space-y-4">
        @if ($ownReview)
            <div x-show="!editing" class="space-y-4 rounded-lg bg-slate-50 p-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-semibold text-slate-900">Your review</h3>
                    <button
                        type="button"
                        @click="editing = true"
                        class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-sm font-semibold text-indigo-700 transition-colors hover:bg-indigo-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        Edit review
                    </button>
                </div>

                <div>
                    <p class="text-sm text-amber-500" aria-label="Rating {{ $ownReview->rating }} out of 5">
                        {{ str_repeat('★', $ownReview->rating) }}{{ str_repeat('☆', 5 - $ownReview->rating) }}
                        <span class="ml-1 text-slate-500">{{ $ownReview->rating }}/5</span>
                    </p>
                    @if ($ownReview->review !== null && $ownReview->review !== '')
                        <p class="mt-3 break-words whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $ownReview->review }}</p>
                    @else
                        <p class="mt-3 text-sm italic text-slate-500">No comment provided.</p>
                    @endif
                    <time class="mt-3 block text-xs text-slate-500">{{ $ownReview->updated_at?->format('d M Y') }}</time>
                </div>

                <button
                    type="button"
                    @click="showDeleteModal = true"
                    class="text-sm font-medium text-rose-600 hover:text-rose-700"
                >
                    Delete my review
                </button>
            </div>
        @endif

        <div x-show="editing" @if ($ownReview) x-cloak @endif class="space-y-4">
            <h3 class="font-semibold text-slate-900">{{ $ownReview ? 'Edit your review' : 'Share your learning experience' }}</h3>
            <form
                method="POST"
                action="{{ $ownReview ? route('student.reviews.update', $ownReview) : route('student.courses.reviews.store', $course) }}"
                class="mt-4 space-y-4"
            >
                @csrf
                @if ($ownReview)
                    @method('PUT')
                @endif

                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-slate-700">Rating</legend>
                    <div class="course-review-rating flex flex-row-reverse justify-end gap-1" role="radiogroup" aria-label="Choose a rating">
                        @foreach ([5, 4, 3, 2, 1] as $rating)
                            <label class="cursor-pointer text-2xl text-slate-300 transition-colors hover:text-amber-400 has-[:checked]:text-amber-400">
                                <input
                                    class="peer sr-only"
                                    type="radio"
                                    name="rating"
                                    value="{{ $rating }}"
                                    aria-label="{{ $rating }} out of 5 stars"
                                    @checked((int) old('rating', $ownReview?->rating ?? 0) === $rating)
                                    required
                                >
                                <span aria-hidden="true">★</span>
                            </label>
                        @endforeach
                    </div>
                    @error('rating')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div>
                    <label for="review" class="mb-1 block text-sm font-medium text-slate-700">Comment (optional)</label>
                    <textarea
                        id="review"
                        name="review"
                        rows="4"
                        maxlength="1000"
                        class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        placeholder="What did you find most helpful about this course?"
                    >{{ old('review', $ownReview?->review) }}</textarea>
                    @error('review')
                        <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        {{ $ownReview ? 'Save changes' : 'Submit review' }}
                    </button>
                    @if ($ownReview)
                        <button
                            type="button"
                            @click="editing = false"
                            class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                        >
                            Cancel
                        </button>
                    @endif
                </div>
            </form>
        </div>

        @if ($ownReview)
            <div
                x-show="showDeleteModal"
                x-cloak
                x-on:keydown.escape.window="showDeleteModal = false"
                class="fixed inset-0 z-50 overflow-y-auto"
                role="dialog"
                aria-modal="true"
                aria-labelledby="delete-review-title"
                aria-describedby="delete-review-description"
            >
                <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" @click="showDeleteModal = false"></div>
                <div class="flex min-h-full items-center justify-center p-4">
                    <div class="relative w-full max-w-md space-y-5 rounded-2xl border border-slate-100 bg-white p-6 shadow-xl">
                        <div class="flex items-start gap-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3m0 4h.01M10.3 3.86 1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.7 3.86a2 2 0 00-3.4 0z" />
                                </svg>
                            </span>
                            <div>
                                <h3 id="delete-review-title" class="text-base font-bold text-slate-900">Delete this review?</h3>
                                <p id="delete-review-description" class="mt-1 text-sm leading-relaxed text-slate-600">
                                    Your review will be permanently deleted and cannot be recovered.
                                </p>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 border-t border-slate-100 pt-4">
                            <button
                                type="button"
                                @click="showDeleteModal = false"
                                class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                            >
                                Cancel
                            </button>
                            <form method="POST" action="{{ route('student.reviews.destroy', $ownReview) }}">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2"
                                >
                                    Delete review
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div class="divide-y divide-slate-100" x-data="{ showAllReviews: false }">
        @forelse ($otherReviews as $reviewItem)
            <article
                x-show="showAllReviews || {{ $loop->index < 3 ? 'true' : 'false' }}"
                x-cloak
                class="py-4 first:pt-0 last:pb-0"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold text-slate-900">{{ $reviewItem->student?->name ?? 'Student unavailable' }}</p>
                        <p class="mt-1 text-sm text-amber-500" aria-label="Rating {{ $reviewItem->rating }} out of 5">
                            {{ str_repeat('★', $reviewItem->rating) }}{{ str_repeat('☆', 5 - $reviewItem->rating) }}
                            <span class="ml-1 text-slate-500">{{ $reviewItem->rating }}/5</span>
                        </p>
                    </div>
                    <time class="shrink-0 text-xs text-slate-500">{{ $reviewItem->created_at?->format('d M Y') }}</time>
                </div>
                @if ($reviewItem->review !== null && $reviewItem->review !== '')
                    <p class="mt-3 break-words whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $reviewItem->review }}</p>
                @endif
            </article>
        @empty
            @unless ($ownReview)
                <div class="rounded-lg bg-slate-50 p-4 text-center text-sm text-slate-500">
                    No reviews for this course yet.
                </div>
            @endunless
        @endforelse

        @if ($otherReviews->count() > 3)
            <button
                type="button"
                @click="showAllReviews = !showAllReviews"
                class="w-full rounded-lg border border-indigo-200 bg-white px-4 py-2 text-sm font-semibold text-indigo-700 transition-colors hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
            >
                <span x-show="!showAllReviews" x-cloak>Show more reviews ({{ $otherReviews->count() - 3 }})</span>
                <span x-show="showAllReviews" x-cloak>Show fewer reviews</span>
            </button>
        @endif
    </div>
</section>
