<?php

namespace App\Enums;

enum LedgerTransactionType: string
{
    case Deposit = 'deposit';
    case Withdrawal = 'withdrawal';
    case WithdrawalSent = 'withdrawal_sent';
    case WithdrawalReturned = 'withdrawal_returned';
    case Investment = 'investment';
    case InvestmentReturn = 'investment_return';
    case InvestmentWithdrawal = 'investment_withdrawal';
    case SponsorCommission = 'sponsor_commission';
    case LoanDisbursement = 'loan_disbursement';
    case LoanInterest = 'loan_interest';
    case LoanRepayment = 'loan_repayment';
}
