<?php
namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);
        $tickets = $this->tickets($from, $to);

        return view('reports.index', compact('tickets', 'from', 'to'));
    }

    public function csv(Request $request)
    {
        [$from, $to] = $this->range($request);
        $tickets = $this->tickets($from, $to);

        return response()->streamDownload(function () use ($tickets) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // agar Excel membaca UTF-8

            $write = fn (array $row) => fputcsv($out, array_map($this->safe(...), $row), ';', '"', '');

            $write(['No', 'Dibuat', 'Judul', 'Kategori', 'Lokasi', 'Pelapor', 'Teknisi', 'Prioritas', 'Status', 'Selesai', 'Terlambat']);

            foreach ($tickets as $t) {
                $write([
                    $t->id,
                    $t->created_at->format('d/m/Y H:i'),
                    $t->title,
                    $t->category->name,
                    $t->location,
                    $t->reporter->name,
                    $t->technician?->name ?? '-',
                    $t->priority,
                    $t->status->label(),
                    $t->resolved_at?->format('d/m/Y H:i') ?? '-',
                    $this->late($t) ? 'Ya' : 'Tidak',
                ]);
            }

            fclose($out);
        }, "laporan-{$from->format('Ymd')}-{$to->format('Ymd')}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function range(Request $request): array
    {
        $data = $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);

        return [
            Carbon::parse($data['from'] ?? now()->startOfMonth())->startOfDay(),
            Carbon::parse($data['to'] ?? now())->endOfDay(),
        ];
    }

    private function tickets(Carbon $from, Carbon $to)
    {
        return Ticket::with('category', 'reporter', 'technician')
            ->whereBetween('created_at', [$from, $to])
            ->oldest()
            ->get();
    }

    private function late(Ticket $ticket): bool
    {
        return $ticket->resolved_at && $ticket->due_at
            ? $ticket->resolved_at->gt($ticket->due_at)
            : $ticket->isOverdue();
    }

    // cegah isian pengguna dijalankan sebagai rumus di Excel
    private function safe(mixed $value): string
    {
        $value = (string) $value;

        return $value !== '-' && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}