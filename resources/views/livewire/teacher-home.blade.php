<div class="mx-auto min-h-screen w-full max-w-3xl px-5 py-8">
    <div class="flex items-center justify-between">
        <a href="{{ route('teacher.home') }}" class="text-lg font-semibold tracking-tight">ClassPulse</a>
        <button type="button" wire:click="logout" class="text-sm text-[#5c564c]">Log out</button>
    </div>

    <h1 class="mt-8 text-3xl font-semibold tracking-tight">Your classrooms</h1>
    <p class="mt-2 text-[#5c564c]">Start one at the beginning of the practical. Students join with the four-digit code.</p>

    <form wire:submit="createSession" class="mt-8 flex flex-col gap-3 sm:flex-row">
        <label class="flex-1">
            <span class="sr-only">Lesson title</span>
            <input
                wire:model="title"
                type="text"
                maxlength="80"
                placeholder="JavaScript practical"
                class="w-full rounded-2xl border border-[#e4ddd0] bg-white px-4 py-3 outline-none focus:border-[#1c1915]"
            >
        </label>
        <button type="submit" class="rounded-2xl bg-[#1c1915] px-5 py-3 font-medium text-white">Start classroom</button>
    </form>
    @error('title') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror

    <div class="mt-8 space-y-3">
        @forelse ($sessions as $session)
            <a href="{{ route('teacher.session', $session->join_code) }}" class="flex items-center justify-between rounded-3xl bg-white px-5 py-4">
                <span>
                    <span class="block font-medium">{{ $session->title }}</span>
                    <span class="text-sm text-[#5c564c]">{{ $session->participants_count }} {{ $session->participants_count === 1 ? 'student' : 'students' }}</span>
                </span>
                <span class="text-2xl font-semibold tracking-[0.2em]">{{ $session->join_code }}</span>
            </a>
        @empty
            <p class="rounded-3xl border border-dashed border-[#d6d0c4] px-5 py-8 text-center text-[#5c564c]">No classrooms yet.</p>
        @endforelse
    </div>
</div>
