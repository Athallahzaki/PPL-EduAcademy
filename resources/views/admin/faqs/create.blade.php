<x-layouts.app title="Create FAQ">
    <div class="mx-auto max-w-3xl space-y-6">
        <x-page-header title="Create FAQ" description="Add an answer to the EduAcademy Help Center." />
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <form method="POST" action="{{ route('admin.faqs.store') }}" class="space-y-5">
                @csrf
                @include('admin.faqs._form')
                <x-form-actions :cancel="route('admin.faqs.index')" submit="Create FAQ" />
            </form>
        </div>
    </div>
</x-layouts.app>
