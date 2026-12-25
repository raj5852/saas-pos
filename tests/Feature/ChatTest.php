<?php

use App\Ai\Agents\PosSupportAgent;
use App\Filament\Pages\Chat;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Contracts\ConversationStore;
use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Models\ConversationMessage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

uses(RefreshDatabase::class);

test('ai support page shows the live assistant', function () {
    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->assignOwnerRole();

    $this->actingAs($user);

    $this->get(Chat::getUrl())
        ->assertSuccessful()
        ->assertSee('Stora Assistant')
        ->assertSee('Live assistant')
        ->assertSee('Suggested questions')
        ->assertSee('aiSupportChat()', false)
        ->assertSee('id="ai-support-app"', false)
        ->assertSee('x-ref="threadScroll"', false)
        ->assertSee('ai-support-composer', false)
        ->assertSee('Talk to a human')
        ->assertSee('New chat')
        ->assertDontSee('Design preview');
});

test('a shop user can ask how to create a brand and the reply is saved', function () {
    PosSupportAgent::fake([
        'Open Product Information, then Brands, then Create.',
    ]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $user = User::factory()->create(['tenant_id' => $tenant->id]);
    $user->assignOwnerRole();

    $this->actingAs($user);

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

test('a shop user cannot open another users conversation', function () {
    PosSupportAgent::fake([
        'Saved reply for the other shop user.',
    ]);

    $tenant = Tenant::query()->create(['name' => 'Demo Store']);
    $owner = User::factory()->create(['tenant_id' => $tenant->id]);
    $owner->assignOwnerRole();
    $other = User::factory()->create(['tenant_id' => $tenant->id]);

    $this->actingAs($other);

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

test('a guest is sent to the panel login from ai support', function () {
    $this->get(Chat::getUrl())
        ->assertRedirect(route('filament.user.auth.login'));
});
