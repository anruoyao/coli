<header class="admin-topbar">
    <button type="button" class="admin-icon-button" id="admin-navigation-open" aria-label="{{ __('admin/workspace.menu') }}" aria-controls="admin-navigation" aria-expanded="false" aria-haspopup="dialog">
        <x-admin.symbol name="menu" />
    </button>
    <nav class="admin-breadcrumb" aria-label="{{ __('admin/workspace.breadcrumb') }}">
        <ol>
            <li><a href="{{ $adminNavigation['home'] }}">{{ $adminNavigation['current']['group'] ?? __('admin/workspace.title') }}</a></li>
            @if($adminNavigation['current'])
                <li class="admin-breadcrumb-current"><x-admin.symbol name="chevron-right" /><span>{{ $adminNavigation['current']['label'] }}</span></li>
            @endif
        </ol>
    </nav>
    <button type="button" class="admin-jump-trigger" id="admin-jump-open" aria-label="{{ __('admin/workspace.jump') }}" aria-controls="admin-jump" aria-haspopup="dialog">
        <x-admin.symbol name="search" />
        <span>{{ __('admin/workspace.jump') }}</span><kbd data-admin-jump-key>Ctrl K</kbd>
    </button>
    <div class="admin-topbar-actions">
        @yield('headerButtons')
        <a class="admin-site-link" href="{{ route('user.desktop.index') }}" target="_blank" rel="noopener" aria-label="{{ __('admin/workspace.site') }} · {{ __('admin/workspace.new_tab') }}" title="{{ __('admin/workspace.site') }}">
            <span>{{ __('admin/workspace.site') }}</span><x-admin.symbol name="external" />
        </a>
        <button class="admin-icon-button admin-help-button" type="button" id="admin-shortcuts-button" aria-haspopup="dialog" aria-label="{{ __('admin/workspace.shortcuts') }}" title="{{ __('admin/workspace.shortcuts') }}"><x-admin.symbol name="help" /></button>
        <details class="admin-account" id="admin-account">
            <summary class="admin-profile" aria-label="{{ __('admin/workspace.account') }} · {{ me()->username }}">
                <img src="{{ me()->avatar_url }}" alt="" width="30" height="30">
                <x-admin.symbol name="chevron-down" />
            </summary>
            <div class="admin-account-menu">
                <div class="admin-account-name"><strong>{{ me()->username }}</strong><span>{{ __('admin/workspace.title') }}</span></div>
                <a href="{{ me()->profile_url }}">{{ __('admin/workspace.profile') }}</a>
                <a href="{{ route('user.auth.logout') }}">{{ __('labels.logout') }}</a>
            </div>
        </details>
    </div>
</header>
