@props(['class' => ''])

{{-- macOS switch (track + sliding knob): switching themes expands a
     circle from this toggle (top-right of the toolbar / menu bar) to
     every corner. The knob slide and sun/moon morph are pure CSS keyed
     off `html.dark` (app.css); app.js handles the click, persistence
     (`aria-checked`) and the reveal animation. --}}
<button
    type="button"
    role="switch"
    data-theme-toggle
    aria-checked="false"
    aria-label="Switch to dark mode"
    title="Switch to dark mode"
    {{ $attributes->merge(['class' => 'theme-toggle' . ($class ? ' ' . $class : '')]) }}
>
    <span class="theme-toggle-thumb" aria-hidden="true">
        <svg class="theme-toggle-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
            <g class="theme-sun-rays">
                <path d="M12 2v2.2" />
                <path d="M12 19.8V22" />
                <path d="M4.9 4.9l1.6 1.6" />
                <path d="M17.5 17.5l1.6 1.6" />
                <path d="M2 12h2.2" />
                <path d="M19.8 12H22" />
                <path d="M4.9 19.1l1.6-1.6" />
                <path d="M17.5 6.5l1.6-1.6" />
            </g>
            <circle class="theme-sun" cx="12" cy="12" r="4.2" fill="currentColor" stroke="none" />
            <path class="theme-moon" d="M20.8 14.5A8.6 8.6 0 1 1 9.5 3.2a7 7 0 0 0 11.3 11.3Z" fill="currentColor" stroke="none" />
        </svg>
    </span>
</button>
