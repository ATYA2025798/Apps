<?php

/*
 * Every admin screen must speak Arabic: no English model names leaking into empty states,
 * table headings, create buttons or modal titles (e.g. «لا يوجد orphan documents»).
 */

use App\Filament\Resources\Orphans\Pages\ViewOrphan;
use App\Filament\Resources\Orphans\RelationManagers\DocumentsRelationManager;
use App\Filament\Resources\Orphans\RelationManagers\SponsorshipsRelationManager;
use App\Filament\Resources\Orphans\RelationManagers\UpdatesRelationManager;
use App\Models\Orphan;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Str;
use Livewire\Livewire;

/** English labels Filament would derive from the model class names (OrphanDocument → "orphan document(s)"). */
function englishModelLabels(): array
{
    return collect(glob(app_path('Models/*.php')))
        ->map(fn (string $f) => Str::of(basename($f, '.php'))->snake(' ')->toString())
        ->flatMap(fn (string $s) => [$s, Str::plural($s)])
        ->unique()->values()->all();
}

/** Visible text of a rendered component: tags, scripts and styles removed; attributes a user can read kept. */
function visibleText(string $html): string
{
    $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $html);
    preg_match_all('#\b(?:placeholder|title|aria-label)="([^"]*)"#i', $html, $attrs);

    return html_entity_decode(strip_tags($html).' '.implode(' ', $attrs[1]));
}

function assertNoEnglishModelLabel(string $html, string $where): void
{
    $text = visibleText($html);
    foreach (englishModelLabels() as $label) {
        expect(preg_match('/(?<![\w{-])'.preg_quote($label, '/').'(?![\w}-])/i', $text))
            ->toBe(0, "English model label «{$label}» shown in {$where}");
    }
}

it('shows Arabic labels on every admin page, even when empty', function () {
    $this->actingAs(admin());
    $orphan = Orphan::factory()->unreviewed()->create();

    $urls = ['/admin', '/admin/settings', "/admin/orphans/{$orphan->getRouteKey()}", "/admin/orphans/{$orphan->getRouteKey()}/edit", '/admin/orphans/create'];
    foreach (Filament::getPanel('admin')->getResources() as $resource) {
        $urls[] = $resource::getUrl('index', panel: 'admin', isAbsolute: false);
        if ($resource::hasPage('create')) {
            $urls[] = $resource::getUrl('create', panel: 'admin', isAbsolute: false);
        }
    }

    foreach (array_unique($urls) as $url) {
        $response = $this->get($url)->assertOk();
        assertNoEnglishModelLabel($response->getContent(), $url);
    }
});

it('shows Arabic empty states and create labels in the orphan relation managers', function (string $manager, string $empty, ?string $create) {
    $this->actingAs(admin());
    $orphan = Orphan::factory()->unreviewed()->create();

    $component = Livewire::test($manager, ['ownerRecord' => $orphan, 'pageClass' => ViewOrphan::class])
        ->assertOk()->assertSee($empty);
    assertNoEnglishModelLabel($component->html(), class_basename($manager));

    if ($create) {
        $component->mountAction(TestAction::make('create')->table())->assertSee($create);
        assertNoEnglishModelLabel($component->html(), class_basename($manager).' create modal');
    }
})->with([
    'documents' => [DocumentsRelationManager::class, 'لا توجد وثائق مرفوعة بعد', 'إضافة وثيقة'],
    'updates' => [UpdatesRelationManager::class, 'لا توجد تحديثات لليتيم بعد', 'إضافة تحديث'],
    'sponsorships' => [SponsorshipsRelationManager::class, 'لا توجد كفالات بعد', null],
]);

it('shows Arabic empty states in the dashboard widgets', function (string $widget) {
    $this->actingAs(admin());

    $html = Livewire::test($widget)->assertOk()->html();
    assertNoEnglishModelLabel($html, class_basename($widget));
})->with(fn () => collect(glob(dirname(__DIR__, 3).'/app/Filament/Widgets/*.php'))
    ->map(fn (string $f) => 'App\\Filament\\Widgets\\'.basename($f, '.php'))->all());
