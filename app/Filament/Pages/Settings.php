<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Schemas\SettingForm;
use App\Models\Setting;
use App\Services\OrderSmsTemplate;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
/**
 * @property-read Schema $form
 */
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

class Settings extends Page
{
    use HasPageShield;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static ?string $slug = 'settings';

    protected static ?string $navigationLabel = 'Settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Setting & Customize';

    protected static ?int $navigationSort = 4;

    protected Width|string|null $maxContentWidth = Width::SevenExtraLarge;

    public function mount(): void
    {
        $data = Setting::current()->attributesToArray();

        if (blank($data['order_sms_template'] ?? null)) {
            $data['order_sms_template'] = OrderSmsTemplate::defaultTemplate();
        }

        $this->form->fill($data);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Settings';
    }

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return SettingForm::configure($schema)
            ->statePath('data')
            ->model(Setting::current());
    }

    public function save(): void
    {
        $setting = Setting::current();
        $previousColor = $setting->primary_color;

        $setting->update($this->form->getState());

        Notification::make()
            ->success()
            ->title('Settings saved')
            ->send();

        if ($setting->primary_color !== $previousColor) {
            $this->redirect(static::getUrl());
        }
    }

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Save')
                                ->submit('save'),
                        ]),
                    ]),
            ]);
    }
}
