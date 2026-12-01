<div class="mx-auto flex min-h-screen w-full max-w-lg flex-col justify-center px-5 py-10">
    <div class="mb-8 flex items-center justify-between text-sm">
        <p class="text-lg font-semibold tracking-tight">ClassPulse</p>
        <a href="{{ route('teacher.home') }}" class="text-[#5c564c] underline decoration-[#d6d0c4] underline-offset-4">Ik ben de docent</a>
    </div>

    <div class="rounded-3xl bg-white p-6 shadow-[0_20px_50px_-30px_rgba(40,30,10,0.45)] sm:p-8">
        <h1 class="text-3xl font-semibold tracking-tight">Doe mee met de les</h1>
        <p class="mt-2 text-[#5c564c]">Vul je naam en de code van het bord in. Het duurt een paar seconden.</p>

        <form wire:submit="join" class="mt-8 space-y-5">
            <label class="block">
                <span class="text-sm font-medium">Je naam</span>
                <input
                    wire:model="name"
                    type="text"
                    maxlength="40"
                    autocomplete="nickname"
                    autofocus
                    placeholder="Lucas"
                    class="mt-2 w-full rounded-2xl border border-[#e4ddd0] bg-[#faf8f4] px-4 py-3 text-lg outline-none focus:border-[#1c1915]"
                >
                @error('name') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
            </label>

            <label class="block">
                <span class="text-sm font-medium">Klascode</span>
                <input
                    wire:model="code"
                    type="text"
                    inputmode="numeric"
                    maxlength="4"
                    autocomplete="off"
                    placeholder="4826"
                    class="mt-2 w-full rounded-2xl border border-[#e4ddd0] bg-[#faf8f4] px-4 py-3 text-center text-4xl font-semibold tracking-[0.3em] outline-none focus:border-[#1c1915]"
                >
                @error('code') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
            </label>

            <button type="submit" class="w-full rounded-2xl bg-[#1c1915] px-4 py-3 text-lg font-medium text-white">
                Meedoen
            </button>
        </form>
    </div>
</div>
