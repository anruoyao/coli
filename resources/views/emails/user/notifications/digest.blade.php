@extends('emails.layouts.main')

@section('email_content')
    @php
        $locale = $payload['locale'] ?? 'en';
        $isZh = $locale === 'zh';
        $isJa = $locale === 'ja';
        $btnText = $isZh ? '在平台上查看' : ($isJa ? 'プラットフォームで見る' : 'View on the platform');
    @endphp

    <x-emails.title>
        {{ $isZh ? '互动摘要' : ($isJa ? 'インタラクションのダイジェスト' : 'Interaction digest') }}
    </x-emails.title>

    <x-emails.spacer space="12"></x-emails.spacer>
    <x-emails.par>
        {{ __('notifications.digest.intro_'.$payload['period'], ['name' => $user->name], $locale) }}
    </x-emails.par>

    <x-emails.spacer space="12"></x-emails.spacer>

    {{-- 新粉丝 --}}
    @if(count($payload['followers']) > 0)
        <x-emails.par>
            <b>{{ $isZh ? '新粉丝' : ($isJa ? '新しいフォロワー' : 'New followers') }}（{{ count($payload['followers']) + $payload['extra_followers'] }}）</b>
        </x-emails.par>
        <x-emails.spacer space="6"></x-emails.spacer>
        @foreach($payload['followers'] as $follower)
            <x-emails.par>
                <b>{{ $follower }}</b> {{ $isZh ? '关注了你' : ($isJa ? 'あなたをフォローしました' : 'followed you') }}
            </x-emails.par>
        @endforeach
        @if($payload['extra_followers'] > 0)
            <x-emails.par>
                {{ $isZh
                    ? "以及其他 {$payload['extra_followers']} 位新粉丝"
                    : ($isJa
                        ? "他 {$payload['extra_followers']} 人の新しいフォロワー"
                        : "and {$payload['extra_followers']} other new follower(s)") }}
            </x-emails.par>
        @endif
        <x-emails.spacer space="12"></x-emails.spacer>
    @endif

    @if(count($payload['follow_requests']) > 0)
        <x-emails.par>
            <b>{{ __('notifications.digest.follow_requests', locale: $locale) }}</b>
            （{{ count($payload['follow_requests']) + $payload['extra_follow_requests'] }}）
        </x-emails.par>
        <x-emails.par>{{ implode(', ', $payload['follow_requests']) }}</x-emails.par>
        <x-emails.spacer space="12"></x-emails.spacer>
    @endif

    {{-- 帖子/评论/故事区块 --}}
    @foreach($payload['sections'] as $section)
        <x-emails.par>
            <b>「{{ $section['title'] }}」</b>
        </x-emails.par>
        <x-emails.spacer space="6"></x-emails.spacer>

        @if(count($section['reactions']) > 0)
            <x-emails.par>
                <span style="font-size: 12px; color: #777;">{{ $isZh ? '互动' : ($isJa ? 'リアクション' : 'Reactions') }}（{{ count($section['reactions']) + $section['extra_reactions'] }}）</span>
            </x-emails.par>
            @foreach($section['reactions'] as $reaction)
                <x-emails.par>
                    <b>{{ $reaction['actor_name'] }}</b>
                    <span>{{ $isZh ? '对此内容发出了' : ($isJa ? 'このコンテンツにリアクションしました' : 'reacted with') }}</span>
                    @if(! empty($reaction['reaction_img']))
                        <img style="width: 18px; height: 18px; vertical-align: middle; display: inline;" src="{{ $reaction['reaction_img'] }}" alt="Reaction">
                    @endif
                </x-emails.par>
            @endforeach
            @if($section['extra_reactions'] > 0)
                <x-emails.par>
                    {{ $isZh
                        ? "以及其他 {$section['extra_reactions']} 人"
                        : ($isJa
                            ? "他 {$section['extra_reactions']} 人"
                            : "and {$section['extra_reactions']} other(s)") }}
                </x-emails.par>
            @endif
            <x-emails.spacer space="6"></x-emails.spacer>
        @endif

        @if(count($section['comments']) > 0)
            <x-emails.par>
                <span style="font-size: 12px; color: #777;">{{ $isZh ? '评论' : ($isJa ? 'コメント' : 'Comments') }}（{{ count($section['comments']) + $section['extra_comments'] }}）</span>
            </x-emails.par>
            @foreach($section['comments'] as $comment)
                <x-emails.par>
                    <b>{{ $comment['actor_name'] }}</b>：{{ $comment['content'] }}
                </x-emails.par>
            @endforeach
            @if($section['extra_comments'] > 0)
                <x-emails.par>
                    {{ $isZh
                        ? "以及其他 {$section['extra_comments']} 条评论"
                        : ($isJa
                            ? "他 {$section['extra_comments']} 件のコメント"
                            : "and {$section['extra_comments']} other comment(s)") }}
                </x-emails.par>
            @endif
            <x-emails.spacer space="6"></x-emails.spacer>
        @endif

        @if(count($section['mentions']) > 0)
            <x-emails.par>
                <span style="font-size: 12px; color: #777;">{{ $isZh ? '@提及' : ($isJa ? '@メンション' : 'Mentions') }}（{{ count($section['mentions']) }}）</span>
            </x-emails.par>
            @foreach($section['mentions'] as $mention)
                <x-emails.par>
                    <b>{{ $mention['actor_name'] }}</b> {{ $isZh ? '提到了你' : ($isJa ? 'あなたをメンションしました' : 'mentioned you') }}
                </x-emails.par>
            @endforeach
            <x-emails.spacer space="6"></x-emails.spacer>
        @endif

        <x-emails.spacer space="12"></x-emails.spacer>
    @endforeach

    @if($payload['extra_entities'] > 0)
        <x-emails.par>
            {{ $isZh
                ? "以及其他 {$payload['extra_entities']} 篇帖子/内容也收到了互动"
                : ($isJa
                    ? "他 {$payload['extra_entities']} 件の投稿/コンテンツにもインタラクションがありました"
                    : "and {$payload['extra_entities']} more posts/content also got interactions") }}
        </x-emails.par>
        <x-emails.spacer space="12"></x-emails.spacer>
    @endif

    <x-emails.spacer space="24"></x-emails.spacer>
    <x-emails.par>
        <div style="text-align: center;">
            <x-emails.action :href="url('/')">
                {{ $btnText }}
            </x-emails.action>
        </div>
    </x-emails.par>

    <x-emails.spacer space="12"></x-emails.spacer>
    <x-emails.par>
        {{ $isZh
            ? '如果不想收到此类邮件，请在通知设置中调整偏好。'
            : ($isJa
                ? 'これらのメールを受け取りたくない場合は、通知設定で変更できます。'
                : 'You can manage these emails in your notification settings.') }}
    </x-emails.par>
@endsection
