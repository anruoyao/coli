<aside class="admin-sidebar" aria-label="{{ __('admin/workspace.navigation') }}">
    <div id="admin-navigation-panel">
        <div class="admin-nav-brand">
            <a href="{{ $adminNavigation['home'] }}" class="admin-brand-link">
                <span class="admin-brand-mark"><img src="{{ asset('assets/logos/light.png') }}" alt="" width="27" height="27"></span>
                <span class="admin-brand-copy"><strong>{{ config('app.name') }}</strong><small>{{ __('admin/workspace.title') }}</small></span>
            </a>
            <button class="admin-icon-button admin-nav-close" type="button" data-close-dialog aria-label="{{ __('admin/workspace.close_menu') }}">
                <x-admin.symbol name="close" />
            </button>
        </div>

        <nav class="admin-nav-list" aria-label="{{ __('admin/workspace.navigation') }}">
            @foreach($adminNavigation['groups'] as $key => $group)
                @if($key === 'workspace')
                    <section class="admin-nav-group" aria-label="{{ $group['label'] }}">
                        <p class="admin-nav-label">{{ $group['label'] }}</p>
                        @foreach($group['items'] as $item)
                            <x-admin.nav-item :href="$item['href']" :iconName="$item['icon']" :current="$item['active']" :text="$item['label']" />
                        @endforeach
                    </section>
                @else
                    <details class="admin-nav-group" data-nav-group="{{ $key }}" @if($key === 'safety' || collect($group['items'])->contains('active', true)) open @endif>
                        <summary class="admin-nav-label">{{ $group['label'] }}<x-admin.symbol name="chevron-down" /></summary>
                        @foreach($group['items'] as $item)
                            <x-admin.nav-item :href="$item['href']" :iconName="$item['icon']" :current="$item['active']" :text="$item['label']" />
                        @endforeach
                    </details>
                @endif
            @endforeach
        </nav>

        <div class="admin-nav-footer">
            @if(me()->isRoot() || me()->isAdmin())
                <x-admin.nav-item :href="url(config('log-viewer.route_path'))" iconName="doc-01" :text="__('admin/workspace.logs')" />
            @endif
            <x-admin.nav-item :href="route('document.help.index')" iconName="help-01" :text="__('admin/workspace.help')" target="_blank" rel="noopener" />
            <div class="admin-nav-footnote"><span>{{ config('app.name') }}</span><span>v{{ $appVersion }}</span></div>
            @unless(config('app.hide_author_attribution'))
                <a class="admin-nav-credit" href="https://www.terla.me" target="_blank" rel="noopener">Mansur Terla</a>
            @endunless
        </div>
    </div>
</aside>
<dialog class="admin-ops-dialog admin-nav-drawer" id="admin-navigation" aria-label="{{ __('admin/workspace.navigation') }}"></dialog>
