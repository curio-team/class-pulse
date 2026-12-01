<div class="mx-auto flex min-h-screen w-full max-w-lg flex-col justify-center px-5 py-10">
    <a href="{{ route('join') }}" class="mb-8 text-lg font-semibold tracking-tight">ClassPulse</a>

    <div class="rounded-3xl bg-white p-6 shadow-[0_20px_50px_-30px_rgba(40,30,10,0.45)] sm:p-8">
        <h1 class="text-3xl font-semibold tracking-tight">Create a teacher account</h1>
        <p class="mt-2 text-[#5c564c]">Students never need an account. This is only for you.</p>

        <form wire:submit="register" class="mt-8 space-y-5">
            <label class="block">
                <span class="text-sm font-medium">Name</span>
                <input wire:model="name" type="text" autocomplete="name" class="mt-2 w-full rounded-2xl border border-[#e4ddd0] bg-[#faf8f4] px-4 py-3 outline-none focus:border-[#1c1915]">
                @error('name') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
            </label>
            <label class="block">
                <span class="text-sm font-medium">Email</span>
                <input wire:model="email" type="email" autocomplete="username" class="mt-2 w-full rounded-2xl border border-[#e4ddd0] bg-[#faf8f4] px-4 py-3 outline-none focus:border-[#1c1915]">
                @error('email') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
            </label>
            <label class="block">
                <span class="text-sm font-medium">Password</span>
                <input wire:model="password" type="password" autocomplete="new-password" class="mt-2 w-full rounded-2xl border border-[#e4ddd0] bg-[#faf8f4] px-4 py-3 outline-none focus:border-[#1c1915]">
                @error('password') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
            </label>
            <label class="block">
                <span class="text-sm font-medium">Confirm password</span>
                <input wire:model="password_confirmation" type="password" autocomplete="new-password" class="mt-2 w-full rounded-2xl border border-[#e4ddd0] bg-[#faf8f4] px-4 py-3 outline-none focus:border-[#1c1915]">
            </label>
            <button type="submit" class="w-full rounded-2xl bg-[#1c1915] px-4 py-3 font-medium text-white">Create account</button>
        </form>

        <p class="mt-6 text-sm text-[#5c564c]">
            Already registered?
            <a href="{{ route('login') }}" class="font-medium text-[#1c1915] underline decoration-[#d6d0c4] underline-offset-4">Log in</a>
        </p>
    </div>
</div>
