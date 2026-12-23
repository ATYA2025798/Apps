<?php

namespace App\Notifications;

use App\Models\Medicine;
use App\Models\Pharmacy;
use App\Push\FcmChannel;
use App\Push\FcmClient;
use App\Push\RingsPhone;
use DateTimeInterface;
use Illuminate\Notifications\Notification;

/** Stored in the database for GET me/notifications, and rings the phone (discreetly) once Firebase is set up. */
class MedicineAvailable extends Notification implements RingsPhone
{
    public function __construct(public Medicine $medicine, public Pharmacy $pharmacy, public int $alertId) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return FcmClient::enabled() ? ['database', FcmChannel::class] : ['database'];
    }

    public function pushText(object $notifiable): array
    {
        return [
            'title' => __('dawai.notifications.available_push_title', [], $notifiable->locale ?? 'ar'),
            'body' => __('dawai.notifications.available_push_body', [], $notifiable->locale ?? 'ar'),
        ];
    }

    public function isUrgent(): bool
    {
        return true;
    }

    /** Stock seen yesterday may be gone. */
    public function pushExpiresAt(): DateTimeInterface
    {
        return now()->addDay();
    }

    public function pushTag(object $notifiable): string
    {
        return 'alert-'.$this->alertId;
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'medicine_available',
            'alert_id' => $this->alertId,
            'medicine_id' => $this->medicine->id,
            'medicine' => $this->medicine->displayName(),
            'pharmacy_id' => $this->pharmacy->id,
            'pharmacy' => $this->pharmacy->name,
            'district' => $this->pharmacy->district,
            'phone' => $this->pharmacy->phone,
            'title' => __('dawai.notifications.available_title', [], $notifiable->locale ?? 'ar'),
            'body' => __('dawai.notifications.available_body', ['medicine' => $this->medicine->displayName(), 'pharmacy' => $this->pharmacy->name], $notifiable->locale ?? 'ar'),
        ];
    }
}
