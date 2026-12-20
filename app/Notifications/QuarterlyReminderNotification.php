<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

class QuarterlyReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly int $year,
        private readonly int $quarter,
        private readonly int $count,
        private readonly Carbon $dueDate,
        private readonly string $stage,
        private readonly string $key,
    ) {
    }

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if (config('siremon.reminders.email', true)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject("Pengingat realisasi TW {$this->quarter} tahun {$this->year}")
            ->greeting('Pengingat input realisasi triwulan')
            ->line("TW {$this->quarter} tahun {$this->year} memiliki {$this->count} subkegiatan belum dilaporkan.")
            ->line('Batas laporan: ' . $this->dueDate->locale('id')->translatedFormat('d F Y'))
            ->action('Buka halaman triwulan', route('triwulan.index'))
            ->line('Segera lengkapi realisasi sebelum periode ditutup.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'key' => $this->key,
            'title' => "Pengingat realisasi TW {$this->quarter}",
            'message' => "{$this->count} subkegiatan belum dilaporkan untuk tahun {$this->year}.",
            'year' => $this->year,
            'quarter' => $this->quarter,
            'count' => $this->count,
            'due_date' => $this->dueDate->toDateString(),
            'stage' => $this->stage,
            'link' => route('triwulan.index'),
        ];
    }
}
