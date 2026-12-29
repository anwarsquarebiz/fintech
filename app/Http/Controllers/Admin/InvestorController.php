<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InvestorInvestmentRequest;
use App\Models\Investment;
use App\Models\InvestmentPayment;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvestorController extends Controller
{
    /**
     * Show the customers and sponsors, filtered by name or email.
     */
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        return Inertia::render('admin/investors', [
            'search' => $search,
            'investors' => User::query()
                ->whereIn('role', [UserRole::User, UserRole::Sponsor])
                ->when($search !== '', fn ($query) => $query->whereAny(['name', 'email'], 'like', "%{$search}%"))
                ->withSum('investments as invested', 'principal')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_sponsor' => $user->hasRole(UserRole::Sponsor),
                    'invested' => (int) $user->invested,
                ]),
        ]);
    }

    /**
     * Show one customer or sponsor with their investments and the form to add one.
     */
    public function show(User $investor): Response
    {
        abort_unless($investor->canInvest(), 404);

        $settings = PlatformSetting::current();

        return Inertia::render('admin/investor', [
            'investor' => $investor->only(['id', 'name', 'email']),
            'walletBalance' => $investor->wallet()->balance,
            'investorRate' => $settings->investor_rate,
            'lockDays' => $settings->investment_lock_days,
            'today' => today()->toDateString(),
            'earliestReceivedOn' => InvestorInvestmentRequest::earliestReceivedOn()->toDateString(),
            'payments' => $investor->investmentPayments()
                ->latest('id')
                ->limit(20)
                ->get()
                ->map(fn (InvestmentPayment $payment): array => $payment->only(['id', 'amount', 'status', 'gateway_id', 'created_at'])),
            'investments' => $investor->investments()
                ->with('recordedBy')
                ->latest('id')
                ->get()
                ->map(fn (Investment $investment): array => [
                    'id' => $investment->id,
                    'amount' => $investment->amount,
                    'principal' => $investment->principal,
                    'annual_rate' => $investment->annual_rate,
                    'started_on' => $investment->started_on->toDateString(),
                    'recorded_on' => $investment->created_at->toDateString(),
                    'recorded_by' => $investment->recordedBy?->name,
                    'payment_reference' => $investment->payment_reference,
                    'admin_note' => $investment->admin_note,
                ]),
        ]);
    }
}
