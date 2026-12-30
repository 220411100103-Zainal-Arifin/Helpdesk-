<?php
namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Asset;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Services\Telegram;
use App\Services\TicketWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Notifications\DatabaseNotification;
use App\Services\TicketCreator;
use App\Notifications\TicketNotification;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'priority' => 'nullable|in:high,medium,low',
        ]);

        // tiket yang boleh dilihat user ini
        $visible = Ticket::query()->visibleTo($user)
            ->when($request->boolean('arsip'),
                fn ($q) => $q->whereNotNull('archived_at'),
                fn ($q) => $q->whereNull('archived_at'));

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

    public function create(Request $request)
    {
        Gate::authorize('create', Ticket::class);

        return view('tickets.create', [
            'categories' => Category::orderBy('name')->get(),
            'assets' => Asset::orderBy('name')->get(),
            // terisi jika halaman dibuka dari QR code
            'selected' => Asset::where('code', $request->string('asset')->toString())->first(),
        ]);
    }

    public function store(Request $request, TicketCreator $creator)
    {
        Gate::authorize('create', Ticket::class);

        $data = $request->validate(TicketCreator::RULES + [
            'attachments' => 'nullable|array|max:5',
            'attachments.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=8000,max_height=8000',
        ]);

        $ticket = $creator->create($request->user(), $data, $request->file('attachments', []));

        return redirect()->route('tickets.show', $ticket)->with('success', 'Tiket berhasil dibuat.');
    }

    public function show(Ticket $ticket)
    {
        Gate::authorize('view', $ticket);

        $ticket->load('category', 'reporter', 'technician', 'attachments', 'logs.user', 'comments.user', 'asset');

        $technicians = User::where('role', Role::Technician)->where('is_active', true)->orderBy('name')->get();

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
            'technician_id' => ['required', Rule::exists('users', 'id')->where('role', Role::Technician->value)->where('is_active', true)],
        ]);

        $ticket->technician_id = $data['technician_id'];
        $ticket->assigned_at = now();
        $ticket->save();

        $technician = User::findOrFail($data['technician_id']);

        $ticket->logs()->create([
            'user_id' => $request->user()->id,
            'from_status' => $ticket->status->value,
            'to_status' => $ticket->status->value,
            'note' => 'Ditugaskan ke '.$technician->name,
        ]);

        // baris baru: notifikasi ke teknisi yang dipilih
        rescue(fn () => $technician->notify(new TicketNotification($ticket, "Anda ditugaskan ke tiket #{$ticket->id}: {$ticket->title}")));
        return back()->with('success', 'Teknisi ditugaskan.');
    }

    public function comment(Request $request, Ticket $ticket)
    {
        Gate::authorize('comment', $ticket);

        $data = $request->validate(['body' => 'required|string|max:1000']);

        $ticket->comments()->create($data + ['user_id' => $request->user()->id]);

        return back()->with('success', 'Komentar terkirim.');
    }

    public function attachment(Ticket $ticket, TicketAttachment $attachment)
    {
        Gate::authorize('view', $ticket);

        return response()->file(Storage::disk('local')->path($attachment->path));
    }

    public function archive(Ticket $ticket)
    {
        Gate::authorize('archive', $ticket);
        $ticket->forceFill(['archived_at' => now()])->save();

        return back()->with('success', 'Tiket diarsipkan.');
    }

    public function restore(Ticket $ticket)
    {
        Gate::authorize('restore', $ticket);
        $ticket->forceFill(['archived_at' => null])->save();

        return back()->with('success', 'Tiket dipulihkan.');
    }

    public function destroy(Ticket $ticket)
    {
        Gate::authorize('delete', $ticket);

        $files = $ticket->attachments()->pluck('path')->all();

        DB::transaction(function () use ($ticket) {
            $ticket->comments()->delete();
            $ticket->logs()->delete();
            $ticket->attachments()->delete();
            DatabaseNotification::where('data->ticket_id', $ticket->id)->delete();
            $ticket->delete();
        });

        // file dihapus setelah database berhasil
        Storage::disk('local')->delete($files);

        return redirect()->route('tickets.index', ['arsip' => 1])->with('success', 'Tiket dihapus permanen.');
    }
}
