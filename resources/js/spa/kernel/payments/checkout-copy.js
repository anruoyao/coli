const en = {
    checkout: {
        label: 'Colibri · Secure checkout', title: 'Payment status',
        intro: 'We verify payment with the provider. Returning to this page does not confirm a payment.',
        amount: 'Amount', reference: 'Payment reference', checking: 'Checking…', checkAgain: 'Check again',
        canceling: 'Canceling…', cancel: 'Cancel this checkout', back: 'Return to Colibri', continue: 'Continue secure payment',
        cancelHint: 'You returned from checkout without confirming payment. The status above comes from the server.',
        missing: 'This checkout link is missing its payment reference.',
        checkFailed: 'We could not check the payment. Please try again.',
        cancelFailed: 'We could not cancel this checkout. Check its latest status before starting another payment.',
        states: {
            success: ['Payment confirmed', 'The server confirmed your payment. Return to view your updated membership, gift, or order.'],
            pending: ['Awaiting payment confirmation', 'If you already paid, wait for confirmation instead of starting another payment.'],
            canceled: ['Payment canceled', 'No successful payment was recorded for this checkout. You can return and try again.'],
            expired: ['Checkout expired', 'This checkout has expired. Return to start a new payment.'],
            failed: ['Payment not completed', 'The provider did not complete this payment. You can return and try again.'],
            refunded: ['Refund recorded', 'Check your payment account for the refund amount and settlement details.'],
            unknown: ['Status unavailable', 'Try checking again or contact support if this continues.'],
        },
    },
    membership: {
        label: 'Support this creator', title: 'Memberships',
        intro: 'Pay once for a month or a year of access. No automatic renewal.',
        loading: 'Loading membership plans…', empty: 'No membership plans are available for purchase.',
        featured: 'Featured', month: 'month', year: 'year',
        pending: 'Preparing checkout…', buy: 'Continue to payment', retry: 'Try again',
        loadFailed: 'Membership plans could not be loaded.', createFailed: 'Checkout could not be started. Please try again.',
    },
};

const zh = {
    checkout: {
        label: 'Colibri · 安全收银台', title: '付款状态', intro: '付款结果以服务端核验为准。返回本页不代表付款成功。',
        amount: '金额', reference: '付款编号', checking: '查询中…', checkAgain: '重新查询',
        canceling: '取消中…', cancel: '取消本次付款', back: '返回站内', continue: '继续付款',
        cancelHint: '你从收银台返回时尚未确认支付，请以上方状态为准。',
        missing: '此付款链接缺少付款编号。', checkFailed: '暂时无法查询付款状态，请重试。',
        cancelFailed: '暂时无法取消这笔付款。请先重新查询状态，避免重复支付。',
        states: {
            success: ['付款成功', '服务端已确认收款。返回后可查看已更新的会员权益、礼物或委托订单。'],
            pending: ['待确认付款', '若你已完成付款，请等待确认，不要重新发起支付。'],
            canceled: ['付款已取消', '这笔付款未成功，你可以返回后重试。'],
            expired: ['收银台已过期', '请返回后重新发起付款。'],
            failed: ['付款未完成', '支付渠道未完成这笔付款，你可以返回后重试。'],
            refunded: ['已记录退款', '退款金额和到账详情请以支付账户为准。'],
            unknown: ['暂时无法确认状态', '请重新查询；若问题持续，请联系平台。'],
        },
    },
    membership: {
        label: '支持这位作者', title: '作者会员', intro: '单次付款开通一个月或一年，到期不自动续费。',
        loading: '正在加载会员方案…', empty: '暂无可购买的会员方案。',
        featured: '推荐', month: '月', year: '年', pending: '正在打开收银台…', buy: '继续付款', retry: '重试',
        loadFailed: '暂时无法加载会员方案。', createFailed: '暂时无法打开收银台，请重试。',
    },
};

export function checkoutCopy(locale) {
    return String(locale ?? '').toLowerCase().startsWith('zh') ? zh : en;
}
