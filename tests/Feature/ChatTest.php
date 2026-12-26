<?php

use App\Ai\Agents\PosSupportAgent;
use App\Ai\Knowledge\ShopHelpCatalog;
use App\Filament\Pages\Chat;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Contracts\ConversationStore;
use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Models\ConversationMessage;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

uses(RefreshDatabase::class);

test('ai support appears in the sidebar directly under dashboard', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->assignOwnerRole();

    $this->actingAs($user);

    $this->get('/user')
        ->assertOk()
        ->assertSeeInOrder(['Dashboard', 'AI Support', 'Accounts']);
});

test('ai support page shows the live assistant', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->assignOwnerRole();

    $this->actingAs($user);

    $this->get(Chat::getUrl())
        ->assertSuccessful()
        ->assertSee('Stora Assistant')
        ->assertSee('AI credit')
        ->assertSee('aiSupportChat()', false)
        ->assertSee('id="ai-support-app"', false)
        ->assertSee('id="ai-support-shell"', false)
        ->assertSee('isolate', false)
        ->assertSee('x-ref="threadScroll"', false)
        ->assertSee('ai-support-composer', false)
        ->assertSee('Ask a question…')
        ->assertSee('x-ref="composer"', false)
        ->assertSee('Talk to a human')
        ->assertSee('New chat')
        ->assertSee('অ্যাকাউন্ট ব্যালেন্স কত?')
        ->assertDontSee('Live assistant')
        ->assertDontSee('Suggested questions')
        ->assertDontSee('Always available')
        ->assertSee('ai-support-reply', false)
        ->assertDontSee('Design preview');
});

test('the support agent is instructed to reply in short Bangla sections', function () {
    $instructions = (new PosSupportAgent)->instructions();

    expect($instructions)
        ->toContain('Never answer in one long paragraph')
        ->toContain('Write every sentence in natural Bangla')
        ->toContain('Use a numbered list for steps')
        ->toContain('Answer only the question that was asked. Do not always reply with what, where, why, and how.');
});

test('the support agent is instructed to answer only the account question that was asked', function () {
    $instructions = (new PosSupportAgent)->instructions();

    $accountsHelp = ShopHelpCatalog::lookup('Accounts');

    expect($instructions)
        ->toContain('If the user asks where, say where and give the link.')
        ->toContain('If the user asks how, give only those steps.')
        ->toContain('If the user asks what they can do, list only those actions.')
        ->toContain('call lookupShopHelp')
        ->toContain('call lookupAccountSummary')
        ->toContain('call lookupOwnerSummary')
        ->toContain('call lookupSaleSummary')
        ->toContain('Sold Today and Total Sold are receivable minus product returned.')
        ->toContain('One invoice includes receivable, product returned, and net sale after returns.')
        ->toContain('call lookupReturnSummary')
        ->toContain('call lookupPurchaseSummary')
        ->toContain('call lookupStockSummary')
        ->toContain('call lookupDamageSummary')
        ->toContain('call lookupUnitSummary')
        ->toContain('call lookupProductSummary')
        ->toContain('call lookupCategorySummary')
        ->toContain('call lookupBrandSummary')
        ->toContain('call lookupCustomerSummary')
        ->toContain('call lookupSupplierSummary')
        ->toContain('call lookupExpenseCategorySummary')
        ->toContain('call lookupExpenseSummary')
        ->toContain('call lookupProfitLossReportSummary')
        ->toContain('A later month than this month cannot be chosen.')
        ->toContain('call lookupTodayReportSummary')
        ->toContain('call lookupCurrentMonthReportSummary')
        ->toContain('call lookupSummaryReportSummary')
        ->toContain('Leave months empty for January through this month.')
        ->toContain('A later month than this month cannot be chosen.')
        ->toContain('call lookupDailyReportSummary')
        ->toContain('call lookupSupplierDueReportSummary')
        ->toContain('call lookupLowStockReportSummary')
        ->toContain('call lookupTopCustomersReportSummary')
        ->toContain('call lookupTopProductsReportSummary')
        ->toContain('call lookupCategoryWiseReportSummary')
        ->toContain('call lookupPurchasesReportSummary')
        ->toContain('call lookupRoleSummary')
        ->toContain('call lookupStaffSummary')
        ->toContain('call lookupSettingSummary')
        ->toContain('If lookupAccountSummary says more accounts matched')
        ->toContain('If lookupOwnerSummary says more owners matched')
        ->toContain('If lookupReturnSummary says more returns matched')
        ->toContain('Leave query empty for the count and total due.')
        ->toContain('Do not invent a balance.')
        ->toContain('[মালিক খুলুন](/user/owners)')
        ->toContain('[অ্যাকাউন্ট খুলুন](/user/accounts)')
        ->not->toContain('answer what it is, where it is, how to use it, and why it exists')
        ->and($accountsHelp)
        ->toContain('Open Accounts in the sidebar')
        ->toContain('Add Balance')
        ->toContain('Withdraw Balance')
        ->toContain('Transfer')
        ->toContain('History')
        ->toContain('Search an account by name')
        ->toContain('The Accounts list has no Delete action')
        ->toContain('At least one account must stay enabled')
        ->toContain('Please select a transaction account')
        ->toContain('[অ্যাকাউন্ট খুলুন](/user/accounts)');
});

test('the ai support reply renderer turns a panel markdown link into a safe anchor', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->assignOwnerRole();

    $this->actingAs($user);

    $this->get(Chat::getUrl())
        ->assertSuccessful()
        ->assertSee('replace(/\\[([^\\]]+)\\]\\((\\/user(?:\\/[A-Za-z0-9_\\-\\/\\.\\?\\=\\&%;]+)?)\\)/g', false)
        ->assertSee('<a href="$2">$1</a>', false);
});

test('ai support opens a new chat even when older chats exist', function () {
    PosSupportAgent::fake([
        'Open Product Information, then Brands, then Create.',
    ]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->assignOwnerRole();

    $this->actingAs($user);

    $setting = Setting::current();
    $setting->ai_credit = 5;
    $setting->save();

    $page = new Chat;
    $page->mount();
    $page->sendMessage('How do I create a brand?', app(ConversationStore::class));

    $this->get(Chat::getUrl())
        ->assertSuccessful()
        ->assertSee('Hello, কীভাবে সাহায্য করতে পারি?')
        ->assertDontSee('আসসালামু আলাইকুম। কীভাবে সাহায্য করতে পারি?')
        ->assertSee('অ্যাকাউন্ট ব্যালেন্স কত?')
        ->assertSee('How do I create a brand?')
        ->assertDontSee('selectConversation(this.conversations[0].id)', false);
});

test('ai support page shows the remaining ai credit', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->assignOwnerRole();

    $this->actingAs($user);

    $setting = Setting::current();
    $setting->ai_credit = 12;
    $setting->save();

    $this->get(Chat::getUrl())
        ->assertSuccessful()
        ->assertSee('AI credit: 12');
});

test('a shop user can ask how to create a brand and the reply is saved', function () {
    PosSupportAgent::fake([
        'Open Product Information, then Brands, then Create.',
    ]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->assignOwnerRole();

    $this->actingAs($user);

    $setting = Setting::current();
    $setting->ai_credit = 5;
    $setting->save();

    $page = new Chat;
    $page->mount();
    $page->startNewChat();
    $page->sendMessage('How do I create a brand?', app(ConversationStore::class));

    expect($page->errorMessage)->toBeNull()
        ->and($page->conversationId)->not->toBeNull()
        ->and(collect($page->messages)->pluck('text')->all())->toContain('How do I create a brand?')
        ->and(collect($page->messages)->pluck('text')->all())->toContain('Open Product Information, then Brands, then Create.');

    $this->assertDatabaseHas('agent_conversations', [
        'id' => $page->conversationId,
        'participant_type' => $user->getMorphClass(),
        'participant_id' => $user->id,
    ]);

    $this->assertDatabaseHas('agent_conversation_messages', [
        'conversation_id' => $page->conversationId,
        'role' => 'user',
        'content' => 'How do I create a brand?',
    ]);

    PosSupportAgent::assertPrompted('How do I create a brand?');
});

test('a shop user can ask about accounts and the reply is saved', function () {
    PosSupportAgent::fake([
        'Accounts সাইডবারে আছে। সেখান থেকে ব্যালেন্স যোগ, তোলা, স্থানান্তর ও ইতিহাস দেখা যায়।',
    ]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->assignOwnerRole();

    $this->actingAs($user);

    $setting = Setting::current();
    $setting->ai_credit = 5;
    $setting->save();

    $page = new Chat;
    $page->mount();
    $page->startNewChat();
    $page->sendMessage('Accounts কী, কোথায়, কীভাবে ব্যবহার করব, আর কেন লাগে?', app(ConversationStore::class));

    expect($page->errorMessage)->toBeNull()
        ->and($page->conversationId)->not->toBeNull()
        ->and(collect($page->messages)->pluck('text')->all())->toContain('Accounts কী, কোথায়, কীভাবে ব্যবহার করব, আর কেন লাগে?')
        ->and(collect($page->messages)->pluck('text')->all())->toContain('Accounts সাইডবারে আছে। সেখান থেকে ব্যালেন্স যোগ, তোলা, স্থানান্তর ও ইতিহাস দেখা যায়।');

    $this->assertDatabaseHas('agent_conversation_messages', [
        'conversation_id' => $page->conversationId,
        'role' => 'user',
        'content' => 'Accounts কী, কোথায়, কীভাবে ব্যবহার করব, আর কেন লাগে?',
    ]);

    PosSupportAgent::assertPrompted('Accounts কী, কোথায়, কীভাবে ব্যবহার করব, আর কেন লাগে?');
});

test('a shop user cannot open another users conversation', function () {
    PosSupportAgent::fake([
        'Saved reply for the other shop user.',
    ]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $owner = User::factory()->create(['tenant_id' => $tenant->id]);
    $owner->assignOwnerRole();
    $other = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($other);

    $setting = Setting::current();
    $setting->ai_credit = 5;
    $setting->save();

    $otherPage = new Chat;
    $otherPage->mount();
    $otherPage->sendMessage('How do I create a brand?', app(ConversationStore::class));

    $this->actingAs($owner);

    $page = new Chat;
    $page->mount();

    expect(fn () => $page->selectConversation($otherPage->conversationId, app(ConversationStore::class)))
        ->toThrow(NotFoundHttpException::class);

    expect(Conversation::query()->whereKey($otherPage->conversationId)->exists())->toBeTrue()
        ->and(ConversationMessage::query()->where('conversation_id', $otherPage->conversationId)->count())->toBeGreaterThan(0);
});

test('a successful ai support question spends one ai credit', function () {
    PosSupportAgent::fake([
        'Open Product Information, then Brands, then Create.',
    ]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->assignOwnerRole();

    $this->actingAs($user);

    $setting = Setting::current();
    $setting->ai_credit = 3;
    $setting->save();

    $page = new Chat;
    $page->mount();
    $page->startNewChat();
    $page->sendMessage('How do I create a brand?', app(ConversationStore::class));

    expect($page->errorMessage)->toBeNull()
        ->and($page->aiCredit)->toBe(2)
        ->and(Setting::current()->fresh()->ai_credit)->toBe(2);
});

test('ai support refuses a question when ai credit is finished', function () {
    PosSupportAgent::fake([
        'This reply should not be used.',
    ]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->assignOwnerRole();

    $this->actingAs($user);

    $setting = Setting::current();
    $setting->ai_credit = 0;
    $setting->save();

    $page = new Chat;
    $page->mount();
    $page->startNewChat();
    $page->sendMessage('How do I create a brand?', app(ConversationStore::class));

    expect($page->errorMessage)->toBe('AI credit is finished.')
        ->and($page->conversationId)->toBeNull()
        ->and(Setting::current()->fresh()->ai_credit)->toBe(0);

    PosSupportAgent::assertNeverPrompted();
});

test('a failed ai support reply does not spend ai credit', function () {
    PosSupportAgent::fake(function (): never {
        throw new RuntimeException('The assistant is unavailable.');
    });

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->assignOwnerRole();

    $this->actingAs($user);

    $setting = Setting::current();
    $setting->ai_credit = 4;
    $setting->save();

    $page = new Chat;
    $page->mount();
    $page->startNewChat();
    $page->sendMessage('How do I create a brand?', app(ConversationStore::class));

    expect($page->errorMessage)->toBe('The assistant could not reply. Please try again.')
        ->and($page->aiCredit)->toBe(4)
        ->and(Setting::current()->fresh()->ai_credit)->toBe(4);
});

test('a continued ai support chat keeps only the last 7 messages', function () {
    PosSupportAgent::fake([
        'Reply 1',
        'Reply 2',
        'Reply 3',
        'Reply 4',
        'Reply 5',
    ]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->assignOwnerRole();

    $this->actingAs($user);

    $setting = Setting::current();
    $setting->ai_credit = 5;
    $setting->save();

    $page = new Chat;
    $page->mount();
    $page->sendMessage('Question 1', app(ConversationStore::class));
    $page->sendMessage('Question 2', app(ConversationStore::class));
    $page->sendMessage('Question 3', app(ConversationStore::class));
    $page->sendMessage('Question 4', app(ConversationStore::class));
    $page->sendMessage('Question 5', app(ConversationStore::class));

    $history = collect((new PosSupportAgent)->continue($page->conversationId, as: $user)->messages())
        ->map(fn ($message): string => (string) $message->content)
        ->all();

    expect($history)->toHaveCount(7)
        ->and($history)->toBe([
            'Reply 2',
            'Question 3',
            'Reply 3',
            'Question 4',
            'Reply 4',
            'Question 5',
            'Reply 5',
        ])
        ->and($history)->not->toContain('Question 1')
        ->and($history)->not->toContain('Reply 1')
        ->and($history)->not->toContain('Question 2');
});

test('ai support chat list preview hides markdown from the last reply', function () {
    PosSupportAgent::fake([
        'পণ্য যোগ করার ধাপ: 1. **পণ্য** পেজে যান। [পণ্য খুলুন](/user/products)',
    ]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->assignOwnerRole();

    $this->actingAs($user);

    $setting = Setting::current();
    $setting->ai_credit = 5;
    $setting->save();

    $page = new Chat;
    $page->mount();
    $page->sendMessage('How do I add a product?', app(ConversationStore::class));

    expect($page->conversations)->toHaveCount(1)
        ->and($page->conversations[0]['preview'])->toBe('পণ্য যোগ করার ধাপ: 1. পণ্য পেজে যান। পণ্য খুলুন')
        ->and($page->conversations[0]['preview'])->not->toContain('**')
        ->and($page->conversations[0]['preview'])->not->toContain('/user/products');
});

test('a guest is sent to the panel login from ai support', function () {
    $this->get(Chat::getUrl())
        ->assertRedirect(route('filament.user.auth.login'));
});
