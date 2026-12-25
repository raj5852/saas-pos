@php
    $icon = static fn (string $path, string $class = 'size-5') => <<<SVG
<svg class="{$class}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{$path}"/></svg>
SVG;
    $whatsappUrl = 'https://wa.me/8801316288272';
@endphp

<x-filament-panels::page>
    <style>
        #ai-support-app {
            --ai-support-mobile-offset: 6.75rem;
        }

        @media (min-width: 640px) {
            #ai-support-app {
                --ai-support-mobile-offset: 7.5rem;
            }
        }

        @media (min-width: 1024px) {
            #ai-support-app {
                --ai-support-mobile-offset: 0px;
            }
        }

        #ai-support-shell {
            height: min(52rem, 78vh);
        }

        @media (max-width: 1023px) {
            #ai-support-shell {
                height: calc(100dvh - var(--ai-support-mobile-offset));
                min-height: 20rem;
            }
        }

        #ai-support-app .ai-support-composer {
            padding-bottom: max(0.75rem, env(safe-area-inset-bottom, 0px));
        }

        #ai-support-app .ai-support-touch {
            -webkit-tap-highlight-color: transparent;
        }
    </style>

    <script>
        window.aiSupportChat = function () {
            return {
                query: '',
                draft: '',
                isThinking: false,
                conversationId: @js($conversationId),
                composingNewChat: @js($composingNewChat),
                conversations: @js($conversations),
                messages: @js($messages),
                errorMessage: @js($errorMessage),
                threadOpen: @js($composingNewChat || filled($conversationId)),
                prompts: [
                    @js('ব্র্যান্ড কীভাবে তৈরি করব?'),
                    @js('প্রোডাক্ট কীভাবে যোগ করব?'),
                    @js('ওপেনিং স্টক কীভাবে দেব?'),
                ],
                init() {
                    const isDesktop = window.matchMedia('(min-width: 1024px)').matches;

                    if (isDesktop && ! this.threadOpen && this.conversations.length > 0) {
                        this.selectConversation(this.conversations[0].id);
                    }

                    this.scrollToBottom();
                },
                scrollToBottom() {
                    this.$nextTick(() => {
                        const element = this.$refs.threadScroll;

                        if (element) {
                            element.scrollTo({ top: element.scrollHeight, behavior: 'smooth' });
                        }
                    });
                },
                get filteredConversations() {
                    const q = this.query.trim().toLowerCase();

                    if (q === '') {
                        return this.conversations;
                    }

                    return this.conversations.filter((conversation) => {
                        return conversation.title.toLowerCase().includes(q)
                            || conversation.preview.toLowerCase().includes(q);
                    });
                },
                get showWelcome() {
                    return this.composingNewChat && this.messages.length <= 1 && ! this.isThinking;
                },
                async selectConversation(id) {
                    this.threadOpen = true;
                    await this.$wire.selectConversation(id);
                    this.syncFromWire();
                    this.scrollToBottom();
                },
                async startNewChat() {
                    this.threadOpen = true;
                    await this.$wire.startNewChat();
                    this.syncFromWire();
                    this.scrollToBottom();
                },
                closeThread() {
                    this.threadOpen = false;
                },
                syncFromWire() {
                    this.conversationId = this.$wire.conversationId;
                    this.composingNewChat = this.$wire.composingNewChat;
                    this.conversations = this.$wire.conversations;
                    this.messages = this.$wire.messages;
                    this.errorMessage = this.$wire.errorMessage;
                    this.threadOpen = this.composingNewChat || this.conversationId !== null;
                },
                showDateDivider(index) {
                    if (index === 0) {
                        return true;
                    }

                    const current = this.messages[index];
                    const previous = this.messages[index - 1];

                    return current.dateLabel !== previous.dateLabel;
                },
                formatMessage(text) {
                    return String(text ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/\*\*(.+?)\*\*/g, '<strong class="font-semibold text-gray-900 dark:text-white">$1</strong>')
                        .replace(/\n/g, '<br>');
                },
                usePrompt(text) {
                    this.draft = text;
                    this.send();
                },
                async send() {
                    const text = this.draft.trim();

                    if (text === '' || (! this.threadOpen) || this.isThinking) {
                        return;
                    }

                    this.isThinking = true;
                    this.draft = '';
                    this.messages = [
                        ...this.messages,
                        {
                            id: 'pending-user',
                            from: 'user',
                            text,
                            time: new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }),
                            dateLabel: @js(__('Today')),
                        },
                    ];
                    this.scrollToBottom();

                    try {
                        await this.$wire.sendMessage(text);
                        this.syncFromWire();
                    } finally {
                        this.isThinking = false;
                        this.scrollToBottom();
                    }
                },
            };
        };
    </script>

    <div
        id="ai-support-app"
        x-data="aiSupportChat()"
        x-cloak
        class="ai-support-touch mx-auto flex w-full max-w-[120rem] flex-col gap-2 sm:gap-3"
    >
        <div class="flex flex-col gap-2 px-0.5 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between sm:gap-3">
            <p class="hidden max-w-xl text-sm text-gray-500 sm:block dark:text-gray-400">
                {{ __('Ask how to use this shop panel. Answers follow the product and brand steps for this POS.') }}
            </p>
            <span class="inline-flex w-full items-center justify-center gap-1.5 rounded-full border border-violet-300/50 bg-gradient-to-r from-violet-500/10 to-brand/10 px-3 py-1.5 text-xs font-medium text-violet-800 sm:w-auto sm:justify-start sm:py-1 dark:border-violet-400/30 dark:from-violet-500/20 dark:to-brand/15 dark:text-violet-200">
                {!! $icon('M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.455 2.456L21.75 6l-1.036.259a3.375 3.375 0 0 0-2.455 2.456ZM16.894 20.567 16.5 21.75l-.394-1.183a2.25 2.25 0 0 0-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 0 0 1.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 0 0 1.423 1.423l1.183.394-1.183.394a2.25 2.25 0 0 0-1.423 1.423Z', 'size-4') !!}
                {{ __('Live assistant') }}
            </span>
        </div>

        <div
            id="ai-support-shell"
            class="relative flex min-h-0 overflow-hidden rounded-xl border border-gray-200/80 bg-white shadow-xl shadow-gray-900/5 ring-1 ring-gray-950/5 max-lg:-mx-1 max-lg:rounded-lg sm:max-lg:mx-0 sm:max-lg:rounded-2xl dark:border-white/10 dark:bg-gray-900 dark:shadow-none dark:ring-white/10"
        >
            <aside
                class="flex min-h-0 w-full flex-col border-r border-gray-200/80 bg-gradient-to-b from-gray-50 to-white max-lg:absolute max-lg:inset-0 max-lg:z-20 lg:relative lg:w-[20rem] xl:w-[22rem] dark:from-gray-950 dark:to-gray-900"
                :class="threadOpen ? 'max-lg:hidden lg:flex' : 'flex'"
            >
                <div class="shrink-0 border-b border-gray-200/80 p-3 sm:p-4 dark:border-white/10">
                    <button
                        type="button"
                        x-on:click="startNewChat()"
                        class="mb-2 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand px-4 py-3 text-base font-semibold text-white shadow-sm transition active:scale-[0.99] hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2 sm:mb-3 sm:py-2.5 sm:text-sm dark:focus:ring-offset-gray-900"
                    >
                        {!! $icon('M12 4.5v15m7.5-7.5h-15') !!}
                        {{ __('New chat') }}
                    </button>
                    <label class="relative block">
                        <span class="sr-only">{{ __('Search chats') }}</span>
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                            {!! $icon('m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z') !!}
                        </span>
                        <input
                            type="search"
                            x-model="query"
                            placeholder="{{ __('Search chats…') }}"
                            class="block w-full rounded-xl border border-gray-200 bg-white py-3 pr-3 pl-10 text-base text-gray-900 shadow-sm placeholder:text-gray-400 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20 sm:py-2.5 sm:text-sm dark:border-white/10 dark:bg-gray-900 dark:text-white"
                        />
                    </label>
                    <p class="mt-2 text-center text-xs text-gray-500 lg:hidden dark:text-gray-400">
                        {{ __('Tap a chat below or start a new one.') }}
                    </p>
                </div>

                <ul class="min-h-0 flex-1 overflow-y-auto overscroll-y-contain p-2 pb-[max(0.5rem,env(safe-area-inset-bottom))]">
                    <template x-for="conversation in filteredConversations" :key="conversation.id">
                        <li>
                            <button
                                type="button"
                                x-on:click="selectConversation(conversation.id)"
                                class="flex min-h-[4.25rem] w-full gap-3 rounded-xl p-3 text-left transition active:bg-white/90"
                                :class="conversationId === conversation.id
                                    ? 'bg-white shadow-sm ring-1 ring-brand/25 dark:bg-gray-800/80 dark:ring-brand/40'
                                    : 'hover:bg-white/90 dark:hover:bg-white/5'"
                            >
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-violet-500 to-brand text-white shadow-sm">
                                    {!! $icon('M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z', 'size-5') !!}
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-baseline justify-between gap-2">
                                        <span class="truncate text-sm font-semibold text-gray-900 dark:text-white" x-text="conversation.title"></span>
                                        <span class="shrink-0 text-[10px] text-gray-400" x-text="conversation.time"></span>
                                    </span>
                                    <span class="mt-0.5 line-clamp-2 text-xs text-gray-500 dark:text-gray-400" x-text="conversation.preview"></span>
                                </span>
                            </button>
                        </li>
                    </template>
                    <li x-show="conversations.length === 0" class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                        {{ __('No chats yet. Start a new one.') }}
                    </li>
                </ul>
            </aside>

            <section
                class="relative flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden max-lg:absolute max-lg:inset-0 max-lg:z-30"
                :class="threadOpen ? 'flex' : 'max-lg:hidden lg:flex'"
            >
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-brand/5 via-transparent to-violet-500/10 dark:from-brand/10 dark:to-violet-500/5"></div>

                <div x-show="threadOpen" class="relative flex min-h-0 flex-1 flex-col">
                    <header class="shrink-0 border-b border-gray-200/80 bg-white/90 px-2 py-2 backdrop-blur-md sm:px-4 sm:py-3 dark:border-white/10 dark:bg-gray-900/90">
                        <div class="flex items-center gap-2 sm:gap-3">
                            <button
                                type="button"
                                class="-ml-1 flex size-11 shrink-0 items-center justify-center rounded-xl text-gray-600 active:bg-gray-100 lg:hidden dark:text-gray-300 dark:active:bg-white/10"
                                x-on:click="closeThread()"
                                aria-label="{{ __('Back to chats') }}"
                            >
                                {!! $icon('M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18') !!}
                            </button>

                            <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-violet-600 via-brand to-amber-500 text-white shadow-lg shadow-brand/25 sm:size-11">
                                {!! $icon('M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z', 'size-5 sm:size-6') !!}
                            </span>

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-gray-900 sm:text-base dark:text-white">{{ __('Stora Assistant') }}</p>
                                <p class="flex items-center gap-1.5 truncate text-[11px] text-emerald-600 sm:text-xs dark:text-emerald-400">
                                    <span class="size-1.5 shrink-0 rounded-full bg-emerald-500"></span>
                                    <span class="truncate">{{ __('Always available') }}</span>
                                </p>
                            </div>

                            <a
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 text-xs font-semibold text-emerald-800 transition active:scale-[0.98] hover:bg-emerald-100 sm:min-h-0 sm:min-w-0 sm:px-3 sm:py-2 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200 dark:hover:bg-emerald-500/20"
                            >
                                {!! $icon('M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z', 'size-5') !!}
                                <span class="hidden sm:inline">{{ __('Talk to a human') }}</span>
                                <span class="sr-only sm:hidden">{{ __('Talk to a human') }}</span>
                            </a>
                        </div>
                    </header>

                    <div
                        x-ref="threadScroll"
                        class="relative min-h-0 flex-1 overflow-y-auto overscroll-y-contain px-3 py-4 sm:px-6 sm:py-5"
                    >
                        <div class="mx-auto flex max-w-3xl flex-col gap-4">
                            <div x-show="showWelcome" class="rounded-2xl border border-dashed border-brand/30 bg-white/70 p-4 dark:border-brand/40 dark:bg-gray-900/50 sm:p-5">
                                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ __('Suggested questions') }}</p>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Tap to ask the assistant.') }}</p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <template x-for="prompt in prompts" :key="prompt">
                                        <button
                                            type="button"
                                            x-on:click="usePrompt(prompt)"
                                            class="min-h-10 max-w-full rounded-full border border-gray-200 bg-white px-4 py-2 text-left text-sm font-medium text-gray-700 shadow-sm transition active:scale-[0.98] hover:border-brand/40 hover:bg-brand/5 hover:text-brand-ink sm:py-1.5 sm:text-xs dark:border-white/10 dark:bg-gray-800 dark:text-gray-200 dark:hover:border-brand/50"
                                            x-text="prompt"
                                        ></button>
                                    </template>
                                </div>
                            </div>

                            <template x-for="(message, index) in messages" :key="message.id">
                                <div>
                                    <div x-show="showDateDivider(index)" class="my-1 flex justify-center">
                                        <span class="rounded-full bg-gray-200/80 px-3 py-0.5 text-[10px] font-medium uppercase tracking-wide text-gray-600 dark:bg-white/10 dark:text-gray-400" x-text="message.dateLabel"></span>
                                    </div>

                                    <div class="flex gap-2.5" :class="message.from === 'user' ? 'justify-end' : 'justify-start'">
                                        <span
                                            x-show="message.from === 'ai'"
                                            class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-violet-600 to-brand text-white shadow-sm"
                                        >
                                            {!! $icon('M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z', 'size-4') !!}
                                        </span>

                                        <div class="max-w-[92%] sm:max-w-[75%]">
                                            <div
                                                class="rounded-2xl px-4 py-3 text-sm leading-relaxed shadow-sm"
                                                :class="message.from === 'user'
                                                    ? 'rounded-br-md bg-brand text-white'
                                                    : 'rounded-bl-md border border-violet-200/60 bg-white/95 text-gray-800 ring-1 ring-violet-500/5 dark:border-violet-500/20 dark:bg-gray-800/95 dark:text-gray-100'"
                                            >
                                                <template x-if="message.from === 'ai'">
                                                    <div class="prose prose-sm max-w-none dark:prose-invert" x-html="formatMessage(message.text)"></div>
                                                </template>
                                                <template x-if="message.from === 'user'">
                                                    <p x-text="message.text"></p>
                                                </template>
                                            </div>
                                            <p
                                                class="mt-1 px-1 text-[10px] text-gray-400"
                                                :class="message.from === 'user' ? 'text-right' : 'text-left'"
                                                x-text="message.time"
                                            ></p>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <div x-show="isThinking" class="flex items-start gap-2.5">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-violet-600 to-brand text-white">
                                    {!! $icon('M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z', 'size-4') !!}
                                </span>
                                <div class="rounded-2xl rounded-bl-md border border-violet-200/60 bg-white px-4 py-3 dark:border-violet-500/20 dark:bg-gray-800">
                                    <span class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                        <span class="flex gap-1">
                                            <span class="size-1.5 animate-bounce rounded-full bg-violet-400 [animation-delay:-0.2s]"></span>
                                            <span class="size-1.5 animate-bounce rounded-full bg-brand [animation-delay:-0.1s]"></span>
                                            <span class="size-1.5 animate-bounce rounded-full bg-violet-400"></span>
                                        </span>
                                        {{ __('Assistant is thinking…') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <footer class="ai-support-composer relative shrink-0 border-t border-gray-200/80 bg-white/95 p-2 backdrop-blur-md sm:p-4 dark:border-white/10 dark:bg-gray-900/95">
                        <form x-on:submit.prevent="send()" class="mx-auto flex max-w-3xl flex-col gap-1.5 sm:gap-2">
                            <p x-show="errorMessage" x-text="errorMessage" class="text-sm text-red-600 dark:text-red-400"></p>
                            <div class="flex items-end gap-2 rounded-2xl border border-gray-200/80 bg-gray-50/90 p-1.5 shadow-inner ring-1 ring-violet-500/5 sm:p-2 dark:border-white/10 dark:bg-gray-950/60">
                                <label class="min-w-0 flex-1">
                                    <span class="sr-only">{{ __('Ask the assistant') }}</span>
                                    <textarea
                                        x-model="draft"
                                        rows="1"
                                        :disabled="isThinking"
                                        x-on:keydown.enter.prevent="if (! $event.shiftKey) send()"
                                        placeholder="{{ __('Ask about POS, stock, purchases, reports…') }}"
                                        class="max-h-32 min-h-[2.75rem] w-full resize-none border-0 bg-transparent px-2 py-2.5 text-base text-gray-900 placeholder:text-gray-400 focus:ring-0 disabled:opacity-60 sm:max-h-36 sm:py-2 sm:text-sm dark:text-white"
                                    ></textarea>
                                </label>
                                <button
                                    type="submit"
                                    class="inline-flex size-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-violet-600 to-brand text-white shadow-md transition active:scale-[0.97] hover:opacity-95 focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:size-auto sm:px-4 sm:py-2.5 dark:focus:ring-offset-gray-900"
                                    :disabled="draft.trim() === '' || isThinking"
                                    aria-label="{{ __('Send') }}"
                                >
                                    <span class="hidden sm:inline">{{ __('Send') }}</span>
                                    {!! $icon('M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5', 'size-5') !!}
                                </button>
                            </div>
                            <p class="hidden text-[10px] leading-relaxed text-gray-400 sm:block">
                                {{ __('AI can make mistakes. Confirm important figures in your reports.') }}
                            </p>
                            <p class="text-center text-[10px] text-gray-400 sm:hidden">
                                {{ __('AI can make mistakes.') }}
                            </p>
                        </form>
                    </footer>
                </div>

                <div x-show="! threadOpen" class="relative hidden flex-1 flex-col items-center justify-center gap-4 px-6 text-center lg:flex">
                    <span class="flex size-24 items-center justify-center rounded-3xl bg-gradient-to-br from-violet-600 via-brand to-amber-400 text-white shadow-xl shadow-brand/20">
                        {!! $icon('M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z', 'size-12') !!}
                    </span>
                    <p class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('Your AI support desk') }}</p>
                    <p class="max-w-md text-sm text-gray-500 dark:text-gray-400">
                        {{ __('Choose a chat from the sidebar or start a new one.') }}
                    </p>
                </div>
            </section>
        </div>
    </div>
</x-filament-panels::page>