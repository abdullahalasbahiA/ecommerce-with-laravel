<!-- resources/views/admin/dashboard.blade.php -->
<x-my-layout>
    <div class="p-6 space-y-6">

        <h1 class="text-2xl font-bold">Dashboard</h1>

        <!-- Example Dashboard Stats Section -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white shadow p-4 rounded-xl">
                <h2 class="text-sm text-gray-500">Total Payments</h2>
                <p class="text-xl font-bold">{{ $totalPayments }}</p>
            </div>
            <div class="bg-white shadow p-4 rounded-xl">
                <h2 class="text-sm text-gray-500">Completed</h2>
                <p class="text-xl font-bold text-green-600">{{ $completedPayments }}</p>
            </div>
            <div class="bg-white shadow p-4 rounded-xl">
                <h2 class="text-sm text-gray-500">Pending</h2>
                <p class="text-xl font-bold text-yellow-600">{{ $pendingPayments }}</p>
            </div>
            <div class="bg-white shadow p-4 rounded-xl">
                <h2 class="text-sm text-gray-500">Total Revenue</h2>
                <p class="text-xl font-bold text-blue-600">${{ number_format($totalRevenue) }}</p>
            </div>
        </div>

        <!-- Pie Chart Section -->
        <div class="bg-white p-6 shadow rounded-xl mt-6">
            <h2 class="text-lg font-semibold mb-4">Payment Status Distribution</h2>
            <canvas id="statusPieChart" width="400" height="200"></canvas>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6 row mb-4">
            <!-- Unique Visitors Card -->
            <div class="bg-white shadow p-4 rounded-xl col-md-4 mb-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body text-center">
                        <h6 class="text-muted">UNIQUE VISITORS</h6>
                        <h2 class="text-primary">{{ number_format($totalVisitors ?? 0) }}</h2>
                        {{-- <small class="{{ ($visitorChange ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ ($visitorChange ?? 0) >= 0 ? '↑' : '↓' }}
                            {{ abs($visitorChange ?? 0) }}%
                        </small> --}}
                    </div>
                </div>
            </div>

            <!-- Average Order Value Card -->
            <div class="bg-white shadow p-4 rounded-xl col-md-4 mb-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body text-center">
                        <h6 class="text-muted">AVG ORDER VALUE</h6>
                        <h2 class="text-info">{{ number_format($aov ?? 0, 2) }}</h2>
                        {{-- <small class="{{ ($aovChange ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ ($aovChange ?? 0) >= 0 ? '↑' : '↓' }}
                            {{ abs($aovChange ?? 0) }}%
                        </small> --}}
                    </div>
                </div>
            </div>
        </div>


<div class="bg-white p-6 shadow rounded-xl mt-6">
    <h2 class="text-lg font-semibold mb-4">Top 5 Products Purchased</h2>
    <ul class="space-y-2">
        @forelse ($topProducts as $product)
            <li class="flex justify-between border-b pb-2">
                <span>{{ $product->product_name }}</span>
                <span class="font-semibold text-gray-700">{{ $product->total_quantity }} sold</span>
            </li>
        @empty
            <li>No products purchased yet.</li>
        @endforelse
    </ul>
</div>



        <div class="bg-white p-6 shadow rounded-xl mt-6 chart-container" style="height: 400px; width: 100%">
            <h2 class="text-lg font-semibold mb-4">Payment Status Distribution</h2>
            <canvas id="analyticsChart"></canvas>
        </div>


        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            const ctx = document.getElementById('statusPieChart').getContext('2d');
            new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: {!! json_encode($paymentStatuses) !!},
                    datasets: [{
                        data: {!! json_encode($paymentCounts) !!},
                        backgroundColor: [
                            'rgb(34, 197, 94)', // Green
                            'rgb(250, 204, 21)', // Yellow
                            'rgb(239, 68, 68)' // Red
                        ],
                        borderColor: '#fff',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let value = context.parsed || 0;
                                    let label = context.label || '';
                                    return `${label}: ${value} payments`;
                                }
                            }
                        }
                    }
                }
            });

            document.addEventListener('DOMContentLoaded', function() {
                // Detect mobile
                const isMobile = window.innerWidth < 768;

                // Get data from Laravel
                const labels = {!! json_encode($dates->map(fn($date) => \Carbon\Carbon::parse($date)->format('M d'))) !!};
                const visitors = {!! json_encode($visitors->values()) !!};
                const visits = {!! json_encode($visits->values()) !!};
                const orders = {!! json_encode($orders->values()) !!};

                // Thin out data for mobile
                const mobileLabels = labels.filter((_, i) => i % 3 === 0);
                const mobileVisitors = visitors.filter((_, i) => i % 3 === 0);
                const mobileVisits = visits.filter((_, i) => i % 3 === 0);
                const mobileOrders = orders.filter((_, i) => i % 3 === 0);

                // Config
                const ctx = document.getElementById('analyticsChart').getContext('2d');
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: isMobile ? mobileLabels : labels,
                        datasets: [
                            // {
                            //     label: 'Visits',
                            //     data: isMobile ? mobileVisits : visits,
                            //     backgroundColor: 'rgba(255, 206, 86, 0.2)',
                            //     borderColor: 'rgba(255, 206, 86, 1)',
                            //     borderWidth: 1,
                            //     fill: true,
                            //     tension: 0.3
                            // },
                            {
                                label: 'Purchases',
                                data: isMobile ? mobileOrders : orders,
                                backgroundColor: 'rgba(0, 192,0, 0.5)',
                                borderColor: 'rgba(120, 120, 192, 1)',
                                borderWidth: 1,
                                fill: true,
                                tension: 0.3
                            },
                            {
                                label: 'Visitors',
                                data: isMobile ? mobileVisitors : visitors,
                                backgroundColor: 'rgba(54, 162, 235, 0.2)',
                                borderColor: 'rgba(54, 162, 235, 1)',
                                borderWidth: 1,
                                fill: true,
                                tension: 0.3
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    boxWidth: 12,
                                    padding: 20,
                                    font: {
                                        size: isMobile ? 10 : 12
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                ticks: {
                                    maxRotation: isMobile ? 90 : 45,
                                    minRotation: isMobile ? 90 : 45,
                                    font: {
                                        size: isMobile ? 8 : 10
                                    }
                                },
                                grid: {
                                    display: !isMobile
                                }
                            },
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    font: {
                                        size: isMobile ? 8 : 10
                                    },
                                    callback: function(value) {
                                        return Number.isInteger(value) ? value : '';
                                    }
                                }
                            }
                        },
                        interaction: {
                            mode: 'nearest',
                            intersect: false
                        }
                    }
                });

                // Window resize handler
                window.addEventListener('resize', function() {
                    chart.resize();
                });
            });
        </script>

        <style>
            @media (max-width: 768px) {
                #analyticsChart {
                    max-height: 55vh !important;
                }

                .chartjs-size-monitor {
                    padding-bottom: 10px !important;
                }
            }
        </style>


</x-my-layout>
