const options = (entries) => Object.entries(entries).map(([value, label]) => ({ value, label }));

export const categoryOptions = options({
    '': '全部', photography: '约拍', styling: '妆造', editing: '后期', props: '道具', venue: '场地', other: '其他',
});
export const budgetOptions = options({ '': '不限', below500: '500 以下', from500: '500–1500', from1500: '1500–3000', from3000: '3000 以上' });
export const deadlineOptions = options({ '': '不限', week: '7 天内', month: '30 天内', negotiable: '可协商' });
export const sortOptions = options({ latest: '最新', budget_high: '预算最高', deadline: '即将截止' });
export const currencyOptions = options({ '': '全部币种', CNY: '人民币', USD: '美元', EUR: '欧元', GBP: '英镑', JPY: '日元' });
export const defaultFilters = { category: '', budget: '', deadline: '', sort: 'latest', currency: '', min: '', max: '' };

const budgetRanges = {
    below500: { budget_max: 50000 },
    from500: { budget_min: 50000, budget_max: 150000 },
    from1500: { budget_min: 150000, budget_max: 300000 },
    from3000: { budget_min: 300000 },
};

export function queryFilters(filters) {
    const params = { sort: filters.sort, ...budgetRanges[filters.budget] };
    if (filters.category) params.category_group = filters.category;
    if (filters.deadline === 'negotiable') params.negotiable = 1;
    if (filters.deadline === 'week' || filters.deadline === 'month') params.deadline_days = filters.deadline === 'week' ? 7 : 30;
    if (filters.min !== '') params.budget_min = Math.round(Number(filters.min) * 100);
    if (filters.max !== '') params.budget_max = Math.round(Number(filters.max) * 100);
    if (params.budget_min !== undefined || params.budget_max !== undefined) params.listed_budget = 1;
    const currency = filters.currency || (params.listed_budget || filters.sort === 'budget_high' ? 'CNY' : '');
    if (currency) params.currency = currency;
    return params;
}

const statusLabels = {
    open: ['征集中', 'accent'], matched: ['已接单', 'accent'], completed: ['已完成', 'success'],
    cancelled: ['已取消', ''], pending: ['待确认', 'warning'], accepted: ['已接受', 'success'],
    withdrawn: ['已撤回', ''], rejected: ['未选中', ''], declined: ['未选中', ''],
    escrowed: ['进行中', 'accent'], in_progress: ['进行中', 'accent'], delivered: ['待验收', 'warning'], released: ['已结算', 'success'],
    disputed: ['争议处理中', 'danger'], refunded: ['已退款', ''],
};

export const statusLabel = (status) => (statusLabels[status] || ['状态未知'])[0];
export const statusTone = (status) => (statusLabels[status] || [])[1];
export const categoryLabel = (item) => categoryOptions.find((option) => option.value === item.category_group)?.label || '其他';

export function money(cents, currency = 'CNY') {
    const amount = Number(cents) / 100;
    return new Intl.NumberFormat('zh-CN', { style: 'currency', currency, minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(amount);
}

export function budgetLabel(item) {
    const low = item.budget_min == null ? null : money(item.budget_min, item.currency);
    const high = item.budget_max == null ? null : money(item.budget_max, item.currency);
    if (low && high) return low === high ? low : `${low}–${high}`;
    if (high) return `最高 ${high}`;
    if (low) return `${low} 起`;
    return '预算面议';
}

const calendarDate = new Intl.DateTimeFormat('zh-CN', { dateStyle: 'long' });
export function formatDate(date) {
    if (!date) return '';
    return calendarDate.format(new Date(date.length === 10 ? `${date}T00:00:00` : date));
}

export const deadlineLabel = (date) => date ? `${formatDate(date)}截止` : '交付时间可协商';
