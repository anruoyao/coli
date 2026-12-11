<?php $__env->startSection('pageContent'); ?>
    <?php if (isset($component)) { $__componentOriginal8b54caccbdedc8030792c13949386bbd = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8b54caccbdedc8030792c13949386bbd = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.page-title','data' => ['titleText' => ' '.e(__('admin/media-migration.index_title')).'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('page-title'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['titleText' => ' '.e(__('admin/media-migration.index_title')).'']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8b54caccbdedc8030792c13949386bbd)): ?>
<?php $attributes = $__attributesOriginal8b54caccbdedc8030792c13949386bbd; ?>
<?php unset($__attributesOriginal8b54caccbdedc8030792c13949386bbd); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8b54caccbdedc8030792c13949386bbd)): ?>
<?php $component = $__componentOriginal8b54caccbdedc8030792c13949386bbd; ?>
<?php unset($__componentOriginal8b54caccbdedc8030792c13949386bbd); ?>
<?php endif; ?>

    <?php
$__split = function ($name, $params = []) {
    return [$name, $params];
};
[$__name, $__params] = $__split('admin.config.media-migration-tool');

$__keyOuter = $__key ?? null;

$__key = null;
$__componentSlots = [];

$__key ??= \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::generateKey('lw-1152605574-0', $__key);

$__html = app('livewire')->mount($__name, $__params, $__key, $__componentSlots);

echo $__html;

unset($__html);
unset($__key);
$__key = $__keyOuter;
unset($__keyOuter);
unset($__name);
unset($__params);
unset($__componentSlots);
unset($__split);
?>

    <script>
        document.addEventListener('alpine:init', () => {
            /**
             * 媒体迁移压缩包分片上传器。
             * 大文件切片（默认 8MB/片）逐片 POST 到后台专用路由，
             * 绕开 PHP 单请求上传体积限制；完成后触发 Livewire 事件刷新列表。
             */
            Alpine.data('mediaMigrationUploader', () => ({
                fileName: '',
                file: null,
                uploading: false,
                progress: 0,
                error: '',
                done: false,
                uploadedName: '',

                pick(event) {
                    const files = event.target.files;

                    if (! files.length) {
                        return;
                    }

                    this.file = files[0];
                    this.fileName = this.file.name;
                    this.error = '';
                    this.done = false;
                    this.progress = 0;
                },

                async start() {
                    if (! this.file || this.uploading) {
                        return;
                    }

                    this.uploading = true;
                    this.error = '';
                    this.progress = 0;

                    const CHUNK_SIZE = 8 * 1024 * 1024;
                    const totalChunks = Math.ceil(this.file.size / CHUNK_SIZE);
                    const uploadId = (crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(16).slice(2)).replace(/[^a-zA-Z0-9]/g, '').slice(0, 32);
                    const url = <?php echo json_encode(route('admin.config.media-migration.upload'), 15, 512) ?>;
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

                    try {
                        for (let index = 0; index < totalChunks; index++) {
                            const chunk = this.file.slice(index * CHUNK_SIZE, (index + 1) * CHUNK_SIZE);

                            const body = new FormData();
                            body.append('action', 'chunk');
                            body.append('upload_id', uploadId);
                            body.append('chunk_index', index);
                            body.append('total_chunks', totalChunks);
                            body.append('file', chunk);

                            const response = await fetch(url, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrf,
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                                body: body,
                            });

                            if (! response.ok) {
                                throw new Error(await this.readError(response));
                            }

                            this.progress = Math.round(((index + 1) / totalChunks) * 95);
                        }

                        const body = new FormData();
                        body.append('action', 'complete');
                        body.append('upload_id', uploadId);
                        body.append('filename', this.file.name);

                        const response = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrf,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: body,
                        });

                        const data = await response.json();

                        if (! response.ok || ! data.ok) {
                            throw new Error(data.message || 'Upload failed.');
                        }

                        this.progress = 100;
                        this.done = true;
                        this.uploadedName = data.name;

                        window.Livewire?.dispatch('media-archive-uploaded', { name: data.name });
                    } catch (error) {
                        this.error = error.message || 'Upload failed.';
                    } finally {
                        this.uploading = false;
                    }
                },

                async readError(response) {
                    try {
                        const data = await response.json();

                        return data.message || ('HTTP ' + response.status);
                    }
                    catch (error) {
                        return 'HTTP ' + response.status;
                    }
                },

                reset() {
                    this.file = null;
                    this.fileName = '';
                    this.uploading = false;
                    this.progress = 0;
                    this.error = '';
                    this.done = false;
                    this.uploadedName = '';
                },
            }));
        });
    </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('adminLayout::index', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /root/worktrees/mariawk-night/resources/views/apps/mpa/admin/config/media-migration/index.blade.php ENDPATH**/ ?>