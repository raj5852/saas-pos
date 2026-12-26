<?php

namespace App\Filament\Pages;

use App\Ai\Agents\PosSupportAgent;
use App\Filament\Concerns\TranslatesNavigation;
use App\Models\Setting;
use App\Models\User;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\ConversationStore;
use Laravel\Ai\Contracts\VerifiesConversationOwnership;
use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Models\ConversationMessage;
use Throwable;

class Chat extends Page
{
    use HasPageShield;
    use TranslatesNavigation;

    public const MAX_MESSAGE_LENGTH = 2000;

    public const SENDS_PER_MINUTE = 20;

    protected static ?string $slug = 'ai-support';

    protected static ?string $navigationLabel = 'AI Support';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = -1;

    protected static ?string $title = 'AI Support';

    protected Width|string|null $maxContentWidth = Width::Full;

    protected string $view = 'filament.pages.chat';

    public ?string $conversationId = null;

    public bool $composingNewChat = false;

    public ?string $errorMessage = null;

    public int $aiCredit = 0;

    /**
     * @var list<array{id: string, title: string, preview: string, time: string}>
     */
    public array $conversations = [];

    /**
     * @var list<array{id: string, from: string, text: string, time: string, dateLabel: string}>
     */
    public array $messages = [];

    public function mount(): void
    {
        $this->refreshAiCredit();
        $this->refreshConversations();
        $this->startNewChat();
    }

    public function getHeading(): string|Htmlable
    {
        return '';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return null;
    }

    public function startNewChat(): void
    {
        $this->conversationId = null;
        $this->composingNewChat = true;
        $this->errorMessage = null;
        $this->messages = [$this->welcomeMessage()];
    }

    public function selectConversation(string $conversationId, ConversationStore $store): void
    {
        $user = $this->shopUser();

        abort_unless($this->ownsConversation($conversationId, $user, $store), 404);

        $this->conversationId = $conversationId;
        $this->composingNewChat = false;
        $this->errorMessage = null;
        $this->loadMessages($conversationId);
    }

    public function sendMessage(string $text, ConversationStore $store): void
    {
        $user = $this->shopUser();
        $text = trim($text);

        if ($text === '') {
            return;
        }

        if (mb_strlen($text) > self::MAX_MESSAGE_LENGTH) {
            $this->errorMessage = __('Please keep your question under 2000 characters.');

            return;
        }

        $rateLimitKey = 'ai-support-send:'.$user->id;

        if (RateLimiter::tooManyAttempts($rateLimitKey, self::SENDS_PER_MINUTE)) {
            $this->errorMessage = __('Too many questions. Please wait a moment and try again.');

            return;
        }

        RateLimiter::hit($rateLimitKey, 60);

        if ($this->conversationId !== null) {
            abort_unless($this->ownsConversation($this->conversationId, $user, $store), 404);
        }

        $this->errorMessage = null;

        if (! $this->shopHasAiCredit()) {
            $this->refreshAiCredit();
            $this->errorMessage = __('AI credit is finished.');

            return;
        }

        try {
            $agent = new PosSupportAgent;

            $response = $this->conversationId === null
                ? $agent->forUser($user)->prompt($text)
                : $agent->continue($this->conversationId, as: $user)->prompt($text);

            $this->spendAiCredit();

            $this->conversationId = $response->conversationId;
            $this->composingNewChat = false;

            if ($this->conversationId !== null) {
                $this->loadMessages($this->conversationId);
            }

            $this->refreshConversations();
            $this->refreshAiCredit();
        } catch (Throwable $exception) {
            report($exception);

            if ($this->conversationId !== null && $this->ownsConversation($this->conversationId, $user, $store)) {
                $this->loadMessages($this->conversationId);
                $this->refreshConversations();
            }

            $this->errorMessage = __('The assistant could not reply. Please try again.');
            $this->refreshAiCredit();
        }
    }

    /**
     * @return array{id: string, from: string, text: string, time: string, dateLabel: string}
     */
    public function welcomeMessage(): array
    {
        return [
            'id' => 'welcome',
            'from' => 'ai',
            'text' => 'Hello, কীভাবে সাহায্য করতে পারি?',
            'time' => now()->format('g:i A'),
            'dateLabel' => __('Today'),
        ];
    }

    private function shopUser(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function refreshAiCredit(): void
    {
        $this->aiCredit = (int) Setting::current()->ai_credit;
    }

    private function shopHasAiCredit(): bool
    {
        return DB::transaction(function (): bool {
            $setting = $this->lockedSetting();

            return (int) $setting->ai_credit > 0;
        });
    }

    private function spendAiCredit(): void
    {
        DB::transaction(function (): void {
            $setting = $this->lockedSetting();

            if ((int) $setting->ai_credit < 1) {
                return;
            }

            $setting->ai_credit = (int) $setting->ai_credit - 1;
            $setting->save();
        });
    }

    private function lockedSetting(): Setting
    {
        $setting = Setting::query()->lockForUpdate()->first();

        if ($setting !== null) {
            return $setting;
        }

        $setting = Setting::current();

        return Setting::query()->lockForUpdate()->findOrFail($setting->id);
    }

    private function ownsConversation(string $conversationId, User $user, ConversationStore $store): bool
    {
        if (! $store instanceof VerifiesConversationOwnership) {
            return false;
        }

        return $store->conversationBelongsTo(
            $conversationId,
            $user->getMorphClass(),
            $user->getKey(),
        );
    }

    private function refreshConversations(): void
    {
        $user = $this->shopUser();

        $conversations = $user->conversations()
            ->latest('updated_at')
            ->limit(50)
            ->get();

        $latestMessages = ConversationMessage::query()
            ->whereIn('conversation_id', $conversations->pluck('id'))
            ->orderByDesc('id')
            ->get()
            ->unique('conversation_id')
            ->keyBy('conversation_id');

        $this->conversations = $conversations
            ->map(function (Conversation $conversation) use ($latestMessages): array {
                $latest = $latestMessages->get($conversation->id);

                return [
                    'id' => $conversation->id,
                    'title' => $conversation->title,
                    'preview' => $latest instanceof ConversationMessage
                        ? $this->conversationPreview((string) $latest->content)
                        : '',
                    'time' => $conversation->updated_at?->diffForHumans(short: true) ?? '',
                ];
            })
            ->values()
            ->all();
    }

    private function conversationPreview(string $content): string
    {
        $plain = html_entity_decode(
            strip_tags(Str::markdown($content, [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ])),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8',
        );

        $plain = str_replace(['**', '__'], '', $plain);
        $plain = preg_replace('/\s+/u', ' ', $plain) ?? $plain;

        return trim($plain);
    }

    private function loadMessages(string $conversationId): void
    {
        $this->messages = ConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->orderBy('id')
            ->get()
            ->filter(fn (ConversationMessage $message): bool => filled($message->content))
            ->map(function (ConversationMessage $message): array {
                return [
                    'id' => $message->id,
                    'from' => $message->role === 'user' ? 'user' : 'ai',
                    'text' => (string) $message->content,
                    'time' => $message->created_at?->format('g:i A') ?? '',
                    'dateLabel' => $message->created_at?->isToday()
                        ? __('Today')
                        : ($message->created_at?->isYesterday() ? __('Yesterday') : ($message->created_at?->toFormattedDateString() ?? '')),
                ];
            })
            ->values()
            ->all();
    }
}
