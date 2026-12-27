<?php
namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        if (! $request->user()->isAdmin()) {
            return redirect()->route('tickets.index');
        }

        $counts = Ticket::toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $overdue = Ticket::whereIn('status', [TicketStatus::New, TicketStatus::InProgress])
            ->where('due_at', '<', now())
            ->count();

        $average = Ticket::whereNotNull('resolved_at')->get()
            ->avg(fn ($t) => $t->created_at->diffInMinutes($t->resolved_at) - $t->waiting_minutes);

        $categories = Category::withCount('tickets')->orderByDesc('tickets_count')->get();

        return view('dashboard', compact('counts', 'overdue', 'average', 'categories'));
    }
}
