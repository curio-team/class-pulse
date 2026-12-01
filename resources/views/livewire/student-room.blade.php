<div @class(['mx-auto flex min-h-screen w-full max-w-lg flex-col px-5 py-8', 'justify-center' => $participant === null]) @if($participant) wire:poll.15s="heartbeat" @endif>
    <div class="mb-8 flex items-start justify-between gap-4">
        <div>
            <p class="text-lg font-semibold tracking-tight">ClassPulse</p>
            <p class="mt-1 text-sm text-[#5c564c]">{{ $classSession->title }}</p>
        </div>
        <p class="text-2xl font-semibold tracking-[0.25em]">{{ $classSession->join_code }}</p>
    </div>

    @if ($participant === null)
        <div class="rounded-3xl bg-white p-6 shadow-[0_20px_50px_-30px_rgba(40,30,10,0.45)] sm:p-8">
            <h1 class="text-3xl font-semibold tracking-tight">Hoe heet je?</h1>
            <p class="mt-2 text-[#5c564c]">Daarna kom je meteen bij de knoppen.</p>

            <form wire:submit="join" class="mt-8 space-y-5">
                <label class="block">
                    <span class="text-sm font-medium">Je naam</span>
                    <input
                        wire:model="name"
                        type="text"
                        maxlength="40"
                        autocomplete="nickname"
                        autofocus
                        class="mt-2 w-full rounded-2xl border border-[#e4ddd0] bg-[#faf8f4] px-4 py-3 text-lg outline-none focus:border-[#1c1915]"
                    >
                    @error('name') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
                </label>
                <button type="submit" class="w-full rounded-2xl bg-[#1c1915] px-4 py-3 text-lg font-medium text-white">Meedoen</button>
            </form>
        </div>
    @else
        <div
            class="mb-6 flex items-center gap-2 text-sm text-[#5c564c]"
            x-data="{ online: false }"
            x-init="
                const connection = window.Echo?.connector?.pusher?.connection;
                if (! connection) return;
                const mark = () => online = connection.state === 'connected';
                connection.bind('state_change', mark);
                mark();
            "
        >
            <span class="size-2.5 rounded-full" :class="online ? 'bg-emerald-500' : 'bg-stone-400'"></span>
            <span x-text="online ? 'Verbonden' : 'Verbinden'"></span>
            <span class="text-[#8a8378]">· {{ $participant->name }}</span>
        </div>

        <h1 class="text-3xl font-semibold tracking-tight">Hoe gaat het?</h1>

        <div class="mt-6 space-y-3">
            @foreach ([
                'ready' => ['label' => 'Ik ben klaar', 'on' => 'bg-emerald-600 text-white ring-emerald-700', 'dot' => 'bg-emerald-600'],
                'working' => ['label' => 'Ik ben bezig', 'on' => 'bg-amber-500 text-amber-950 ring-amber-600', 'dot' => 'bg-amber-500'],
                'stuck' => ['label' => 'Ik kom er niet uit', 'on' => 'bg-rose-600 text-white ring-rose-700', 'dot' => 'bg-rose-600'],
            ] as $value => $option)
                @php $selected = $participant->status->value === $value; @endphp
                <button
                    type="button"
                    wire:click="setStatus('{{ $value }}')"
                    wire:key="status-{{ $value }}"
                    @class([
                        'flex w-full items-center justify-between rounded-3xl px-5 py-5 text-left text-xl font-medium ring-2 ring-transparent',
                        $option['on'] => $selected,
                        'bg-white text-[#1c1915]' => ! $selected,
                    ])
                >
                    <span class="flex items-center gap-3">
                        <span @class(['size-3 rounded-full', $selected ? 'bg-white/80' : $option['dot']])></span>
                        {{ $option['label'] }}
                    </span>
                    <span class="text-sm font-normal {{ $selected ? 'opacity-80' : 'text-[#8a8378]' }}">
                        {{ $selected ? 'Gekozen' : 'Tik om te kiezen' }}
                    </span>
                </button>
            @endforeach
        </div>

        <button
            type="button"
            wire:click="toggleQuestion"
            @class([
                'mt-6 w-full rounded-3xl px-5 py-5 text-left',
                'bg-[#1c1915] text-white' => $participant->needs_help,
                'bg-white text-[#1c1915]' => ! $participant->needs_help,
            ])
        >
            <span class="flex items-center justify-between text-xl font-medium">
                <span class="flex items-center gap-3">
                    <span class="text-2xl leading-none">?</span>
                    Ik heb een vraag
                </span>
                <span class="text-sm font-normal {{ $participant->needs_help ? 'opacity-80' : 'text-[#8a8378]' }}">
                    {{ $participant->needs_help ? 'De docent ziet je' : 'Tik om te vragen' }}
                </span>
            </span>
            <span class="mt-2 block text-sm {{ $participant->needs_help ? 'text-white/75' : 'text-[#5c564c]' }}">
                Laat de docent weten dat je hulp nodig hebt. Je kunt nog steeds bezig zijn.
            </span>
        </button>

        <div
            class="mt-6 rounded-3xl bg-white p-5"
            x-data
            x-on:paste.window="
                const image = [...($event.clipboardData?.items ?? [])].find((item) => item.type.startsWith('image/'));
                if (! image) return;
                const file = image.getAsFile();
                if (! file) return;
                $event.preventDefault();
                $wire.upload('screenshot', file);
            "
        >
            <h2 class="text-lg font-semibold">Screenshot</h2>
            <p class="mt-1 text-sm text-[#5c564c]">Plak een schermafbeelding met Ctrl+V, of kies een bestand. Er is er één tegelijk. Een nieuwe vervangt de vorige.</p>

            @if ($participant->screenshotUrl())
                <img src="{{ $participant->screenshotUrl() }}" alt="Jouw screenshot" class="mt-4 max-h-48 w-full rounded-2xl object-contain bg-[#faf8f4]">
                <button type="button" wire:click="clearScreenshot" class="mt-3 text-sm text-[#5c564c] underline decoration-[#d6d0c4] underline-offset-4">Screenshot verwijderen</button>
            @endif

            <label class="mt-4 block">
                <span class="text-sm font-medium">Bestand kiezen</span>
                <input wire:model="screenshot" type="file" accept="image/*" class="mt-2 block w-full text-sm text-[#5c564c] file:mr-3 file:rounded-full file:border-0 file:bg-[#f3efe6] file:px-4 file:py-2 file:text-sm file:font-medium file:text-[#1c1915]">
            </label>
            <p wire:loading wire:target="screenshot" class="mt-3 text-sm text-[#5c564c]">Bezig met uploaden…</p>
            @error('screenshot') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
    @endif
</div>
