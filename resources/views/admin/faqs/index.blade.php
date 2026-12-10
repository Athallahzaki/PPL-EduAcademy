<x-layouts.app title="Manage FAQ">
    <div class="space-y-6">
        <x-page-header title="Manage FAQ" description="Create and organize answers available in the EduAcademy Help Center.">
            <x-slot:actions>
                <x-button :href="route('admin.faqs.create')">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Add FAQ
                </x-button>
            </x-slot:actions>
        </x-page-header>

        <form method="GET" action="{{ route('admin.faqs.index') }}" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2">
                    <label for="search" class="mb-1.5 block text-sm font-medium text-gray-700">Search questions and answers</label>
                    <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Enter a keyword..." class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                </div>
                <div>
                    <label for="category" class="mb-1.5 block text-sm font-medium text-gray-700">Category</label>
                    <select id="category" name="category" class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="mb-1.5 block text-sm font-medium text-gray-700">Status</label>
                    <select id="status" name="status" class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                        <option value="">All statuses</option>
                        <option value="published" @selected(($filters['status'] ?? '') === 'published')>Published</option>
                        <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>Draft</option>
                    </select>
                </div>
            </div>
            <div class="mt-4 flex justify-end gap-2">
                <a href="{{ route('admin.faqs.index') }}" class="rounded-lg px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100">Clear</a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">Apply filters</button>
            </div>
        </form>

        <x-table>
            <x-slot:headers>
                <th scope="col" class="px-6 py-3.5">Question & Answer</th>
                <th scope="col" class="px-6 py-3.5">Category</th>
                <th scope="col" class="px-6 py-3.5">Order</th>
                <th scope="col" class="px-6 py-3.5">Status</th>
                <th scope="col" class="px-6 py-3.5 text-right">Actions</th>
            </x-slot:headers>

            @forelse ($faqs as $faq)
                <tr class="transition-colors hover:bg-gray-50/75">
                    <td class="max-w-xl px-6 py-4">
                        <p class="font-medium text-gray-900">{{ $faq->question }}</p>
                        <p class="mt-1 truncate text-sm text-gray-500">{{ $faq->answer }}</p>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <x-badge variant="indigo">{{ $faq->category }}</x-badge>
                    </td>
                    <td class="px-6 py-4 text-sm text-gray-600">{{ $faq->order_number }}</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        @if ($faq->is_published)
                            <x-badge variant="active">Published</x-badge>
                        @else
                            <x-badge variant="gray">Draft</x-badge>
                        @endif
                    </td>
                    <x-table.actions>
                        <x-row-action :href="route('admin.faqs.edit', $faq)">Edit</x-row-action>
                        <x-row-action
                            :action="route('admin.faqs.destroy', $faq)"
                            method="DELETE"
                            variant="danger"
                            confirm="Delete this FAQ? This action cannot be undone."
                        >Delete</x-row-action>
                    </x-table.actions>
                </tr>
            @empty
                <x-table.empty colspan="5" message="No FAQs match these filters. Add a FAQ or change your search." />
            @endforelse
        </x-table>

        <div>{{ $faqs->links() }}</div>
    </div>
</x-layouts.app>
