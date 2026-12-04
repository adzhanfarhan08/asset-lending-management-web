<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Loan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Dashboard', [
            'summary' => [
                'totalAssets' => Asset::count(),
                'borrowedAssets' => Asset::where('status', 'borrowed')->orWhereHas('loans', fn ($q) => $q->where('status', 'approved'))->count(),
                'availableAssets' => Asset::where('status', 'available')->count(),
                'overdueAssets' => Loan::where('status', 'approved')
                    ->whereNotNull('due_at')
                    ->whereDate('due_at', '<', today())
                    ->count(),
            ],
        ]);
    }
}
