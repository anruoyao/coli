@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="Role permissions" />
    <x-content width="w-full">
        <p class="text-lab-sc mb-4">Root has full access. Admin and Moderator permissions apply when a request is authorized.</p>
        <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Role permission matrix"><table class="admin-ops-table">
            <thead><tr><th>Permission</th>@foreach($roles as $role => $abilities)<th>{{ ucfirst($role) }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach(config('admin_operations.permissions') as $permission => $label)
                    <tr><th scope="row">{{ $label }}</th>
                        @foreach($roles as $role => $abilities)
                            <td><label class="admin-check"><input type="checkbox" form="role-{{ $role }}" name="permissions[]" value="{{ $permission }}" aria-label="{{ $role }} · {{ $label }}" @checked(in_array($permission, $abilities, true)) @disabled(!in_array($role, ['admin', 'moderator'], true))></label></td>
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
                                <x-admin.button type="submit">Save {{ ucfirst($role) }}</x-admin.button>
                            </form>
                        @endif
                    </td>
                @endforeach
            </tr></tfoot>
        </table></div>
        <p class="mt-4 text-lab-sc">Two-person review is {{ config('admin_operations.dual_review') ? 'enabled' : 'disabled' }}.</p>
    </x-content>
@endsection
