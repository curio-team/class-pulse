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
            <h1 class="text-3xl font-semibold tracking-tight">What's your name?</h1>
            <p class="mt-2 text-[#5c564c]">You'll land on the status buttons right after this.</p>

            <form wire:submit="join" class="mt-8 space-y-5">
                <label class="block">
                    <span class="text-sm font-medium">Your name</span>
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
                <button type="submit" class="w-full rounded-2xl bg-[#1c1915] px-4 py-3 text-lg font-medium text-white">Join</button>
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
            <span x-text="online ? 'Connected' : 'Connecting'"></span>
            <span class="text-[#8a8378]">· {{ $participant->name }}</span>
        </div>

        <h1 class="text-3xl font-semibold tracking-tight">How are you doing?</h1>

        <div class="mt-6 space-y-3">
            @foreach ([
                'ready' => ['label' => "I'm ready", 'on' => 'bg-emerald-600 text-white ring-emerald-700', 'dot' => 'bg-emerald-600'],
                'working' => ['label' => 'Still working', 'on' => 'bg-amber-500 text-amber-950 ring-amber-600', 'dot' => 'bg-amber-500'],
                'stuck' => ['label' => "I'm stuck", 'on' => 'bg-rose-600 text-white ring-rose-700', 'dot' => 'bg-rose-600'],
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
                        {{ $selected ? 'Selected' : 'Tap to select' }}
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
                    I have a question
                </span>
                <span class="text-sm font-normal {{ $participant->needs_help ? 'opacity-80' : 'text-[#8a8378]' }}">
                    {{ $participant->needs_help ? 'Teacher can see you' : 'Tap to ask' }}
                </span>
            </span>
            <span class="mt-2 block text-sm {{ $participant->needs_help ? 'text-white/75' : 'text-[#5c564c]' }}">
                Let your teacher know you need some help. You can still be working.
            </span>
        </button>
    @endif
</div>
