<?php
namespace App\Enums;

enum TicketStatus: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Waiting = 'waiting';
    case Resolved = 'resolved';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function next(): array
    {
        return match ($this) {
            self::New => [self::InProgress, self::Cancelled],
            self::InProgress => [self::Waiting, self::Resolved],
            self::Waiting => [self::InProgress],
            self::Resolved => [self::Closed, self::InProgress],
            self::Closed, self::Cancelled => [],
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::New => 'Baru',
            self::InProgress => 'Diproses',
            self::Waiting => 'Menunggu',
            self::Resolved => 'Selesai',
            self::Closed => 'Ditutup',
            self::Cancelled => 'Dibatalkan',
        };
    }
}

