<?php

namespace App\Filament\Pages;

use App\Ai\Agents\PosSupportAgent;
use App\Filament\Concerns\TranslatesNavigation;
use App\Models\User;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Ai\Contracts\ConversationStore;
use Laravel\Ai\Contracts\VerifiesConversationOwnership;
use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Models\ConversationMessage;
use Throwable;
use UnitEnum;

class Chat extends Page
{
    use HasPageShield;
    use TranslatesNavigation;

    public const MAX_MESSAGE_LENGTH = 2000;

    public const SENDS_PER_MINUTE = 20;

    protected static ?string $slug = 'ai-support';

    protected static ?string $navigationLabel = 'AI Support';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Setting & Customize';

    protected static ?int $navigationSort = 45;

    protected static ?string $title = 'AI Support';

    protected Width|string|null $maxContentWidth = Width::Full;

    protected string $view = 'filament.pages.chat';

    public ?string $conversationId = null;

    public bool $composingNewChat = false;

    public ?string $errorMessage = null;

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
        $this->refreshConversations();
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

        try {
            $agent = new PosSupportAgent;

            $response = $this->conversationId === null
                ? $agent->forUser($user)->prompt($text)
                : $agent->continue($this->conversationId, as: $user)->prompt($text);

            $this->conversationId = $response->conversationId;
            $this->composingNewChat = false;

            if ($this->conversationId !== null) {
                $this->loadMessages($this->conversationId);
            }

            $this->refreshConversations();
        } catch (Throwable $exception) {
            report($exception);

            if ($this->conversationId !== null && $this->ownsConversation($this->conversationId, $user, $store)) {
                $this->loadMessages($this->conversationId);
                $this->refreshConversations();
            }

            $this->errorMessage = __('The assistant could not reply. Please try again.');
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
            'text' => 'আসসালামু আলাইকুম! আমি স্টোরা সহকারী। প্রোডাক্ট যোগ বা ব্র্যান্ড তৈরি কীভাবে করবেন জিজ্ঞাসা করুন, অথবা নিজের প্রশ্ন লিখুন।',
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
                        ? (string) $latest->content
                        : '',
                    'time' => $conversation->updated_at?->diffForHumans(short: true) ?? '',
                ];
            })
            ->values()
            ->all();
    }

    private function loadMessages(string $conversationId): void
    {
        $this->messages = ConversationMessage::query()
            ->where('conversation_id', $conversationId)
            ->orderBy('id')
            ->get()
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
