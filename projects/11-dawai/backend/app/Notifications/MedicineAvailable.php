<?php

namespace App\Notifications;

use App\Models\Medicine;
use App\Models\Pharmacy;
use Illuminate\Notifications\Notification;

/** Stored in the database; the app polls GET me/notifications. (Push via FCM needs the owner's Firebase project.) */
class MedicineAvailable extends Notification
{
    public function __construct(public Medicine $medicine, public Pharmacy $pharmacy, public int $alertId) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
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
