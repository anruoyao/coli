@php($adminTheme = ($adminTheme ?? session('admin.theme', theme_name())) ?: 'dark')
<aside class="admin-sidebar admin-glass" aria-label="Sidebar">
    <div id="admin-navigation-panel">
        <div class="admin-nav-brand">
            <a href="{{ route(me()->can('admin.dashboard.view') ? 'admin.dash.index' : 'admin.operations.index') }}" class="flex items-center gap-2">
                <img class="h-5" src="{{ asset('assets/logos/'.$adminTheme.'.png') }}" alt="{{ config('app.name') }}">
                <span class="font-bold text-lab-pr">
                    {{ __('admin/labels.admin_panel') }}
                </span>
            </a>
            <button class="admin-ops-button admin-nav-close" type="button" data-close-dialog aria-label="Close menu">×</button>
        </div>
        <nav class="admin-nav-list" aria-label="Admin navigation">
            <x-admin.nav-item
                href="{{ route('user.desktop.index') }}"
                iconName="home-01"
                iconType="solar"
                :trailingIcon="true"
                trailingIconName="arrow-up-right"
                trailingIconType="line"
                target="_blank"
            text="{{ __('admin/sidebar.home') }}"/>
            <hr>
            @can('admin.dashboard.view')
            <x-admin.nav-item
                href="{{ route('admin.dash.index') }}"
                iconName="dash-02"
                iconType="solar"
                :current="route_is('admin.dash.*')"
            text="{{ __('admin/sidebar.dashboard') }}"/>
            @endcan
            @foreach([
                'admin.moderation.view' => ['Moderation', 'admin.moderation.index', 'flag-01', 'admin.moderation.*'],
                'admin.system.view' => ['System health', 'admin.system.index', 'wifi', 'admin.system.*'],
                'admin.audit.view' => ['Audit log', 'admin.audit.index', 'doc-01', 'admin.audit.*'],
                'admin.permissions.manage' => ['Role permissions', 'admin.permissions.index', 'settings-01', 'admin.permissions.*'],
                'admin.reviews.access' => ['Second review', 'admin.reviews.index', 'verif-01', 'admin.reviews.*'],
            ] as $permission => [$label, $routeName, $icon, $pattern])
                @can($permission)
                    <x-admin.nav-item :href="route($routeName)" :iconName="$icon" iconType="solar" :current="route_is($pattern)" :text="$label" />
                @endcan
            @endforeach
            @can('admin.moderation.view')
                <x-admin.nav-item :href="route('admin.dmca.index')" iconName="flag-01" iconType="solar" :current="route_is('admin.dmca.*')" :text="__('compliance.dmca_title')" />
            @endcan


            @if(me()->isAdmin() || me()->isRoot())
            <x-admin.nav-item
                href="{{ route('admin.lab.index') }}"
                iconName="lab-01"
                iconType="solar"
                :current="route_is('admin.lab.*')"
            text="{{ __('admin/sidebar.lab_tools') }}"/>
            @endif

            @can('admin.users.view')
            <x-admin.nav-item
                href="{{ route('admin.users.index') }}"
                iconName="users-01"
                iconType="solar"
                :current="route_is('admin.users.*')"
            text="{{ __('admin/sidebar.users') }}"/>
            @endcan

            @if(me()->isAdmin() || me()->isRoot())
            <x-admin.nav-item
                href="{{ route('admin.presence.index') }}"
                iconName="wifi"
                iconType="solar"
                :current="route_is('admin.presence.*')"
            text="{{ __('admin/sidebar.online_users') }}"/>
            @endif

            <hr>

            @if(me()->isAdmin() || me()->isRoot())
            <x-admin.nav-item
                href="{{ route('admin.config.index') }}"
                iconName="settings-01"
                iconType="solar"
                :current="route_is('admin.config.*') || route_is('admin.categories.*') || route_is('admin.lang.*') || route_is('admin.currency.*') || route_is('admin.pages.*')"
            text="{{ __('admin/sidebar.settings') }}"/>
            @endif

            <hr>

            @can('admin.posts.manage')
            <x-admin.nav-item
                href="{{ route('admin.posts.index') }}"
                iconName="video-lib"
                iconType="solar"
                :current="route_is('admin.posts.*')"
            text="{{ __('admin/sidebar.publications') }}"/>
            @endcan

            @can('admin.collections.manage')
            <x-admin.nav-item
                href="{{ route('admin.collections.index') }}"
                iconName="library"
                iconType="solar"
                :current="route_is('admin.collections.*')"
            text="{{ __('admin/sidebar.collections') }}"/>
            @endcan

            @can('admin.events.manage')
            <x-admin.nav-item :href="route('admin.events.index')" iconName="library" iconType="solar"
                :current="route_is('admin.events.*')" :text="__('events.heading')" />
            @endcan

            @can('admin.tags.manage')
            <x-admin.nav-item :href="route('admin.tags.index')" iconName="library" iconType="solar"
                :current="route_is('admin.tags.*')" :text="__('admin/tags.title')" />
            @endcan

            @if(me()->isAdmin() || me()->isRoot())
            <x-admin.nav-item
                href="{{ route('admin.ads.index') }}"
                iconName="chart-01"
                iconType="solar"
                :current="route_is('admin.ads.*')"
            text="{{ __('admin/sidebar.ads_manager') }}"/>
            @endif

            @if(me()->isAdmin() || me()->isRoot())
            <x-admin.nav-item
                href="{{ route('admin.stories.index') }}"
                iconName="story-01"
                iconType="solar"
                :current="route_is('admin.stories.*')"
            text="{{ __('admin/sidebar.stories') }}"/>
            @endif

            @if(me()->isAdmin() || me()->isRoot())
            <x-admin.nav-item
                href="{{ route('admin.market.index') }}"
                iconName="bag-01"
                iconType="solar"
                :current="route_is('admin.market.*')"
            text="{{ __('admin/sidebar.marketplace') }}"/>
            @endif

            @if(me()->isAdmin() || me()->isRoot())
            <x-admin.nav-item
                href="{{ route('admin.jobs.index') }}"
                iconName="case-01"
                iconType="solar"
                :current="route_is('admin.jobs.*')"
            text="{{ __('admin/sidebar.jobs') }}"/>
            @endif
            @if(me()->isAdmin() || me()->isRoot())
            <x-admin.nav-item
                href="{{ route('admin.chats.index') }}"
                iconName="chat-01"
                iconType="solar"
                :current="route_is('admin.chats.*')"
            text="{{ __('admin/sidebar.chats_groups') }}"/>
            @endif

            <hr>

            @can('admin.finance.view')
            <x-admin.nav-item
                href="{{ route('admin.commissions.index') }}"
                iconName="briefcase-01"
                iconType="solar"
                :current="route_is('admin.commissions.*')"
            text="Commissions"/>
            @endcan

            @can('admin.finance.view')
            <x-admin.nav-item
                href="{{ route('admin.payments.index') }}"
                iconName="banknote-01"
                iconType="solar"
                :current="route_is('admin.payments.*')"
            text="{{ __('admin/sidebar.payments') }}"/>
            @endcan

            @if(me()->isAdmin() || me()->isRoot())
            <x-admin.nav-item
                href="{{ route('admin.acquiring.index') }}"
                iconName="wallet-01"
                iconType="solar"
                :current="route_is('admin.acquiring.*')"
            text="{{ __('admin/sidebar.acquiring_settings') }}"/>
            @endif

            <hr>

            @can('admin.moderation.view')
            <x-admin.nav-item
                href="{{ route('admin.reports.index') }}"
                iconName="flag-01"
                iconType="solar"
                :current="route_is('admin.reports.*')"
            text="{{ __('admin/sidebar.reported_content') }}"/>
            <x-admin.nav-item
                href="{{ route('admin.appeals.index') }}"
                iconName="message-square-01"
                iconType="solar"
                :current="route_is('admin.appeals.*')"
            text="Appeal tickets"/>
            @endcan

            @if(me()->isAdmin() || me()->isRoot())
            <x-admin.nav-item
                href="{{ route('admin.throttle.index') }}"
                iconName="speedometer"
                iconType="solar"
                :current="route_is('admin.throttle.*')"
            text="{{ __('admin/sidebar.throttle_monitor') }}"/>
            @endif

            <hr>

            @if(me()->isAdmin() || me()->isRoot())
            <x-admin.nav-item
                href="{{ route('admin.config.verification') }}"
                iconName="verif-01"
                iconType="solar"
                :current="route_is('admin.config.verification')"
            text="{{ __('admin/sidebar.verification') }}"/>
            @endif

            @if(me()->isAdmin() || me()->isRoot())
            <x-admin.nav-item
                href="{{ route('admin.authorship.index') }}"
                iconName="crown-01"
                iconType="solar"
                :current="route_is('admin.authorship.*')"
            text="{{ __('admin/sidebar.authorship') }}"/>
            @endif

            @can('admin.finance.view')
            <x-admin.nav-item
                href="{{ route('admin.cashouts.index') }}"
                iconName="money-send-01"
                iconType="solar"
                :current="route_is('admin.cashouts.*')"
            text="{{ __('admin/sidebar.withdrawals') }}"/>
            @endcan

            <hr>

            @if(me()->isAdmin() || me()->isRoot())
            <x-admin.nav-item
                href="{{ route('admin.banning.index') }}"
                iconName="user-block-01"
                iconType="solar"
                :current="route_is('admin.banning.*')"
            text="{{ __('admin/sidebar.banned') }}"/>
            @endif

            <hr>

            @if(me()->isAdmin() || me()->isRoot())
            <x-admin.nav-item
                href="{{ url(config('log-viewer.route_path')) }}"
                iconName="alert-01"
                iconType="solar"
            text="{{ __('admin/sidebar.logging') }}"/>
            @endif

            <x-admin.nav-item
                href="{{ config('app.documentation_url') }}"
                iconName="doc-01"
                iconType="solar"
                target="_blank"
            text="{{ __('admin/sidebar.documentation') }}"/>
            <hr>
            <x-admin.nav-item :href="route('user.auth.logout')" iconName="logout-01" :text="__('labels.logout')" />
        </nav>
		<div class="admin-nav-footer">
			<div class="flex flex-wrap gap-1">
                <form method="POST" action="{{ route('admin.theme') }}" class="admin-theme-control" data-admin-glass="theme">
                    @csrf
                    <input type="hidden" name="theme" value="{{ $adminTheme === 'dark' ? 'light' : 'dark' }}">
                    <button type="submit" class="admin-ops-button">{{ $adminTheme === 'dark' ? 'Light mode' : 'Dark mode' }}</button>
                </form>

                <x-sidebar.link href="{{ route('document.help.index') }}" target="_blank">
                    {{ __('business/labels.help') }}
                </x-sidebar.link>

                <x-sidebar.link href="{{ route('document.developers.index') }}" target="_blank">
                    {{ __('business/labels.for_developers') }}
                </x-sidebar.link>
                <x-sidebar.link href="{{ route('document.privacy.index') }}" target="_blank">
                    {{ __('business/labels.privacy_policy') }}
                </x-sidebar.link>
                <x-sidebar.link href="{{ route('document.terms.index') }}" target="_blank">
                    {{ __('business/labels.terms_of_use') }}
                </x-sidebar.link>
                <x-sidebar.link href="{{ url('settings/language') }}" target="_blank">
                    {{ __('business/labels.language') }}
                </x-sidebar.link>

                <x-sidebar.link href="{{ url('/') }}" target="_blank">
                    {{ config('app.name') }} &copy; {{ now()->year }}  Version #{{ $appVersion }}
                </x-sidebar.link>
                <x-sidebar.link href="{{ route('document.cookies.index') }}" target="_blank">
                    {{ __('links.cookies_policy') }}
                </x-sidebar.link>


                @unless(config('app.hide_author_attribution'))
                    <x-sidebar.link href="https://www.terla.me" target="_blank">Created by Mansur Terla</x-sidebar.link>
                @endunless
			</div>
		</div>
    </div>
</aside>
<dialog class="admin-ops-dialog admin-nav-drawer" id="admin-navigation" aria-label="Admin navigation"></dialog>
