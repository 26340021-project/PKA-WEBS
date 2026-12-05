<svg class="{{ $iconClass }}" data-menu-icon="{{ $iconName }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($iconName)
        @case('dashboard')
            <rect x="3.5" y="3.5" width="7" height="7" rx="1.5" />
            <rect class="menu-icon-accent" x="13.5" y="3.5" width="7" height="7" rx="1.5" />
            <rect x="3.5" y="13.5" width="7" height="7" rx="1.5" />
            <rect x="13.5" y="13.5" width="7" height="7" rx="1.5" />
            @break
        @case('applications')
            <path d="M7 3.5h7l4 4v13H7a2 2 0 0 1-2-2v-13a2 2 0 0 1 2-2Z" />
            <path class="menu-icon-accent" d="M14 3.5v5h5" />
            <path d="M9 13h6M9 16.5h6" />
            @break
        @case('recommendations')
            <path class="menu-icon-accent" d="m12 3.5 2.6 5.3 5.9.9-4.3 4.2 1 5.9-5.2-2.8-5.2 2.8 1-5.9-4.3-4.2 5.9-.9L12 3.5Z" />
            @break
        @case('history')
            <circle cx="12" cy="12" r="8.5" />
            <path class="menu-icon-accent" d="M12 7v5l3.5 2" />
            <path d="M4.3 8H2.8V6.5" />
            @break
        @case('profile')
            <circle cx="12" cy="8" r="3.3" />
            <path d="M5 20a7 7 0 0 1 14 0" />
            <path class="menu-icon-accent" d="M8.8 13.9a7 7 0 0 1 6.4 0" />
            @break
        @case('calendar')
            <rect x="3.5" y="5" width="17" height="15.5" rx="2" />
            <path class="menu-icon-accent" d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17" />
            <path d="M8 13h.01M12 13h.01M16 13h.01M8 16.5h.01M12 16.5h.01" />
            @break
        @case('contracts')
            <path d="M3.5 7.5h7l2 2h8v9a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2v-9a2 2 0 0 1 2-2Z" />
            <path class="menu-icon-accent" d="M3.8 7.5v-2a2 2 0 0 1 2-2h4.5l2 2h5.2a2 2 0 0 1 2 2" />
            @break
        @case('insurance')
            <path d="M12 3.5 20 7v5.1c0 4.3-3.1 7.2-8 9.4-4.9-2.2-8-5.1-8-9.4V7l8-3.5Z" />
            <path class="menu-icon-accent" d="m8.5 12 2.3 2.3 4.8-4.8" />
            @break
        @case('jobs')
            <rect x="3.5" y="7.5" width="17" height="13" rx="2" />
            <path d="M9 7.5v-2a1.5 1.5 0 0 1 1.5-1.5h3A1.5 1.5 0 0 1 15 5.5v2M3.5 12h17M10 12v2h4v-2" />
            <path class="menu-icon-accent" d="M10 14h4" />
            @break
        @case('messages')
            <path d="M20.5 11.5a7.5 7.5 0 0 1-7.5 7.5H7l-3.5 2v-5A7.5 7.5 0 1 1 20.5 11.5Z" />
            <path class="menu-icon-accent" d="M8 11.5h.01M12 11.5h.01M16 11.5h.01" />
            @break
        @case('employees')
            <circle cx="9" cy="8" r="3" />
            <path d="M3.5 19a5.5 5.5 0 0 1 11 0M16 5.3a3 3 0 0 1 0 5.4M17 14a5.2 5.2 0 0 1 3.5 5" />
            <path class="menu-icon-accent" d="M6.5 13.8a5.5 5.5 0 0 1 5 0" />
            @break
        @case('logout')
            <path d="M10 4H5.5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2H10" />
            <path class="menu-icon-accent" d="M13 8l4 4-4 4M7.5 12H17" />
            @break
    @endswitch
</svg>
