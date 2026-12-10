<?php

namespace App\Notifications;

use App\Models\GeneratedExport;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ExportReadyNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly GeneratedExport $export,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'export_id' => $this->export->id,
            'domain' => $this->export->domain,
            'format' => $this->export->format,
            'url' => route('admin.exports.download', $this->export, false),
            'message' => "Export {$this->export->domain} ({$this->export->format}, {$this->export->row_count} lignes) prêt au téléchargement.",
        ];
    }
}
