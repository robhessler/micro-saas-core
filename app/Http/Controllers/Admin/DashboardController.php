<?php

namespace App\Http\Controllers\Admin;

use App\Billing\Billing;
use App\Billing\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Billing $billing): View
    {
        $subscriptions = Subscription::valid()->get();
        $mrr = $subscriptions->sum(function (Subscription $subscription) use ($billing) {
            $price = $billing->plans()->get($subscription->plan)?->price($subscription->interval) ?? 0;

            return $subscription->interval === 'year' ? intdiv($price, 12) : $price;
        });

        return view('admin.dashboard', [
            'stats' => [
                'Users' => User::count(),
                'New users (7 days)' => User::where('created_at', '>=', now()->subDays(7))->count(),
                'Organizations' => Organization::count(),
                'Paid subscriptions' => $subscriptions->count(),
            ],
            'billingEnabled' => $billing->enabled(),
            'mrr' => $mrr,
            'openInvoices' => Invoice::open()->count(),
            'overdueInvoices' => Invoice::open()->where('due_at', '<', now())->count(),
            'paidThisMonth' => Invoice::where('status', InvoiceStatus::Paid)->where('paid_at', '>=', now()->startOfMonth())->sum('total'),
            'failedJobs' => DB::table('failed_jobs')->count(),
            'pendingJobs' => DB::table('jobs')->count(),
        ]);
    }
}
