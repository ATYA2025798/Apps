<?php

namespace App\Filament\Resources\Sponsorships\Pages;

use App\Actions\Sponsorships\CreateSponsorship as CreateSponsorshipAction;
use App\Enums\Currency;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Sponsorships\SponsorshipResource;
use App\Support\Money;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateSponsorship extends CreateRecord
{
    protected static string $resource = SponsorshipResource::class;

    public function mount(): void
    {
        parent::mount();
        if ($orphan = request()->integer('orphan')) {
            $this->form->fill(['orphan_id' => $orphan] + $this->form->getRawState());
        }
    }

    protected function handleRecordCreation(array $data): Model
    {
        $currency = $data['currency'] instanceof Currency ? $data['currency'] : Currency::from($data['currency']);
        try {
            return app(CreateSponsorshipAction::class)->handle([
                'orphan_id' => (int) $data['orphan_id'],
                'sponsor_id' => (int) $data['sponsor_id'],
                'amount_minor' => Money::parse((string) $data['amount'], $currency),
                'currency' => $currency->value,
                'frequency' => $data['frequency'] instanceof \BackedEnum ? $data['frequency']->value : $data['frequency'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'] ?? null,
                'share_percent' => (int) $data['share_percent'],
            ]);
        } catch (BusinessRuleException $e) {
            $field = $e->field === 'amount_minor' ? 'amount' : $e->field;
            throw ValidationException::withMessages(['data.'.$field => $e->getMessage()]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
