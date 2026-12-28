import { formatCents } from '@/lib/money';

export type WalletEntry = {
    id: number;
    type:
        | 'deposit'
        | 'withdrawal'
        | 'withdrawal_sent'
        | 'withdrawal_returned'
        | 'investment'
        | 'investment_return'
        | 'investment_withdrawal'
        | 'sponsor_commission'
        | 'loan_disbursement'
        | 'loan_interest'
        | 'loan_repayment';
    amount: number;
    balance_after: number;
    created_at: string;
};

export const entryLabels: Record<WalletEntry['type'], string> = {
    deposit: 'Money added',
    withdrawal: 'Withdrawal',
    withdrawal_sent: 'Withdrawal sent',
    withdrawal_returned: 'Withdrawal returned',
    investment: 'Invested',
    investment_return: 'Investment returns',
    investment_withdrawal: 'Investment withdrawn',
    sponsor_commission: 'Commission',
    loan_disbursement: 'Loan received',
    loan_interest: 'Loan interest',
    loan_repayment: 'Loan repayment',
};

export function formatChange(amount: number): string {
    return `${amount > 0 ? '+' : ''}${formatCents(amount)}`;
}

export function formatTime(date: string): string {
    return new Date(date).toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' });
}
