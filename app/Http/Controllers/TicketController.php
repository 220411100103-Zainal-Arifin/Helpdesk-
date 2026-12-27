<?php
namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Services\TicketWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // tiket yang boleh dilihat user ini
        $visible = Ticket::query()->visibleTo($user);

        $counts = (clone $visible)->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $tickets = $visible->with('reporter', 'category')
            // orWhere dibungkus agar filter pemilik tidak bocor
            ->when($request->string('q')->toString(), fn ($q, $s) => $q->where(
                fn ($w) => $w->where('title', 'like', "%{$s}%")->orWhere('location', 'like', "%{$s}%")
            ))
            ->when($request->string('status')->toString(), fn ($q, $s) => $q->where('status', $s))
            ->when($request->string('priority')->toString(), fn ($q, $s) => $q->where('priority', $s))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('tickets.index', compact('tickets', 'counts'));
    }

    public function create()
    {
        Gate::authorize('create', Ticket::class);

        return view('tickets.create', ['categories' => Category::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Ticket::class);

        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:150',
            'location' => 'required|string|max:100',
            'description' => 'required|string|max:2000',
            'impact' => 'required|integer|between:1,3',
            'urgency' => 'required|integer|between:1,3',
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'image|max:2048',
        ]);

        $score = $data['impact'] + $data['urgency'];
        [$priority, $hours] = match (true) {
            $score >= 5 => ['high', 4],
            $score >= 4 => ['medium', 24],
            default => ['low', 72],
        };

        $ticket = DB::transaction(function () use ($request, $data, $priority, $hours) {
            $ticket = new Ticket($data);
            $ticket->reporter_id = $request->user()->id;
            $ticket->priority = $priority;
            $ticket->due_at = now()->addHours($hours);
            $ticket->save();

            foreach ($request->file('attachments', []) as $file) {
                $ticket->attachments()->create([
                    'path' => $file->store('attachments', 'local'),
                    'original_name' => $file->getClientOriginalName(),
                ]);
            }

            return $ticket;
        });

        return redirect()->route('tickets.show', $ticket)->with('success', 'Tiket berhasil dibuat.');
    }

    public function show(Ticket $ticket)
    {
        Gate::authorize('view', $ticket);

        $ticket->load('category', 'reporter', 'technician', 'attachments', 'logs.user');

        $technicians = User::where('role', Role::Technician)->orderBy('name')->get();

        return view('tickets.show', compact('ticket', 'technicians'));
    }

    public function updateStatus(Request $request, Ticket $ticket, TicketWorkflow $workflow)
    {
        Gate::authorize('view', $ticket);

        $data = $request->validate([
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'note' => 'nullable|required_if:status,waiting,resolved|string|max:1000',
        ]);

        $workflow->move($ticket, TicketStatus::from($data['status']), $request->user(), $data['note'] ?? null);

        return back()->with('success', 'Status tiket diperbarui.');
    }

    public function assign(Request $request, Ticket $ticket)
    {
        Gate::authorize('assign', $ticket);

        $data = $request->validate([
            'technician_id' => ['required', Rule::exists('users', 'id')->where('role', Role::Technician->value)],
        ]);

        $ticket->technician_id = $data['technician_id'];
        $ticket->assigned_at = now();
        $ticket->save();

        $ticket->logs()->create([
            'user_id' => $request->user()->id,
            'from_status' => $ticket->status->value,
            'to_status' => $ticket->status->value,
            'note' => 'Ditugaskan ke '.User::find($data['technician_id'])->name,
        ]);

        return back()->with('success', 'Teknisi ditugaskan.');
    }

    public function attachment(Ticket $ticket, TicketAttachment $attachment)
    {
        Gate::authorize('view', $ticket);

        return response()->file(Storage::disk('local')->path($attachment->path));
    }
}
