<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Visit;
use App\Models\Visitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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


        // Date ranges
        $days = 30;
        $currentPeriod = now()->subDays($days);
        $previousPeriod = now()->subDays($days * 2); // Previous 30-day period

        // 1. Get chart data (your existing code)
        $visitors = Visitor::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', $currentPeriod)
            ->groupBy('date')
            ->pluck('count', 'date');

        // 2. Calculate summary statistics
        $totalVisitors = Visitor::where('created_at', '>=', $currentPeriod)->count();
        $totalOrders = Payment::where('status', 'completed')
            ->where('created_at', '>=', $currentPeriod)
            ->count();
        // $totalRevenue = Payment::where('status', 'completed')
        //     ->where('created_at', '>=', $currentPeriod)
        //     ->sum('total_amount');
        $aov = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        // 3. Calculate percentage changes
        $prevVisitors = Visitor::whereBetween('created_at', [$previousPeriod, $currentPeriod])->count();
        $visitorChange = $prevVisitors > 0 ? round(($totalVisitors - $prevVisitors) / $prevVisitors * 100) : 0;

        // Fill missing dates with 0
        $visitors = $dates->mapWithKeys(fn($date) => [$date => $visitors[$date] ?? 0]);
        $visits = $dates->mapWithKeys(fn($date) => [$date => $visits[$date] ?? 0]);
        $orders = $dates->mapWithKeys(fn($date) => [$date => $orders[$date] ?? 0]);



        /*
        ========================================================================================
        =================================== [ Top Products ] ===================================
        ========================================================================================
        */
        $topProducts = DB::table('payment_items')
            ->join('payments', 'payment_items.payment_id', '=', 'payments.id')
            ->select('payment_items.product_name', DB::raw('SUM(payment_items.quantity) as total_quantity'))
            ->whereRaw('LOWER(payments.status) = ?', ['completed']) // case-insensitive
            ->groupBy('payment_items.product_name')
            ->orderByDesc('total_quantity')
            ->limit(5)
            ->get();



        return view('admin.dashboard', compact(
            'completedPayments',
            'pendingPayments',
            'failedPayments',
            'paymentStatuses',
            'paymentCounts',
            'totalPayments',
            'totalRevenue',
            'visitors',
            'totalVisitors',
            'totalOrders',
            'aov',
            'visitorChange',
            'visits',
            'orders',
            'dates',
            'topProducts'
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
