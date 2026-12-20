<?php

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Support\Str;

/** The same permission-filtered destinations power the sidebar, breadcrumb and quick jump. */
final class WorkspaceNavigation
{
    private const GROUPS = [
        'workspace' => [
            'overview' => ['admin.dashboard.view', 'admin.dash.index', 'dash-02', 'dashboard overview gaikuang tongji'],
            'operations' => ['operations-fallback', 'admin.operations.index', 'dash-02', 'operations overview gongzuotai'],
        ],
        'safety' => [
            'moderation' => ['admin.moderation.view', 'admin.moderation.index', 'flag-01', '审核 审查 待办 moderation review shenhe'],
            'reports' => ['admin.moderation.view', 'admin.reports.index', 'alert-01', '违规 report jubao'],
            'appeals' => ['admin.moderation.view', 'admin.appeals.index', 'chat-01', '工单 appeal shensu'],
            'reviews' => ['admin.reviews.access', 'admin.reviews.index', 'verif-01', '双人审批 review fuhe'],
            'copyright' => ['admin.moderation.view', 'admin.dmca.index', 'doc-01', '侵权 copyright banquan dmca'],
        ],
        'community' => [
            'users' => ['admin.users.view', 'admin.users.index', 'users-01', '账号 账户 会员 user yonghu'],
            'presence' => ['administrators', 'admin.presence.index', 'wifi', '会话 presence online zaixian'],
            'posts' => ['admin.posts.manage', 'admin.posts.index', 'video-lib', '发布 post tiezi'],
            'collections' => ['admin.collections.manage', 'admin.collections.index', 'image-01', '内容库 collection heji'],
            'tags' => ['admin.tags.manage', 'admin.tags.index', 'tag-01', '话题 tag biaoqian'],
            'stories' => ['administrators', 'admin.stories.index', 'story-01', '动态 story gushi'],
            'events' => ['admin.events.manage', 'admin.events.index', 'globe-01', '竞赛 赛事 event huodong'],
            'chats' => ['administrators', 'admin.chats.index', 'chat-01', '私信 群聊 chat xiaoxi'],
            'bans' => ['administrators', 'admin.banning.index', 'user-block-01', '黑名单 ban fengjin'],
        ],
        'business' => [
            'payments' => ['admin.finance.view', 'admin.payments.index', 'banknote-01', '流水 交易 payment zhifu'],
            'withdrawals' => ['admin.finance.view', 'admin.cashouts.index', 'money-send-01', '付款 cashout tixian'],
            'commissions' => ['admin.finance.view', 'admin.commissions.index', 'cash-case-01', '订单 commission weituo'],
            'creator' => ['admin.finance.view', 'admin.creator-economy.index', 'crown-01', '礼物 会员 订阅 creator chuangzuozhe'],
            'market' => ['administrators', 'admin.market.index', 'bag-01', '产品 商城 marketplace shangcheng'],
            'jobs' => ['administrators', 'admin.jobs.index', 'case-01', '招聘 job zhiwei'],
            'ads' => ['administrators', 'admin.ads.index', 'chart-01', '推广 ad guanggao'],
            'marketing' => ['administrators', 'admin.marketing.index', 'mail-01', '邮件 营销 投递 marketing email yingxiao'],
            'authorship' => ['administrators', 'admin.authorship.index', 'verif-01', '作者 资格 authorship'],
            'acquiring' => ['administrators', 'admin.acquiring.index', 'wallet-01', '收单 网关 acquiring gateway'],
        ],
        'maintenance' => [
            'system' => ['admin.system.view', 'admin.system.index', 'database-01', '队列 失败任务 缓存 Redis system queue'],
            'audit' => ['admin.audit.view', 'admin.audit.index', 'doc-01', '操作记录 audit shenji rizhi'],
            'permissions' => ['admin.permissions.manage', 'admin.permissions.index', 'users-01', '角色 权限 role permission quanxian'],
            'settings' => ['administrators', 'admin.config.index', 'settings-01', '配置 备份 域名 存储 settings config shezhi'],
            'verification' => ['administrators', 'admin.config.verification', 'verif-01', '核验 认证 verification renzheng'],
            'throttle' => ['administrators', 'admin.throttle.index', 'chart-01', '限流 API throttle xianliu'],
            'lab' => ['administrators', 'admin.lab.index', 'lab-01', '开发 工具 lab tools'],
        ],
    ];

    public function build(User $actor, ?string $routeName): array
    {
        $groups = [];
        $current = null;
        foreach (self::GROUPS as $group => $destinations) {
            $groupLabel = __('admin/workspace.groups.'.$group);
            $items = [];
            foreach ($destinations as $key => [$permission, $route, $icon, $keywords]) {
                if (! $this->allowed($actor, $permission)) {
                    continue;
                }

                $active = $this->matches($key, $route, $routeName);
                $item = [
                    'key' => $key,
                    'label' => __('admin/workspace.nav.'.$key),
                    'href' => route($route),
                    'icon' => $icon,
                    'keywords' => $keywords.' '.$groupLabel,
                    'active' => $active,
                ];
                $items[] = $item;
                if ($active) {
                    $current = $item + ['group' => $groupLabel];
                }
            }

            if ($items) {
                $groups[$group] = ['label' => $groupLabel, 'items' => $items];
            }
        }

        return [
            'groups' => $groups,
            'current' => $current,
            'home' => $groups['workspace']['items'][0]['href'] ?? route('admin.operations.index'),
        ];
    }

    private function allowed(User $actor, string $permission): bool
    {
        return match ($permission) {
            'administrators' => $actor->isRoot() || $actor->isAdmin(),
            'operations-fallback' => $actor->can('admin.operations.access') && ! $actor->can('admin.dashboard.view'),
            default => $actor->can($permission),
        };
    }

    private function matches(string $key, string $route, ?string $current): bool
    {
        if ($current === null) {
            return false;
        }

        return match ($key) {
            'settings' => $current !== 'admin.config.verification' && Str::is(['admin.config.*', 'admin.categories.*', 'admin.lang.*', 'admin.currency.*', 'admin.pages.*', 'admin.storage.*'], $current),
            'verification' => $current === $route,
            default => Str::is(Str::beforeLast($route, '.').'.*', $current),
        };
    }
}
