<x-instructor.course-layout :course="$course" :title="'Edit Live Session - ' . $liveSession->title">
    <x-card>
        <form method="POST" action="{{ route('instructor.courses.live-sessions.update', [$course, $liveSession]) }}">
            @method('PUT')
            @include('instructor.live-sessions._form', ['submitLabel' => 'Simpan Perubahan'])
        </form>
    </x-card>
</x-instructor.course-layout>