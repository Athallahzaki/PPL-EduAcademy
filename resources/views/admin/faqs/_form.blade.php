<div>
    <label for="question" class="mb-1.5 block text-sm font-medium text-gray-700">Question</label>
    <input id="question" name="question" type="text" value="{{ old('question', $faq->question ?? '') }}" maxlength="255" required autofocus class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
    @error('question') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
</div>

<div>
    <label for="answer" class="mb-1.5 block text-sm font-medium text-gray-700">Answer</label>
    <textarea id="answer" name="answer" rows="7" required class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">{{ old('answer', $faq->answer ?? '') }}</textarea>
    @error('answer') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
</div>

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="category" class="mb-1.5 block text-sm font-medium text-gray-700">Category</label>
        <input id="category" name="category" type="text" value="{{ old('category', $faq->category ?? 'General') }}" maxlength="255" class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
        @error('category') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="order_number" class="mb-1.5 block text-sm font-medium text-gray-700">Display order</label>
        <input id="order_number" name="order_number" type="number" min="0" value="{{ old('order_number', $faq->order_number ?? 0) }}" class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
        @error('order_number') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
    </div>
</div>

<div>
    <input type="hidden" name="is_published" value="0">
    <label for="is_published" class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-700">
        <input id="is_published" name="is_published" type="checkbox" value="1" @checked((string) old('is_published', isset($faq) ? (int) $faq->is_published : 1) === '1') class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
        Published and visible to learners
    </label>
    @error('is_published') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
</div>
