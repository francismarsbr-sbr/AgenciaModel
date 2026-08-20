<?php

namespace App\Console\Commands;

use App\Services\Booking\BookingService;
use Illuminate\Console\Command;

class ExpireBookingsCommand extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Libera escrow de bookings requested que expiraron sin aceptación';

    public function handle(BookingService $bookings): int
    {
        $count = $bookings->expireOverdue();
        $this->info("Bookings expirados y reembolsados: {$count}");

        return self::SUCCESS;
    }
}
