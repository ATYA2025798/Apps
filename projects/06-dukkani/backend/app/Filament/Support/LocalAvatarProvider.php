<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/** Offline-friendly avatar (inline SVG with the first letter) instead of the external ui-avatars.com service. */
class LocalAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $name = Filament::getNameForDefaultAvatar($record);
        $letter = htmlspecialchars(mb_substr(trim($name), 0, 1) ?: '؟', ENT_XML1);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#B14514"/>'
            .'<text x="32" y="42" font-size="30" text-anchor="middle" fill="#FFFFFF" font-family="sans-serif">'.$letter.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
