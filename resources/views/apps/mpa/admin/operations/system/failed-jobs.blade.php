<section class="admin-panel mb-5" id="failed-jobs" aria-labelledby="system-failures">
    <h2 class="font-bold mb-2" id="system-failures">{{ __('admin/system.failed_jobs') }}</h2>
    <p class="text-lab-sc mb-3">{{ __('admin/system.failed_note') }}</p>
    <div class="admin-toolbar">
        <form method="GET" action="{{ route('admin.system.index').'#failed-jobs' }}" aria-label="{{ __('admin/system.filter_label') }}">
            <x-admin.filter-field :label="__('admin/system.filters.queue')" name="queue" maxlength="120" :value="$filters['queue'] ?? ''" />
            <x-admin.filter-field :label="__('admin/system.filters.connection')" name="connection" maxlength="120" :value="$filters['connection'] ?? ''" />
            <x-admin.filter-field :label="__('admin/system.filters.from')" name="from" type="date" :value="$filters['from'] ?? ''" />
            <x-admin.filter-field :label="__('admin/system.filters.to')" name="to" type="date" :value="$filters['to'] ?? ''" />
            <x-admin.button type="submit" variant="primary">{{ __('admin/system.apply_filters') }}</x-admin.button>
            <a class="admin-ops-button" href="{{ route('admin.system.index').'#failed-jobs' }}">{{ __('admin/system.reset_filters') }}</a>
        </form>
    </div>

    @if($filterErrors->isNotEmpty())
        <div role="alert" class="mb-3">
            <p class="font-bold">{{ __('admin/system.invalid_filters') }}</p>
            <ul class="list-disc ps-5">
                @foreach($filterErrors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @elseif($failed['state'] !== 'available')
        <p class="text-lab-sc" role="status">{{ __('admin/system.failed_'.$failed['state']) }}</p>
    @else
        @if($failed['detail_state'] !== null)
            <section class="admin-panel mb-4" id="failed-job-detail" aria-labelledby="system-failure-detail">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <h3 class="font-bold" id="system-failure-detail">{{ __('admin/system.failure_detail') }}</h3>
                    <a class="admin-ops-button" href="{{ route('admin.system.index', $context).'#failed-jobs' }}">{{ __('admin/system.close_detail') }}</a>
                </div>
                @if($failed['detail'] === null)
                    <p class="text-lab-sc" role="status">{{ __('admin/system.detail_'.$failed['detail_state']) }}</p>
                @else
                    @php($detail = $failed['detail'])
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div><dt class="text-lab-sc">{{ __('admin/system.job_id') }}</dt><dd class="break-all"><code>{{ $detail['uuid'] ?? '#'.$detail['id'] }}</code></dd></div>
                        <div><dt class="text-lab-sc">{{ __('admin/system.filters.connection') }}</dt><dd>{{ $detail['connection'] ?? '—' }}</dd></div>
                        <div><dt class="text-lab-sc">{{ __('admin/system.filters.queue') }}</dt><dd>{{ $detail['queue'] ?? '—' }}</dd></div>
                        <div><dt class="text-lab-sc">{{ __('admin/system.failed_at') }}</dt><dd>{{ $detail['failed_at'] ?? '—' }}</dd></div>
                        <div><dt class="text-lab-sc">{{ __('admin/system.job_class') }}</dt><dd class="break-all"><code>{{ $detail['job_class'] ?? '—' }}</code></dd></div>
                        <div><dt class="text-lab-sc">{{ __('admin/system.exception_class') }}</dt><dd class="break-all"><code>{{ $detail['exception_class'] ?? '—' }}</code></dd></div>
                    </dl>
                    <p class="text-lab-sc mt-3">{{ __('admin/system.metadata_note') }}</p>
                @endif
            </section>
        @endif

        @if($failed['jobs']->isEmpty())
            <p class="text-lab-sc">{{ __('admin/system.'.(! $failed['jobs']->onFirstPage() ? 'page_empty' : ($filters ? 'failed_filtered_empty' : 'failed_empty'))) }}</p>
        @else
            <x-admin.table :label="__('admin/system.failed_jobs')">
                <thead><tr><th scope="col">{{ __('admin/system.job_id') }}</th><th scope="col">{{ __('admin/system.filters.connection') }}</th><th scope="col">{{ __('admin/system.filters.queue') }}</th><th scope="col">{{ __('admin/system.failed_at') }}</th><th scope="col">{{ __('admin/system.failure_detail') }}</th></tr></thead>
                <tbody>
                    @foreach($failed['jobs'] as $job)
                        <tr>
                            <td><code>{{ $job['uuid'] ?? '#'.$job['id'] }}</code></td>
                            <td>{{ $job['connection'] ?? '—' }}</td><td>{{ $job['queue'] ?? '—' }}</td><td>{{ $job['failed_at'] ?? '—' }}</td>
                            <td><a class="admin-ops-button" href="{{ route('admin.system.index', $context + ['failed_job' => $job['id']]).'#failed-job-detail' }}" aria-label="{{ __('admin/system.open_job', ['id' => $job['uuid'] ?? '#'.$job['id']]) }}">{{ __('admin/system.open_detail') }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-admin.table>
        @endif
        @include('admin::operations.system.pagination', ['paginator' => $failed['jobs']])
    @endif
</section>
