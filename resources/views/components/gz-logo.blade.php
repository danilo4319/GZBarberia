@props([
    'size' => 'md',
    'inline' => false,
    'subtitle' => 'ART & STYLE',
])

@php
    $sizeClass = match ($size) {
        'sm' => 'gz-logo--sm',
        'compact' => 'gz-logo--compact',
        default => '',
    };
@endphp

<div {{ $attributes->class(['gz-logo', $sizeClass, 'gz-logo--inline' => $inline]) }} aria-label="GZ Barber Studio - Art & Style">
    <div class="gz-logo__monogram" aria-hidden="true">
        <span class="gz-logo__g">G</span>
        <span class="gz-logo__z">Z</span>
    </div>
    <div class="gz-logo__text">
        <span class="gz-logo__title">BARBER STUDIO</span>
        <div class="gz-logo__rule-wrap">
            <span class="gz-logo__rule" aria-hidden="true"></span>
            <span class="gz-logo__subtitle">{{ $subtitle }}</span>
            <span class="gz-logo__rule" aria-hidden="true"></span>
        </div>
    </div>
</div>
