<template>
    <div ref="host" class="react-wallet-host"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { createRoot } from 'react-dom/client';
import { createElement } from 'react';
import { useI18n } from 'vue-i18n';
import { useRouter } from 'vue-router';
import { useWalletStore } from '@D/store/wallet/wallet.store.js';
import WalletPage from './WalletPage.tsx';

const host = shallowRef(null);
const root = shallowRef(null);
const router = useRouter();
const store = useWalletStore();
const { t, locale } = useI18n({ useScope: 'global' });

watchEffect(() => {
    if (!root.value || !host.value) return;
    root.value.render(createElement(WalletPage, {
        locale: locale.value,
        walletData: store.walletData ? { ...store.walletData } : null,
        transactions: Object.fromEntries(Object.entries(store.transactions).map(([key, value]) => [key, [...value]])),
        paymentProviders: store.paymentProviders.map(provider => ({ ...provider })),
        receiverHistory: store.receiverHistory.map(receiver => ({ ...receiver })),
        back: () => router.back(),
        labels: {
            title: t('wallet.wallet_page'),
            currentBalance: t('wallet.current_balance'),
            deposit: t('labels.deposit'),
            depositMoney: t('wallet.deposit_money'),
            transfer: t('labels.transfer'),
            transferMoney: t('wallet.transfer_money'),
            withdrawal: t('labels.withdrawal'),
            addMoney: t('wallet.add_money_to_wallet'),
            sendToAnother: t('wallet.send_to_another'),
            requestWithdrawal: t('wallet.request_withdrawal'),
            transactions: t('wallet.transactions_history'),
            today: t('wallet.today'),
            thisWeek: t('wallet.this_week'),
            thisMonth: t('wallet.this_month'),
            other: t('wallet.other'),
            empty: t('empty_state.wallet.transactions'),
            walletInfo: t('wallet.wallet_info'),
            walletAddress: t('wallet.wallet_address'),
            currency: t('labels.currency'),
            transactionDetails: t('wallet.transaction_details'),
            date: t('wallet.transaction_date'),
            status: t('wallet.transaction_status'),
            commission: t('wallet.commission'),
            transactionId: t('wallet.transaction_tnxid'),
            total: t('wallet.transaction_total'),
            helper: t('wallet.transaction_helper_text'),
            depositAmount: t('wallet.deposit_amount'),
            depositAmountHelper: t('wallet.deposit_amount_helper'),
            continue: t('labels.continue'),
            termsAgreement: t('wallet.tos_agree', { tos_link: window.embedder('routes.terms_of_use', '#') }),
            termsUrl: window.embedder('routes.terms_of_use', '#'),
            receiver: t('wallet.receiver'),
            receiverPlaceholder: t('wallet.receiver_placeholder'),
            receiverHelper: t('wallet.receiver_helper'),
            transferAmount: t('wallet.transfer_amount'),
            commissionAmount: t('wallet.transfer_commission_amount', { commission_amount: '{amount}' }),
            commissionHelper: t('wallet.transfer_commission_helper'),
            transferMessage: t('wallet.transfer_message'),
            makeTransfer: t('wallet.make_transfer'),
            reselectReceiver: t('wallet.reselect_receiver'),
            noReceiver: t('labels.no_results'),
            search: t('labels.search'),
            close: t('pages.close'),
            retry: t('pages.retry'),
            loading: t('labels.loading'),
            help: t('labels.help_center'),
            supportEmail: window.embedder('contacts.support_email', ''),
            info: t('labels.information'),
            copied: t('labels.copied'),
            copyWallet: t('labels.copy_link'),
            saved: t('toast.wallet.transfer.success'),
            error: t('pages.error'),
            back: t('pages.back'),
        },
    }));
});

onMounted(() => { root.value = createRoot(host.value); });
onBeforeUnmount(() => {
    root.value?.unmount();
    root.value = null;
});
</script>
