<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Port of ajax-get-profit-contents.php — same formula as the legacy app:
 * Total profit  = paid (Archive) orders completed on/after 1 Jan of the selected year
 * Earned profit = total profit - expenses on/after that date
 * Owner share   = 30% of earned profit, employees share the remaining 70%.
 * (Like the legacy page there is no end date: "2025" means 1 Jan 2025 until today.)
 */
class ProfitController extends Controller
{
    public function __invoke(Request $request): View
    {
        $year = (int) $request->query('year', now()->year);
        $year = max(2010, min($year, now()->year + 1));

        $from = Carbon::create($year)->startOfYear();

        $totalProfit = (float) Order::query()
            ->where('Order_Status', config('binvoice.order_status.archive'))
            ->where('Completed_Date', '>=', $from)
            ->sum('Order_Price');

        $totalExpense = (float) Expense::active()
            ->where('Expense_Month', '>=', $from)
            ->sum('Amount');

        $earned = $totalProfit - $totalExpense;
        $ownerPercent = (float) config('binvoice.owner_profit_percent');
        $owner = $earned * $ownerPercent / 100;

        return view('profit.index', [
            'year' => $year,
            'totalProfit' => $totalProfit,
            'totalExpense' => $totalExpense,
            'earned' => $earned,
            'owner' => $owner,
            'employee' => $earned - $owner,
            'ownerPercent' => $ownerPercent,
            'years' => range(now()->year + 1, 2010),
        ]);
    }
}
