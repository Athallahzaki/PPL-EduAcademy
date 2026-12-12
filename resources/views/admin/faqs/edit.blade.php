<x-layouts.app title="Edit FAQ">
    <div class="mx-auto max-w-3xl space-y-6">
        <x-page-header title="Edit FAQ" description="Update this answer in the EduAcademy Help Center." />
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm sm:p-6">
            <form method="POST" action="{{ route('admin.faqs.update', $faq) }}" class="space-y-5">
                @csrf
                @method('PUT')
                @include('admin.faqs._form')
                <x-form-actions :cancel="route('admin.faqs.index')" submit="Save Changes" />
            </form>
        </div>
    </div>
</x-layouts.app>
