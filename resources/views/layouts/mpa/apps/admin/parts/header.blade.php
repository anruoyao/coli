<header class="admin-topbar admin-glass">
    <x-admin.button type="button" id="admin-navigation-open" aria-controls="admin-navigation" aria-expanded="false" aria-haspopup="dialog">Menu</x-admin.button>
    <span class="admin-topbar-context">{{ __('admin/labels.admin_panel') }}</span>
    <div class="admin-topbar-actions">
        @yield('headerButtons')
        <x-admin.button type="button" id="admin-shortcuts-button" aria-haspopup="dialog" aria-label="Keyboard shortcuts" title="Keyboard shortcuts">?</x-admin.button>
        <a class="admin-profile" href="{{ me()->profile_url }}" aria-label="{{ me()->username }} · Profile">
            <img src="{{ me()->avatar_url }}" alt="" width="32" height="32">
        </a>
    </div>
</header>
