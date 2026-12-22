@props([
    'title' => null,
    'subtitle' => null,
    'class' => '',
])

<div {{ $attributes->merge(['class' => trim('card '.$class)]) }}>
    @if ($title || isset($headerAction))
        <div class="card-header">
            <div>
                @if ($title)
                    <h2 class="card-title">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="text-muted-green small mb-0 mt-1">{{ $subtitle }}</p>
                @endif
            </div>
            @if (isset($headerAction))
                <div>
                    {{ $headerAction }}
                </div>
            @endif
        </div>
    @endif

    {{ $slot }}
</div>
