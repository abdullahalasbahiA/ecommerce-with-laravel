<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Visit;
use App\Models\Visitor;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        // 🟢 حساب عدد المدفوعات لكل حالة
        $completedPayments = Payment::whereRaw('LOWER(status) = ?', ['completed'])->count();
        $pendingPayments = Payment::whereRaw('LOWER(status) = ?', ['pending'])->count();
        $failedPayments = Payment::whereRaw('LOWER(status) = ?', ['failed'])->count();
        // $completedPayments = Payment::where('status', 'Completed')->count();
        // $pendingPayments = Payment::where('status', 'PENDING')->count();
        // $failedPayments = Payment::where('status', 'FAILED')->count(); // غيّره حسب حالتك



        // 🟢 هذه القيم سيتم تمريرها إلى الرسم البياني
        $paymentStatuses = ['Completed', 'Pending', 'Failed'];
        $paymentCounts = [$completedPayments, $pendingPayments, $failedPayments];

        // 🟢 بيانات أخرى قد تكون معك من قبل (للوحة)
        $totalPayments = $completedPayments + $pendingPayments + $failedPayments;
        $totalRevenue = Payment::where('status', PaymentStatus::COMPLETED)->sum('amount');
        // $totalRevenue = Payment::where('status', 'Completed')->sum('amount');



        /*
        =======================================================================================
        ============================= [Visits|Visitors|Purchases] =============================
        =======================================================================================
        */

$days = 30;
    $range = now()->subDays($days);

    // Get visitors data
    $visitors = Visitor::selectRaw('DATE(created_at) as date, COUNT(*) as count')
        ->where('created_at', '>=', $range)
        ->groupBy('date')
        ->orderBy('date')
        ->pluck('count', 'date');

    // Get visits data
    $visits = Visit::selectRaw('DATE(created_at) as date, COUNT(*) as count')
        ->where('created_at', '>=', $range)
        ->groupBy('date')
        ->orderBy('date')
        ->pluck('count', 'date');

    // Get completed orders
    $orders = Payment::where('status', 'completed')
        ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
        ->where('created_at', '>=', $range)
        ->groupBy('date')
        ->orderBy('date')
        ->pluck('count', 'date');

    // Generate date range
    $dates = collect();
    for ($i = $days; $i >= 0; $i--) {
        $dates->push(now()->subDays($i)->format('Y-m-d'));
    }

    // Fill missing dates with 0
    $visitors = $dates->mapWithKeys(fn ($date) => [$date => $visitors[$date] ?? 0]);
    $visits = $dates->mapWithKeys(fn ($date) => [$date => $visits[$date] ?? 0]);
    $orders = $dates->mapWithKeys(fn ($date) => [$date => $orders[$date] ?? 0]);

        return view('admin.dashboard', compact(
            'completedPayments',
            'pendingPayments',
            'failedPayments',
            'paymentStatuses',
            'paymentCounts',
            'totalPayments',
            'totalRevenue','visitors', 'visits', 'orders', 'dates'
        ));
    }


    public function dashboard()
    {
        // Get data for the last 30 days
        $days = 30;
        $range = now()->subDays($days);

        // Unique Visitors (grouped by day)
        $visitors = Visitor::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', $range)
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date');

        // Total Visits (grouped by day)
        $visits = Visit::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', $range)
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date');

        // Completed Purchases (grouped by day)
        $orders = Payment::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('status', 'completed')
            ->where('created_at', '>=', $range)
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date');

        // Fill empty days with 0
        $dates = collect(now()->subDays($days)->daysUntil(now()))
            ->map(fn($date) => $date->format('Y-m-d'));

        $visitors = $dates->mapWithKeys(fn($date) => [$date => $visitors[$date] ?? 0]);
        $visits = $dates->mapWithKeys(fn($date) => [$date => $visits[$date] ?? 0]);
        $orders = $dates->mapWithKeys(fn($date) => [$date => $orders[$date] ?? 0]);

        return view('dashboard', compact('visitors', 'visits', 'orders', 'dates'));
    }
}
