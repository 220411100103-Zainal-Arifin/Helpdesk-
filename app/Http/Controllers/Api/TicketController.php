<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\TicketCreator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        return TicketResource::collection(
            Ticket::visibleTo($request->user())
                ->with('category', 'reporter', 'technician')
                ->latest()
                ->paginate(10)
                ->whereNull('archived_at')
        );
    }

    public function show(Ticket $ticket)
    {
        Gate::authorize('view', $ticket);

        return new TicketResource($ticket);
    }

    public function store(Request $request, TicketCreator $creator)
    {
        Gate::authorize('create', Ticket::class);

        $ticket = $creator->create($request->user(), $request->validate(TicketCreator::RULES));

        return (new TicketResource($ticket->refresh()))->response()->setStatusCode(201);
    }
}