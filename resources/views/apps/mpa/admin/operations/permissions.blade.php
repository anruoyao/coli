@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('admin/ops_ui.permissions.title')" />
    <x-content width="w-full">
        @php($roleLabels = __('admin/ops_ui.permissions.roles'))
        @php($permissionLabels = __('admin/ops_ui.permissions.labels'))
        <p class="text-lab-sc mb-4">{{ __('admin/ops_ui.permissions.description') }}</p>
        <div class="admin-table-scroll" tabindex="0" role="region" aria-label="{{ __('admin/ops_ui.permissions.matrix') }}"><table class="admin-ops-table">
            <thead><tr><th>{{ __('admin/ops_ui.permissions.permission') }}</th>@foreach($roles as $role => $abilities)<th>{{ $roleLabels[$role] ?? $role }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach(config('admin_operations.permissions') as $permission => $label)
                    @php($permissionLabel = $permissionLabels[$permission] ?? $label)
                    <tr><th scope="row">{{ $permissionLabel }}</th>
                        @foreach($roles as $role => $abilities)
                            <td><label class="admin-check"><input type="checkbox" form="role-{{ $role }}" name="permissions[]" value="{{ $permission }}" aria-label="{{ $roleLabels[$role] ?? $role }} · {{ $permissionLabel }}" @checked(in_array($permission, $abilities, true)) @disabled(!in_array($role, ['admin', 'moderator'], true))></label></td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr><td></td>
                @foreach($roles as $role => $abilities)
                    <td>
                        @if(in_array($role, ['admin', 'moderator'], true))
                            <form id="role-{{ $role }}" method="POST" action="{{ route('admin.permissions.save') }}">
                                @csrf
                                <input type="hidden" name="role" value="{{ $role }}">
                                @foreach($abilities as $ability)<input type="hidden" name="expected[]" value="{{ $ability }}">@endforeach
                                <x-admin.button type="submit">{{ __('admin/ops_ui.permissions.save_role', ['role' => $roleLabels[$role] ?? $role]) }}</x-admin.button>
                            </form>
                        @endif
                    </td>
                @endforeach
            </tr></tfoot>
        </table></div>
        <p class="mt-4 text-lab-sc">{{ __(config('admin_operations.dual_review') ? 'admin/ops_ui.permissions.dual_review_enabled' : 'admin/ops_ui.permissions.dual_review_disabled') }}</p>
    </x-content>
@endsection
