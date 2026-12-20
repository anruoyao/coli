<?php

return [
    'index_title' => '文件存储',
    'no_disk_description' => '暂无描述。您可以在磁盘配置文件中添加描述。',
    'show_title' => '磁盘用量',
    'disk_types' => [
        's3' => 'S3 存储',
        'ftp' => 'FTP 存储',
        'public' => '公共存储',
    ],
    'metrics' => [
        'image' => [
            'title' => '图片',
            'description' => '上传到该磁盘的所有图片总大小。',
        ],
        'video' => [
            'title' => '视频',
            'description' => '上传到该磁盘的所有视频总大小。',
        ],
        'audio' => [
            'title' => '音频',
            'description' => '上传到该磁盘的所有音频总大小。',
        ],
        'document' => [
            'title' => '文档',
            'description' => '上传到该磁盘的所有文档总大小。',
        ],
    ],
];
