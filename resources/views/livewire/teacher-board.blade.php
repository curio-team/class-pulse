<div class="mx-auto min-h-screen w-full max-w-6xl px-5 py-6" wire:poll.2s x-data="{ shot: window.classpulseShot ?? null }" x-effect="window.classpulseShot = shot" x-on:keydown.escape.window="shot = null">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <a href="{{ route('teacher.home') }}" class="text-lg font-semibold tracking-tight">ClassPulse</a>
                <span class="text-sm text-[#5c564c]">{{ $classSession->title }}</span>
            </div>
            <p class="mt-4 text-sm uppercase tracking-[0.2em] text-[#8a8378]">Klascode</p>
            <p class="text-6xl font-semibold tracking-[0.18em]">{{ $classSession->join_code }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                x-data
                x-on:click="document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen()"
                class="rounded-full bg-white px-4 py-2 text-sm font-medium"
            >
                Volledig scherm
            </button>
            <button
                type="button"
                wire:click="resetRoom"
                wire:confirm="Iedereen weer op bezig zetten en de vragen en screenshots wissen?"
                class="rounded-full bg-[#1c1915] px-4 py-2 text-sm font-medium text-white"
            >
                Klas resetten
            </button>
            <button type="button" wire:click="logout" class="rounded-full px-4 py-2 text-sm text-[#5c564c]">Uitloggen</button>
        </div>
    </div>

    <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ([
            'ready' => ['label' => 'Klaar', 'swatch' => 'bg-emerald-600'],
            'working' => ['label' => 'Bezig', 'swatch' => 'bg-amber-500'],
            'stuck' => ['label' => 'Vast', 'swatch' => 'bg-rose-600'],
            'questions' => ['label' => 'Vragen', 'swatch' => 'bg-[#1c1915]'],
        ] as $key => $stat)
            <div class="rounded-3xl bg-white px-4 py-4">
                <div class="flex items-center gap-2 text-sm text-[#5c564c]">
                    <span class="size-2.5 rounded-full {{ $stat['swatch'] }}"></span>
                    {{ $stat['label'] }}
                </div>
                <p class="mt-2 text-3xl font-semibold">{{ $counts[$key] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-[#5c564c]">
        <p>{{ $counts['connected'] }} {{ $counts['connected'] === 1 ? 'leerling verbonden' : 'leerlingen verbonden' }} · {{ $counts['percent'] }}% klaar</p>
        @if ($counts['total'] > 0 && $counts['percent'] >= 80)
            <p class="rounded-full bg-emerald-600 px-3 py-1 font-medium text-white">Het grootste deel van de klas is klaar</p>
        @endif
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
        <div>
            @if ($participants->isEmpty())
                <p class="rounded-3xl border border-dashed border-[#d6d0c4] px-5 py-16 text-center text-[#5c564c]">Wachten op de eerste leerling.</p>
            @else
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                    @foreach ($participants as $participant)
                        @php
                            $tone = match ($participant->status) {
                                \App\Enums\ParticipantStatus::Ready => 'bg-emerald-600 text-white',
                                \App\Enums\ParticipantStatus::Working => 'bg-amber-500 text-amber-950',
                                \App\Enums\ParticipantStatus::Stuck => 'bg-rose-600 text-white',
                            };
                        @endphp
                        <div @class([
                            'relative rounded-3xl px-4 py-5',
                            'bg-stone-200 text-stone-500' => $participant->isOffline(),
                            $tone => ! $participant->isOffline(),
                        ])>
                            @if ($participant->needs_help)
                                <span class="absolute top-3 right-3 flex size-7 items-center justify-center rounded-full bg-white text-sm font-semibold text-[#1c1915]">?</span>
                            @endif
                            <p class="truncate pr-8 text-lg font-medium">{{ $participant->name }}</p>
                            <p class="mt-1 text-xs uppercase tracking-wider opacity-75">
                                {{ $participant->isOffline() ? 'Weg' : $participant->status->label() }}
                            </p>
                            @if ($url = $participant->screenshotUrl())
                                <button
                                    type="button"
                                    class="mt-3 block w-full overflow-hidden rounded-2xl bg-white/90"
                                    data-shot="{{ $url }}"
                                    x-on:click="shot = $el.dataset.shot"
                                >
                                    <img src="{{ $url }}" alt="Screenshot van {{ $participant->name }}" class="h-24 w-full object-cover">
                                    <span class="block px-2 py-1 text-center text-xs font-medium text-[#1c1915]">Vergroten</span>
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <aside class="h-fit rounded-3xl bg-white p-5">
            <h2 class="text-lg font-semibold">Hulprij</h2>
            @if ($helpQueue->isEmpty())
                <p class="mt-4 text-sm text-[#5c564c]">Niemand wacht.</p>
            @else
                <ol class="mt-4 space-y-3">
                    @foreach ($helpQueue as $entry)
                        <li class="flex items-center justify-between gap-3" wire:key="help-{{ $entry->id }}" data-queue="{{ $entry->id }}">
                            <div>
                                <p class="font-medium">{{ $loop->iteration }}. {{ $entry->name }}</p>
                                <p class="text-sm text-[#5c564c]">{{ $entry->helpWaitLabel() }}@if($entry->isOffline()) · weg @endif</p>
                            </div>
                            <button type="button" wire:click="resolve({{ $entry->id }})" class="rounded-full bg-[#f3efe6] px-3 py-1 text-sm">Opgelost</button>
                        </li>
                    @endforeach
                </ol>
            @endif
        </aside>
    </div>

    <div
        x-show="shot"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-[#1c1915]/85 p-4 sm:p-8"
        x-on:click="shot = null"
    >
        <img :src="shot" alt="" class="max-h-full max-w-full rounded-2xl object-contain" x-on:click.stop>
    </div>
</div>
