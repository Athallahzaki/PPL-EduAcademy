<x-layouts.app title="Review Moderation">
    <div class="space-y-6">
        <x-page-header title="Review Moderation" description="Review course ratings and comments, and remove inappropriate or spam content." />

        <div class="overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Course</th>
                            <th class="px-5 py-3">Student</th>
                            <th class="px-5 py-3">Rating</th>
                            <th class="px-5 py-3">Review</th>
                            <th class="px-5 py-3">Date</th>
                            <th class="px-5 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse ($reviews as $review)
                            <tr>
                                <td class="px-5 py-4 font-medium text-slate-900">{{ $review->course?->title ?? 'Course unavailable' }}</td>
                                <td class="px-5 py-4 text-slate-700">{{ $review->student?->name ?? 'Student unavailable' }}</td>
                                <td class="px-5 py-4 whitespace-nowrap text-amber-500">
                                    {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                                    <span class="text-slate-500">{{ $review->rating }}/5</span>
                                </td>
                                <td class="max-w-md px-5 py-4 whitespace-pre-line text-slate-700">{{ $review->review ?: '—' }}</td>
                                <td class="px-5 py-4 whitespace-nowrap text-slate-500">{{ $review->created_at?->format('d M Y') ?? '—' }}</td>
                                <td class="px-5 py-4 text-right">
                                    <div x-data="{ showDeleteModal: false }">
                                        <button
                                            type="button"
                                            @click="showDeleteModal = true"
                                            class="font-semibold text-rose-600 hover:text-rose-700"
                                        >
                                            Hapus
                                        </button>

                                        <div
                                            x-show="showDeleteModal"
                                            x-cloak
                                            x-on:keydown.escape.window="showDeleteModal = false"
                                            class="fixed inset-0 z-50 overflow-y-auto"
                                            role="dialog"
                                            aria-modal="true"
                                            aria-labelledby="delete-review-title-{{ $review->id }}"
                                            aria-describedby="delete-review-description-{{ $review->id }}"
                                        >
                                            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" @click="showDeleteModal = false"></div>
                                            <div class="flex min-h-full items-center justify-center p-4">
                                                <div class="relative w-full max-w-md space-y-5 rounded-2xl border border-slate-100 bg-white p-6 text-left shadow-xl">
                                                    <div class="flex items-start gap-4">
                                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                                                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3m0 4h.01M10.3 3.86 1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.7 3.86a2 2 0 00-3.4 0z" />
                                                            </svg>
                                                        </span>
                                                        <div>
                                                            <h3 id="delete-review-title-{{ $review->id }}" class="text-base font-bold text-slate-900">Delete this review?</h3>
                                                            <p id="delete-review-description-{{ $review->id }}" class="mt-1 text-sm leading-relaxed text-slate-600">
                                                            The review by {{ $review->student?->name ?? 'an unavailable student' }} for
                                                            {{ $review->course?->title ?? 'an unavailable course' }} will be permanently deleted.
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
                                                        <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}">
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
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500">There are no reviews to moderate yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{ $reviews->links() }}
    </div>
</x-layouts.app>
