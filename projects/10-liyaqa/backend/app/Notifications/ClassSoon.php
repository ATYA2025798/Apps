<?php

namespace App\Notifications;

class ClassSoon extends ClassPush
{
    protected function kind(): string
    {
        return 'class_soon';
    }
}
