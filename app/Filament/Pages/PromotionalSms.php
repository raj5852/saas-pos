<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\TranslatesNavigation;
use App\Filament\Pages\Schemas\PromotionalSmsForm;
use App\Models\Customer;
use App\Models\Setting;
use App\Models\SmsRecord;
use App\Services\BulkSmsBdGateway;
use App\Services\SmsPartCounter;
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
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
/**
 * @property-read Schema $form
 */
use RuntimeException;
use UnitEnum;

class PromotionalSms extends Page
{
    use HasPageShield;
    use TranslatesNavigation;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    protected static ?string $slug = 'promotional-sms';

    protected static ?string $navigationLabel = 'Promotional SMS';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Promotion';

    protected static ?int $navigationSort = 10;

    protected Width|string|null $maxContentWidth = Width::Large;

    public function mount(): void
    {
        $this->form->fill([
            'customer_ids' => [],
            'body' => '',
        ]);
    }

    public function getTitle(): string|Htmlable
    {
        return __('Promotional SMS');
    }

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return PromotionalSmsForm::configure($schema)
            ->statePath('data');
    }

    public function selectAllCustomers(): void
    {
        $uuids = PromotionalSmsForm::eligibleCustomerUuids();

        $this->data['customer_ids'] = $uuids;

        $count = count($uuids);

        if ($count === 0) {
            Notification::make()
                ->title(__('No customers'))
                ->body(__('No customers with a phone number were found.'))
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title(__('All customers selected'))
            ->body("{$count} recipient(s) selected.")
            ->success()
            ->send();
    }

    public function clearCustomers(): void
    {
        $this->data['customer_ids'] = [];
    }

    public function send(BulkSmsBdGateway $gateway): void
    {
        $state = $this->form->getState();

        $customerIds = $state['customer_ids'] ?? [];
        $body = trim((string) ($state['body'] ?? ''));

        if (! is_array($customerIds) || $customerIds === []) {
            throw ValidationException::withMessages([
                'data.customer_ids' => __('Please select at least one customer.'),
            ]);
        }

        if ($body === '') {
            throw ValidationException::withMessages([
                'data.body' => __('Please enter an SMS message.'),
            ]);
        }

        if (SmsPartCounter::containsEmoji($body)) {
            throw ValidationException::withMessages([
                'data.body' => __('Emojis are not allowed in the SMS body.'),
            ]);
        }

        $customers = Customer::query()
            ->excludingDefault()
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->whereIn('uuid', $customerIds)
            ->orderBy('name')
            ->get(['id', 'uuid', 'phone']);

        if ($customers->count() !== count($customerIds)) {
            throw ValidationException::withMessages([
                'data.customer_ids' => __('One or more selected customers are invalid or have no phone number.'),
            ]);
        }

        try {
            $numbers = BulkSmsBdGateway::commaSeparatedNumbers(
                $customers->pluck('phone')->all(),
            );
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'data.customer_ids' => __($exception->getMessage()),
            ]);
        }

        $recipientCount = $customers->count();
        $smsCreditsNeeded = SmsPartCounter::totalCreditsForSend($body, $recipientCount);

        try {
            $gateway->ensureConfigured();
        } catch (RuntimeException $exception) {
            Notification::make()
                ->title(__('SMS not configured'))
                ->body(__($exception->getMessage()))
                ->danger()
                ->send();

            return;
        }

        DB::transaction(function () use ($gateway, $numbers, $body, $smsCreditsNeeded, $customers): void {
            $setting = Setting::query()->lockForUpdate()->first();

            if ($setting === null) {
                $setting = Setting::current();
                $setting = Setting::query()->lockForUpdate()->findOrFail($setting->id);
            }

            if ((int) $setting->sms_count < $smsCreditsNeeded) {
                throw ValidationException::withMessages([
                    'data.customer_ids' => __('Not enough SMS balance. Reduce recipients, shorten the message, or top up your account.'),
                ]);
            }

            $response = $gateway->send($numbers, $body);

            if (! $gateway->successful($response)) {
                throw ValidationException::withMessages([
                    'data.body' => __($gateway->failureMessage($response)),
                ]);
            }

            $setting->sms_count = (int) $setting->sms_count - $smsCreditsNeeded;
            $setting->save();

            foreach ($customers as $customer) {
                SmsRecord::query()->create([
                    'customer_id' => $customer->id,
                    'body' => $body,
                ]);
            }
        });

        $this->form->fill([
            'customer_ids' => [],
            'body' => '',
        ]);

        Notification::make()
            ->title(__('SMS sent'))
            ->body(__(':recipients recipient(s), :credits SMS credit(s) used.', [
                'recipients' => $recipientCount,
                'credits' => $smsCreditsNeeded,
            ]))
            ->success()
            ->send();
    }

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('promotional-sms-form')
                    ->livewireSubmitHandler('send')
                    ->footer([
                        Actions::make([
                            Action::make('selectAllCustomers')
                                ->label(__('Select all'))
                                ->action('selectAllCustomers'),
                            Action::make('clearCustomers')
                                ->label(__('Clear'))
                                ->color('gray')
                                ->action('clearCustomers'),
                            Action::make('send')
                                ->label(__('Send SMS'))
                                ->icon(Heroicon::OutlinedPaperAirplane)
                                ->submit('send'),
                        ])->alignEnd(),
                    ]),
            ]);
    }
}
