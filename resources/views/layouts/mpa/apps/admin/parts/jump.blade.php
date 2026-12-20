<dialog class="admin-ops-dialog admin-jump" id="admin-jump" aria-labelledby="admin-jump-title">
    <div class="admin-dialog-heading">
        <h2 id="admin-jump-title">{{ __('admin/workspace.jump') }}</h2>
        <button class="admin-icon-button" type="button" data-close-dialog aria-label="{{ __('admin/workspace.close') }}"><x-admin.symbol name="close" /></button>
    </div>
    <div class="admin-jump-field">
        <x-admin.symbol name="search" />
        <input type="search" id="admin-jump-query" maxlength="120" placeholder="{{ __('admin/workspace.jump_placeholder') }}" aria-label="{{ __('admin/workspace.jump') }}" aria-controls="admin-jump-results" autocomplete="off" autofocus>
    </div>
    <ul id="admin-jump-results" class="admin-jump-results">
        @foreach($adminNavigation['groups'] as $group)
            @foreach($group['items'] as $item)
                <li data-search-keywords="{{ $item['keywords'] }}">
                    <a class="admin-jump-result" href="{{ $item['href'] }}">
                        <span aria-hidden="true" class="admin-nav-icon"><x-ui-icon type="solar" :name="$item['icon']" /></span>
                        <span class="admin-jump-result-label">{{ $item['label'] }}</span>
                        <small>{{ $group['label'] }}</small><x-admin.symbol name="arrow-right" />
                    </a>
                </li>
            @endforeach
        @endforeach
    </ul>
    <p id="admin-jump-empty" class="admin-jump-empty" role="status" hidden>{{ __('admin/workspace.jump_empty') }}</p>
    <div class="admin-jump-footer"><span>{{ __('admin/workspace.jump_hint') }}</span><kbd>Esc</kbd></div>
</dialog>
