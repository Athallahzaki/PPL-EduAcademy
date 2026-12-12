<x-layouts.app title="Help Center">
    <div class="mx-auto max-w-4xl space-y-8">
        <section class="rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-700 px-6 py-10 text-center text-white shadow-sm sm:px-10">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-white/15">
                <x-icon name="question-mark-circle" class="h-7 w-7 text-white" />
            </div>
            <h1 class="mt-4 text-3xl font-bold tracking-tight">How can we help?</h1>
            <p class="mt-2 text-indigo-100">Search answers and guidance for learning on EduAcademy.</p>
            <form method="GET" action="{{ route('help') }}" class="mx-auto mt-6 flex max-w-2xl gap-2 rounded-xl bg-white p-2 shadow-lg">
                @if (! empty($filters['category']))
                    <input type="hidden" name="category" value="{{ $filters['category'] }}">
                @endif
                <label for="search" class="sr-only">Search help articles</label>
                <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search a question or topic..." class="min-w-0 flex-1 border-0 bg-transparent px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-0">
                <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">Search</button>
            </form>
        </section>

        <section class="space-y-5 pt-4">
            <div class="flex flex-wrap justify-center gap-2">
                <a href="{{ route('help', request()->except(['category', 'page'])) }}" class="rounded-full border px-4 py-2 text-sm font-medium transition {{ empty($filters['category']) ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-200 bg-white text-gray-600 hover:border-indigo-300 hover:text-indigo-700' }}">All topics</a>
                @foreach ($categories as $category)
                    <a href="{{ route('help', array_merge(request()->except('page'), ['category' => $category])) }}" class="rounded-full border px-4 py-2 text-sm font-medium transition {{ ($filters['category'] ?? '') === $category ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-200 bg-white text-gray-600 hover:border-indigo-300 hover:text-indigo-700' }}">{{ $category }}</a>
                @endforeach
            </div>

            <div class="space-y-3">
                @forelse ($faqs as $faq)
                    <details class="group rounded-xl border border-gray-200 bg-white shadow-sm">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 font-semibold text-gray-900 marker:content-none focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500 sm:px-6">
                            <span class="flex items-center gap-3">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                    <x-icon name="question-mark-circle" class="h-5 w-5" />
                                </span>
                                {{ $faq->question }}
                            </span>
                            <svg class="h-5 w-5 shrink-0 text-gray-400 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </summary>
                        <div class="border-t border-gray-100 px-5 py-4 sm:px-6">
                            <span class="mb-3 inline-flex rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">{{ $faq->category }}</span>
                            <p class="whitespace-pre-line text-sm leading-6 text-gray-600">{{ $faq->answer }}</p>
                        </div>
                    </details>
                @empty
                    <div class="rounded-xl border border-gray-200 bg-white px-6 py-12 text-center shadow-sm">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-indigo-50 text-indigo-600">
                            <x-icon name="question-mark-circle" class="h-6 w-6" />
                        </div>
                        <h2 class="mt-4 text-lg font-semibold text-gray-900">No answers found</h2>
                        <p class="mt-1 text-sm text-gray-500">Try another search term or choose a different topic.</p>
                        <a href="{{ route('help') }}" class="mt-4 inline-flex text-sm font-semibold text-indigo-600 hover:text-indigo-700">Clear search and filters</a>
                    </div>
                @endforelse
            </div>

            <div>{{ $faqs->links() }}</div>
        </section>

        @php
            $forumRoute = auth()->user()->isInstructor()
                ? 'instructor.forums.index'
                : (auth()->user()->isStudent() ? 'student.forums.index' : 'admin.forums.index');
        @endphp
        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Still need help?</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-gray-600">
                        If you couldn't find your answer in the FAQs, contact our support team or discuss your question with the EduAcademy community.
                    </p>
                    <a href="mailto:support@eduacademy.id" class="mt-3 inline-flex text-sm font-medium text-indigo-600 hover:text-indigo-700">
                        support@eduacademy.id
                    </a>
                </div>
                <a href="{{ route($forumRoute) }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    <x-icon name="chat-alt-2" class="h-5 w-5" />
                    Visit Discussion Forum
                </a>
            </div>
        </section>
    </div>
</x-layouts.app>
