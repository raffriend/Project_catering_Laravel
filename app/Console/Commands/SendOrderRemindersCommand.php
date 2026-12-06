<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

class SendOrderRemindersCommand extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Kirim pengingat pembayaran tertunda dan jadwal pesanan katering mendekat (Asia/Jakarta)';

    public function handle(ReminderService $reminderService): int
    {
        $result = $reminderService->run();

        $this->info("Pengingat terkirim — Pembayaran: {$result['payment_reminders']}, Jadwal: {$result['schedule_reminders']}");

        return self::SUCCESS;
    }
}
