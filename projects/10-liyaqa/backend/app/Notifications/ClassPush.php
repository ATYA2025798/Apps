<?php

namespace App\Notifications;

use App\Filament\Support\Fmt;
use App\Models\ClassSession;
use App\Models\Setting;
use DateTimeInterface;

/** About one class the member booked. Useless once the class has started. */
abstract class ClassPush extends MemberPush
{
    public function __construct(public ClassSession $session) {}

    protected function words(): array
    {
        return [
            'class' => $this->session->gymClass?->name,
            'time' => Fmt::local($this->session->starts_at, 'H:i'),
            'date' => Fmt::local($this->session->starts_at, 'Y-m-d'),
            'gym' => Setting::get('gym_name'),
        ];
    }

    public function isUrgent(): bool
    {
        return true;
    }

    public function pushExpiresAt(): DateTimeInterface
    {
        return $this->session->starts_at;
    }

    /** One line per class: "cancelled" replaces "starts soon". */
    public function pushTag(object $notifiable): string
    {
        return 'session-'.$this->session->id;
    }
}
