<x-instructor.course-layout :course="$course">
    <x-card>
        <form method="POST" action="{{ route('instructor.courses.live-sessions.store', $course) }}">
            @include('instructor.live-sessions._form')
        </form>
    </x-card>
</x-instructor.course-layout>