export const ranges = [7, 30, 90] as const
export type Range = typeof ranges[number]

export type Metric = 'views' | 'profile_views' | 'engagements' | 'followers_delta' | 'likes' | 'comments' | 'shares' | 'posts_count'
export type Measure = Metric | 'engagement_rate'
export type Totals = Record<Metric, number> & { engagement_rate: number | null }
export type Day = Totals & { date: string; covered: boolean }
export type Coverage = { covered_days: number; total_days: number; status: 'complete' | 'partial' | 'unavailable'; missing_days: string[] }
export type Period = { from: string; to: string; totals: Totals; daily: Day[]; coverage: Coverage }
export type Change = { absolute: number | null; relative: number | null }
export type Post = { id: number; hash_id: string; title: string; untitled: boolean; views: number; engagement: number }
export type Slot = { views: number; post_count: number }
export type Report = Period & {
    days: Range; timezone: string
    comparison: Period & { comparable: boolean; changes: Record<Measure, Change> }
    top_posts: Post[]; publication_slots: Slot[][]
}
export type View = 'reach' | 'interactions' | 'audience' | 'details'

const en = {
    analytics: 'Analytics', snapshot: 'Performance snapshot', snapshotNote: 'A look at your last 7 days on MARIA.',
    viewAnalytics: 'View analytics', dateRange: 'Reporting range', rangeDays: (days: string) => `${days} days`,
    exportCsv: 'Export CSV', exporting: 'Preparing CSV…', exported: 'CSV downloaded.', exportError: 'Couldn’t download the CSV. Please try again.',
    loading: 'Loading analytics…', loadError: 'Analytics couldn’t be loaded. Please try again.', retry: 'Try again',
    reach: 'Reach', interactions: 'Interactions', audience: 'Audience', details: 'Daily data', viewsSelector: 'Analytics view',
    trend: 'Performance trend', trendMetric: 'Chart metric', trendNote: 'Recorded activity by day',
    current: 'Selected period', previous: 'Previous period', showPrevious: 'Compare previous period',
    previousDays: (days: string) => `vs previous ${days} days`, noComparison: 'Not enough data to compare',
    coverageLabel: 'Data coverage', coverageDays: (covered: string, total: string) => `${covered} of ${total} days recorded`,
    complete: 'Complete', partial: 'Partial data', unavailable: 'Awaiting data',
    cutoff: 'Reporting ends yesterday. Today is excluded.',
    partialNote: 'Totals include only recorded days. Gaps are missing data, not zero activity.',
    compareNote: 'Growth is shown only when both periods are fully recorded.',
    emptyNote: 'No days in this period have been processed yet. Check back after the next daily aggregation.',
    signedFollowers: 'Follows minus unfollows', chartEmpty: 'No recorded values to plot for this metric.',
    chartKeyboard: 'Use the left and right arrow keys to explore dates. Home and End jump to the first and last day.',
    chartHint: 'Hover or select a day to see values.', missing: 'Not recorded', recorded: 'Recorded', unknown: 'Not available',
    chartData: 'View chart data', date: 'Date', status: 'Status', dailyNote: 'A zero is recorded inactivity. A dash means the day or metric is unavailable.',
    topPosts: 'Top content', ranking: 'Ranked by recorded post views', noPosts: 'No post activity was recorded in this period.',
    untitled: 'Untitled post', viewsCount: (count: string) => `${count} views`, engagementsCount: (count: string) => `${count} interactions`,
    slotCount: (count: string) => `${count} posts`, slotNone: 'No measured posts',
    slots: 'Views by publication slot', slotsNote: 'Views recorded in this period, grouped by when each post was published. This is not a measure of when your audience is online.',
    slotTime: (zone: string) => `Publication hours · ${zone}`, weekdays: 'Publication weekday',
    hour: (day: string, hour: string) => `${day} at ${hour}`, lower: 'Fewer views', higher: 'More views',
    tableHint: 'Scroll horizontally to see all metrics.', heatmapHint: 'Scroll horizontally to see all hours.',
    rateNote: 'Interactions ÷ post views; not a unique-viewer rate and can exceed 100%. A day with no views has no rate.',
    audienceNote: 'This report measures profile views and net follower changes. It does not collect demographics or online hours.',
    metrics: {
        views: 'Post views', profile_views: 'Profile views', engagements: 'Interactions', followers_delta: 'Net followers',
        likes: 'Likes', comments: 'Comments', shares: 'Shares', posts_count: 'Posts created', engagement_rate: 'Interaction rate',
    },
}

const zh: typeof en = {
    analytics: '数据分析', snapshot: '表现快照', snapshotNote: '回顾最近 7 天在 MARIA 的创作表现。',
    viewAnalytics: '查看数据分析', dateRange: '统计范围', rangeDays: days => `${days} 天`,
    exportCsv: '导出 CSV', exporting: '正在准备 CSV…', exported: '已下载 CSV。', exportError: '无法下载 CSV，请重试。',
    loading: '正在加载分析数据…', loadError: '无法加载分析数据，请重试。', retry: '重试',
    reach: '浏览', interactions: '互动', audience: '受众', details: '每日明细', viewsSelector: '数据视图',
    trend: '表现趋势', trendMetric: '图表指标', trendNote: '已统计的每日活动',
    current: '所选时段', previous: '上一时段', showPrevious: '对比上一时段',
    previousDays: days => `较此前 ${days} 天`, noComparison: '暂无完整对比数据',
    coverageLabel: '数据覆盖', coverageDays: (covered, total) => `已统计 ${covered} / ${total} 天`,
    complete: '数据完整', partial: '部分数据', unavailable: '等待统计',
    cutoff: '统计截至昨日，不含今天。',
    partialNote: '合计只包含已统计的日期。图表断点表示缺少数据，而不是零。',
    compareNote: '两个时段的数据均完整时，才显示变化幅度。',
    emptyNote: '此时段尚无已完成统计的日期，请在下一次每日汇总后查看。',
    signedFollowers: '新增关注减去取消关注', chartEmpty: '该指标暂无可绘制的统计值。',
    chartKeyboard: '使用左右方向键浏览日期，按 Home 或 End 键可跳至首日或末日。',
    chartHint: '悬停或选择日期可查看数值。', missing: '未统计', recorded: '已统计', unknown: '暂无数据',
    chartData: '查看图表数据', date: '日期', status: '统计状态', dailyNote: '零表示已统计但没有活动。横线表示日期或指标暂无数据。',
    topPosts: '热门内容', ranking: '按已统计的作品浏览量排序', noPosts: '此时段内没有已统计的作品活动。',
    untitled: '无标题作品', viewsCount: count => `${count} 次浏览`, engagementsCount: count => `${count} 次互动`,
    slotCount: count => `${count} 篇作品`, slotNone: '无统计样本',
    slots: '按发布时间查看浏览量', slotsNote: '将此时段内已统计的浏览量按作品的发布时间归类，不代表受众在线时段。',
    slotTime: zone => `发布时间 · ${zone}`, weekdays: '发布星期',
    hour: (day, hour) => `${day} ${hour}`, lower: '较少浏览', higher: '较多浏览',
    tableHint: '横向滚动可查看所有指标。', heatmapHint: '横向滚动可查看所有小时。',
    rateNote: '互动次数除以作品浏览次数，不按独立访客计算，可能超过 100%。没有浏览量时无法计算。',
    audienceNote: '此报告仅统计主页浏览量和净增关注，不包含受众属性或在线时段。',
    metrics: {
        views: '作品浏览', profile_views: '主页浏览', engagements: '互动次数', followers_delta: '净增关注',
        likes: '点赞', comments: '评论', shares: '分享', posts_count: '创建作品', engagement_rate: '互动率',
    },
}

const ja: typeof en = {
    analytics: '分析', snapshot: 'パフォーマンス概要', snapshotNote: 'MARIAでの直近7日間の制作活動を確認できます。',
    viewAnalytics: '分析を見る', dateRange: '集計期間', rangeDays: days => `${days}日間`,
    exportCsv: 'CSVを書き出す', exporting: 'CSVを準備中…', exported: 'CSVをダウンロードしました。', exportError: 'CSVをダウンロードできませんでした。もう一度お試しください。',
    loading: '分析データを読み込み中…', loadError: '分析データを読み込めませんでした。もう一度お試しください。', retry: '再試行',
    reach: 'リーチ', interactions: 'インタラクション', audience: 'オーディエンス', details: '日別データ', viewsSelector: '分析ビュー',
    trend: 'パフォーマンス推移', trendMetric: 'グラフの指標', trendNote: '記録された日別アクティビティ',
    current: '選択期間', previous: '前の期間', showPrevious: '前の期間と比較',
    previousDays: days => `前の${days}日間との比較`, noComparison: '比較できるデータが不足しています',
    coverageLabel: 'データの集計状況', coverageDays: (covered, total) => `${covered}/${total}日を集計済み`,
    complete: '完了', partial: '一部のみ', unavailable: '集計待ち',
    cutoff: '集計は昨日までです。今日は含まれません。',
    partialNote: '合計には集計済みの日付だけが含まれます。空白は活動がゼロではなく、データがないことを示します。',
    compareNote: '両方の期間の集計が完了している場合のみ、増減を表示します。',
    emptyNote: 'この期間にはまだ集計済みの日付がありません。次回の日次集計後にご確認ください。',
    signedFollowers: 'フォロー増加数から解除数を差し引いた値', chartEmpty: 'この指標には表示できる記録値がありません。',
    chartKeyboard: '左右の矢印キーで日付を確認できます。HomeとEndで最初または最後の日付へ移動します。',
    chartHint: '日付にカーソルを合わせるか選択すると値を確認できます。', missing: '未集計', recorded: '集計済み', unknown: '利用できません',
    chartData: 'グラフのデータを見る', date: '日付', status: '状態', dailyNote: '0は集計済みで活動がなかったことを示します。ダッシュは日付または指標が利用できないことを示します。',
    topPosts: '人気のコンテンツ', ranking: '記録された作品ビュー数の順', noPosts: 'この期間に記録された投稿アクティビティはありません。',
    untitled: '無題の投稿', viewsCount: count => `${count}回表示`, engagementsCount: count => `${count}件のインタラクション`,
    slotCount: count => `${count}件の投稿`, slotNone: '測定対象の投稿なし',
    slots: '公開時間帯別のビュー', slotsNote: '期間中に記録されたビューを、各投稿の公開時刻ごとにまとめています。オーディエンスがオンラインの時間帯を示すものではありません。',
    slotTime: zone => `公開時刻 · ${zone}`, weekdays: '公開曜日',
    hour: (day, hour) => `${day} ${hour}`, lower: '少ない', higher: '多い',
    tableHint: '横にスクロールしてすべての指標を表示できます。', heatmapHint: '横にスクロールしてすべての時間帯を表示できます。',
    rateNote: 'インタラクション数 ÷ 投稿ビュー数。ユニーク視聴者率ではないため、100%を超える場合があります。ビューがない日は算出できません。',
    audienceNote: 'このレポートではプロフィールビューとフォロワー純増数を集計します。属性やオンライン時間帯は収集しません。',
    metrics: {
        views: '投稿ビュー', profile_views: 'プロフィールビュー', engagements: 'インタラクション', followers_delta: 'フォロワー純増',
        likes: 'いいね', comments: 'コメント', shares: 'シェア', posts_count: '作成した投稿', engagement_rate: 'インタラクション率',
    },
}

export type Copy = typeof en

export function analyticsLocale(locale: string) {
    const normalized = locale.replaceAll('_', '-')
    const normalizedLower = normalized.toLowerCase()
    const chinese = normalizedLower.startsWith('zh')
    const japanese = normalizedLower.startsWith('ja')
    let language = japanese ? 'ja-JP' : chinese ? 'zh-CN' : 'en'
    try {
        language = Intl.getCanonicalLocales(normalized)[0] || language
    } catch { /* Use the language fallback for an invalid locale code. */ }
    const number = new Intl.NumberFormat(language)
    const compact = new Intl.NumberFormat(language, { notation: 'compact', maximumFractionDigits: 1 })
    const signed = new Intl.NumberFormat(language, { signDisplay: 'exceptZero' })
    const percent = new Intl.NumberFormat(language, { style: 'percent', maximumFractionDigits: 2 })
    const change = new Intl.NumberFormat(language, { style: 'percent', maximumFractionDigits: 1, signDisplay: 'exceptZero' })
    const day = new Intl.DateTimeFormat(language, { month: 'short', day: 'numeric', timeZone: 'UTC' })
    const fullDay = new Intl.DateTimeFormat(language, { dateStyle: 'medium', timeZone: 'UTC' })
    const weekday = new Intl.DateTimeFormat(language, { weekday: 'short', timeZone: 'UTC' })
    const utc = (date: string) => new Date(`${date}T00:00:00Z`)
    const formatRange = (period: Pick<Period, 'from' | 'to'>) => fullDay.formatRange(utc(period.from), utc(period.to))
    const hour = new Intl.NumberFormat(language, { minimumIntegerDigits: 2 })

    return {
        t: japanese ? ja : chinese ? zh : en,
        number: number.format, compact: compact.format, signed: signed.format, percent: percent.format, change: change.format,
        day: (date: string) => day.format(utc(date)), fullDay: (date: string) => fullDay.format(utc(date)),
        range: formatRange, weekday: (index: number) => weekday.format(new Date(Date.UTC(2024, 0, index + 1))),
        hour: (index: number) => `${hour.format(index)}:00`,
        value: (value: number | null, metric: Measure) => value === null ? '—' : metric === 'engagement_rate' ? percent.format(value) : metric === 'followers_delta' ? signed.format(value) : number.format(value),
    }
}

export type AnalyticsLocale = ReturnType<typeof analyticsLocale>
