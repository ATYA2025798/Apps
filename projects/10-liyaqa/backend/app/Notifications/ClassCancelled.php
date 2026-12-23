<?php

namespace App\Notifications;

class ClassCancelled extends ClassPush
{
    protected function kind(): string
    {
        return 'class_cancelled';
    }
}
