<?php

namespace App\Notifications;

use App\Models\BackupRun;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BackupStatusNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly BackupRun $run)
    {
    }

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if ($this->run->status === 'failed') {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('SIREMON: Backup database gagal')
            ->greeting('Backup database gagal')
            ->line('Proses backup terjadwal tidak selesai dengan baik.')
            ->line('Waktu: ' . $this->run->started_at->locale('id')->translatedFormat('d F Y H:i'))
            ->line('Kesalahan: ' . ($this->run->error ?? 'Tidak diketahui'))
            ->action('Buka pemantauan backup', route('import.index'))
            ->line('Periksa server dan jalankan backup manual jika diperlukan.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->run->status === 'success'
                ? 'Backup database berhasil'
                : 'Backup database gagal',
            'message' => $this->run->status === 'success'
                ? 'Backup terjadwal selesai dan disimpan.'
                : 'Backup terjadwal gagal. Periksa detail kesalahan.',
            'status' => $this->run->status,
            'run_id' => $this->run->id,
            'file_name' => $this->run->file_name,
            'error' => $this->run->error,
            'link' => route('import.index'),
        ];
    }
}
