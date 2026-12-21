<?php

namespace App\Console\Commands;

use App\Models\SubKegiatan;
use App\Models\TriwulanPeriodLock;
use App\Models\User;
use App\Notifications\QuarterlyReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendQuarterlyReminders extends Command
{
    protected $signature = 'siremon:send-reminders';

    protected $description = 'Mengirim pengingat pengisian realisasi triwulan';

    public function handle(): int
    {
        $today = Carbon::today();
        $years = SubKegiatan::whereNotNull('tahun')->distinct()->pluck('tahun');
        $adminsAndOperators = User::whereIn('role', ['admin', 'operator'])->get();

        foreach ($years as $yearValue) {
            $year = (int) $yearValue;
            $subs = SubKegiatan::with(['targetTriwulans', 'realisasiTriwulans'])
                ->where('tahun', $year)
                ->get();

            for ($quarter = 1; $quarter <= 4; $quarter++) {
                $dueDate = match ($quarter) {
                    1 => Carbon::create($year, 4, 10),
                    2 => Carbon::create($year, 7, 10),
                    3 => Carbon::create($year, 10, 10),
                    4 => Carbon::create($year + 1, 1, 10),
                };
                $stage = $this->reminderStage($today, $dueDate);
                if ($stage === null || TriwulanPeriodLock::where('tahun', $year)->where('triwulan', $quarter)->exists()) {
                    continue;
                }

                $count = $subs->filter(fn (SubKegiatan $sub) => $sub->targetTriwulan($quarter) !== null
                    && $sub->realisasiTriwulans->firstWhere('triwulan', $quarter)?->reported_at === null)->count();
                if ($count === 0) {
                    continue;
                }

                $key = "{$year}-{$quarter}-{$stage}";
                foreach ($adminsAndOperators as $user) {
                    if ($this->hasNotification($user, $key)) {
                        continue;
                    }
                    try {
                        $user->notify(new QuarterlyReminderNotification(
                            $year,
                            $quarter,
                            $count,
                            $dueDate,
                            $stage,
                            $key,
                        ));
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }
            }
        }

        $this->info('Pengingat triwulan selesai diproses.');
        return self::SUCCESS;
    }

    private function reminderStage(Carbon $today, Carbon $dueDate): ?string
    {
        $diff = (int) $today->diffInDays($dueDate, false);
        if ($diff === 3) {
            return 'h-3';
        }
        if ($diff === 1) {
            return 'h-1';
        }
        if ($diff === 0) {
            return 'jatuh-tempo';
        }
        if ($diff < 0 && abs($diff) % 7 === 0) {
            return 'terlambat-' . abs($diff);
        }

        return null;
    }

    private function hasNotification(User $user, string $key): bool
    {
        return DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->where('type', QuarterlyReminderNotification::class)
            ->where('data', 'like', '%"' . $key . '"%')
            ->exists();
    }
}
