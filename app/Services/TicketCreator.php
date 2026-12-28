<?php
namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TicketCreator
{
    public const RULES = [
        'category_id' => 'required|exists:categories,id',
        'asset_id' => 'nullable|exists:assets,id',
        'title' => 'required|string|max:150',
        'location' => 'required|string|max:100',
        'description' => 'required|string|max:2000',
        'impact' => 'required|integer|between:1,3',
        'urgency' => 'required|integer|between:1,3',
    ];

    public function create(User $reporter, array $data, array $files = []): Ticket
    {
        $score = $data['impact'] + $data['urgency'];
        [$priority, $hours] = match (true) {
            $score >= 5 => ['high', 4],
            $score >= 4 => ['medium', 24],
            default => ['low', 72],
        };

        $ticket = DB::transaction(function () use ($reporter, $data, $files, $priority, $hours) {
            $ticket = new Ticket($data);
            $ticket->reporter_id = $reporter->id;
            $ticket->priority = $priority;
            $ticket->due_at = now()->addHours($hours);
            $ticket->save();

            foreach ($files as $file) {
                $ticket->attachments()->create([
                    'path' => $file->store('attachments', 'local'),
                    'original_name' => $file->getClientOriginalName(),
                ]);
            }

            return $ticket;
        });

        $message = "Tiket baru #{$ticket->id} ({$ticket->priority}): {$ticket->title} - {$ticket->location}";
        dispatch(fn () => app(Telegram::class)->send($message))->afterResponse();

        return $ticket;
    }
}