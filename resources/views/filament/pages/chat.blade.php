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

        #ai-support-app .ai-support-reply {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }

        #ai-support-app .ai-support-reply p {
            margin: 0;
        }

        #ai-support-app .ai-support-reply-heading {
            margin-top: 0.35rem;
            font-weight: 700;
            color: inherit;
        }

        #ai-support-app .ai-support-reply-heading:first-child {
            margin-top: 0;
        }

        #ai-support-app .ai-support-reply ol,
        #ai-support-app .ai-support-reply ul {
            margin: 0.15rem 0 0.15rem 1.15rem;
            padding: 0;
        }

        #ai-support-app .ai-support-reply ol {
            list-style: decimal;
        }

        #ai-support-app .ai-support-reply ul {
            list-style: disc;
        }

        #ai-support-app .ai-support-reply li + li {
            margin-top: 0.25rem;
        }

        #ai-support-app .ai-support-reply a {
            font-weight: 600;
            color: var(--color-brand);
            text-decoration: underline;
            text-underline-offset: 0.15em;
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
                    @js('অ্যাকাউন্ট ব্যালেন্স কত?'),
                ],
                init() {
                    this.scrollToBottom();
                    this.focusComposer();
                },
                resizeComposer() {
                    const element = this.$refs.composer;

                    if (! element) {
                        return;
                    }

                    element.style.height = 'auto';
                    element.style.height = `${Math.min(element.scrollHeight, 144)}px`;
                },
                focusComposer() {
                    this.$nextTick(() => {
                        this.$refs.composer?.focus();
                        this.resizeComposer();
                    });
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
                    this.focusComposer();
                },
                async startNewChat() {
                    this.threadOpen = true;
                    await this.$wire.startNewChat();
                    this.syncFromWire();
                    this.scrollToBottom();
                    this.focusComposer();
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
                    const escaped = String(text ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;');

                    const bold = (value) => value.replace(/\*\*(.+?)\*\*/g, '<strong class="font-semibold">$1</strong>');
                    const youtubeHref = 'https:\\/\\/(?:www\\.)?youtube\\.com\\/(?:watch\\?v=[A-Za-z0-9_-]{11}|playlist\\?list=PLHJ39EM4tonc)';
                    const panelLink = (value) => bold(value)
                        .replace(/\[([^\]]+)\]\((\/user(?:\/[A-Za-z0-9_\-\/\.\?\=\&%;]+)?)\)/g, '<a href="$2">$1</a>')
                        .replace(new RegExp('\\[([^\\]]+)\\]\\((' + youtubeHref + ')\\)', 'g'), '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>')
                        .replace(/(^|[\s>])(\/user(?:\/[A-Za-z0-9_\-\/\.\?\=\&%;]+)?)/g, '$1<a href="$2">$2</a>')
                        .replace(new RegExp('(^|[\\s>])(' + youtubeHref + ')', 'g'), '$1<a href="$2" target="_blank" rel="noopener noreferrer">$2</a>');
                    const html = [];
                    let listType = null;

                    const closeList = () => {
                        if (listType === 'ol') {
                            html.push('</ol>');
                        }

                        if (listType === 'ul') {
                            html.push('</ul>');
                        }

                        listType = null;
                    };

                    escaped.split('\n').forEach((line) => {
                        const heading = line.match(/^#{1,3}\s+(.+)$/) || line.match(/^\*\*(.+?)\*\*$/);
                        const ordered = line.match(/^\d+\.\s+(.+)$/);
                        const unordered = line.match(/^[-*]\s+(.+)$/);

                        if (heading) {
                            closeList();
                            html.push(`<p class="ai-support-reply-heading">${panelLink(heading[1])}</p>`);

                            return;
                        }

                        if (ordered) {
                            if (listType !== 'ol') {
                                closeList();
                                html.push('<ol>');
                                listType = 'ol';
                            }

                            html.push(`<li>${panelLink(ordered[1])}</li>`);

                            return;
                        }

                        if (unordered) {
                            if (listType !== 'ul') {
                                closeList();
                                html.push('<ul>');
                                listType = 'ul';
                            }

                            html.push(`<li>${panelLink(unordered[1])}</li>`);

                            return;
                        }

                        closeList();

                        if (line.trim() === '') {
                            return;
                        }

                        html.push(`<p>${panelLink(line)}</p>`);
                    });

                    closeList();

                    return html.join('');
                },
                usePrompt(text) {
                    this.draft = text;
                    this.send();
                },
                async send() {
                    const text = this.draft.trim();

                    if (text === '' || (! this.threadOpen) || this.isThinking || {{ (int) $aiCredit }} < 1) {
                        return;
                    }

                    this.isThinking = true;
                    this.draft = '';
                    this.resizeComposer();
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
                        this.focusComposer();
                    }
                },
            };
        };
    </script>

    <div
        id="ai-support-app"
        x-data="aiSupportChat()"
        x-cloak
        class="ai-support-touch mx-auto flex w-full max-w-[120rem] flex-col"
    >
        <div
            id="ai-support-shell"
            class="relative isolate flex min-h-0 overflow-hidden rounded-xl border border-gray-200 bg-white max-lg:-mx-1 max-lg:rounded-lg sm:max-lg:mx-0 dark:border-white/10 dark:bg-gray-900"
        >
            <aside
                class="flex min-h-0 w-full flex-col border-r border-gray-200 bg-gray-50 max-lg:absolute max-lg:inset-0 max-lg:z-10 lg:relative lg:w-80 dark:border-white/10 dark:bg-gray-950"
                :class="threadOpen ? 'max-lg:hidden lg:flex' : 'flex'"
            >
                <div class="flex shrink-0 flex-col gap-2 border-b border-gray-200 p-3 dark:border-white/10">
                    <button
                        type="button"
                        x-on:click="startNewChat()"
                        class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-brand px-3 py-2 text-sm font-semibold text-white transition hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2 dark:focus:ring-offset-gray-900"
                    >
                        {!! $icon('M12 4.5v15m7.5-7.5h-15', 'size-4') !!}
                        {{ __('New chat') }}
                    </button>
                    <label class="relative block">
                        <span class="sr-only">{{ __('Search chats') }}</span>
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-9 items-center justify-center text-gray-400">
                            {!! $icon('m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z', 'size-4') !!}
                        </span>
                        <input
                            type="search"
                            x-model="query"
                            placeholder="{{ __('Search chats…') }}"
                            class="block w-full rounded-lg border border-gray-200 bg-white py-2 pr-3 pl-9 text-sm text-gray-900 placeholder:text-gray-400 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20 dark:border-white/10 dark:bg-gray-900 dark:text-white"
                        />
                    </label>
                </div>

                <ul class="min-h-0 flex-1 overflow-y-auto overscroll-y-contain p-2 pb-[max(0.5rem,env(safe-area-inset-bottom))]">
                    <template x-for="conversation in filteredConversations" :key="conversation.id">
                        <li>
                            <button
                                type="button"
                                x-on:click="selectConversation(conversation.id)"
                                class="flex w-full flex-col gap-0.5 rounded-lg px-3 py-2.5 text-left transition"
                                :class="conversationId === conversation.id
                                    ? 'bg-white ring-1 ring-gray-200 dark:bg-gray-800 dark:ring-white/10'
                                    : 'hover:bg-white/80 dark:hover:bg-white/5'"
                            >
                                <span class="flex items-baseline justify-between gap-2">
                                    <span class="truncate text-sm font-medium text-gray-900 dark:text-white" x-text="conversation.title"></span>
                                    <span class="shrink-0 text-[10px] text-gray-400" x-text="conversation.time"></span>
                                </span>
                                <span class="line-clamp-1 text-xs text-gray-500 dark:text-gray-400" x-text="conversation.preview"></span>
                            </button>
                        </li>
                    </template>
                    <li x-show="conversations.length === 0" class="px-3 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                        {{ __('No chats') }}
                    </li>
                </ul>
            </aside>

            <section
                class="relative flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden bg-white max-lg:absolute max-lg:inset-0 max-lg:z-20 dark:bg-gray-900"
                :class="threadOpen ? 'flex' : 'max-lg:hidden lg:flex'"
            >
                <div x-show="threadOpen" class="relative flex min-h-0 flex-1 flex-col">
                    <header class="shrink-0 border-b border-gray-200 bg-white px-2 py-2 sm:px-4 dark:border-white/10 dark:bg-gray-900">
                        <div class="flex items-center gap-2 sm:gap-3">
                            <button
                                type="button"
                                class="-ml-1 flex size-10 shrink-0 items-center justify-center rounded-lg text-gray-600 active:bg-gray-100 lg:hidden dark:text-gray-300 dark:active:bg-white/10"
                                x-on:click="closeThread()"
                                aria-label="{{ __('Back to chats') }}"
                            >
                                {!! $icon('M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18') !!}
                            </button>

                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand text-white">
                                {!! $icon('M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z', 'size-5') !!}
                            </span>

                            <p class="min-w-0 flex-1 truncate text-sm font-semibold text-gray-900 dark:text-white">{{ __('Stora Assistant') }}</p>

                            <span class="shrink-0 text-xs font-medium text-gray-500 dark:text-gray-400">
                                {{ __('AI credit') }}: {{ $aiCredit }}
                            </span>

                            <a
                                href="{{ $whatsappUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-600 transition hover:bg-gray-50 sm:size-auto sm:gap-2 sm:px-3 sm:py-2 sm:text-xs sm:font-medium dark:border-white/10 dark:text-gray-300 dark:hover:bg-white/5"
                            >
                                {!! $icon('M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z', 'size-5') !!}
                                <span class="hidden sm:inline">{{ __('Support') }}</span>
                                <span class="sr-only sm:hidden">{{ __('Talk to a human') }}</span>
                            </a>
                        </div>
                    </header>

                    <div
                        x-ref="threadScroll"
                        class="relative min-h-0 flex-1 overflow-y-auto overscroll-y-contain px-3 py-4 sm:px-6 sm:py-5"
                    >
                        <div class="mx-auto flex max-w-3xl flex-col gap-4">
                            <div x-show="showWelcome" class="flex flex-wrap gap-2">
                                <template x-for="prompt in prompts" :key="prompt">
                                    <button
                                        type="button"
                                        x-on:click="usePrompt(prompt)"
                                        class="rounded-full border border-gray-200 bg-white px-3 py-1.5 text-left text-xs font-medium text-gray-700 transition hover:border-brand/40 hover:text-brand-ink dark:border-white/10 dark:bg-gray-800 dark:text-gray-200"
                                        x-text="prompt"
                                    ></button>
                                </template>
                            </div>

                            <template x-for="(message, index) in messages" :key="message.id">
                                <div>
                                    <div x-show="showDateDivider(index)" class="my-1 flex justify-center">
                                        <span class="rounded-full bg-gray-200/80 px-3 py-0.5 text-[10px] font-medium uppercase tracking-wide text-gray-600 dark:bg-white/10 dark:text-gray-400" x-text="message.dateLabel"></span>
                                    </div>

                                    <div class="flex gap-2.5" :class="message.from === 'user' ? 'justify-end' : 'justify-start'">
                                        <span
                                            x-show="message.from === 'ai'"
                                            class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand text-white"
                                        >
                                            {!! $icon('M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z', 'size-4') !!}
                                        </span>

                                        <div class="max-w-[92%] sm:max-w-[75%]">
                                            <div
                                                class="rounded-2xl px-4 py-3 text-sm leading-relaxed"
                                                :class="message.from === 'user'
                                                    ? 'rounded-br-md bg-brand text-white'
                                                    : 'rounded-bl-md border border-gray-200 bg-gray-50 text-gray-800 dark:border-white/10 dark:bg-gray-800 dark:text-gray-100'"
                                            >
                                                <template x-if="message.from === 'ai'">
                                                    <div class="ai-support-reply" x-html="formatMessage(message.text)"></div>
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
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand text-white">
                                    {!! $icon('M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z', 'size-4') !!}
                                </span>
                                <div class="rounded-2xl rounded-bl-md border border-gray-200 bg-gray-50 px-4 py-3 dark:border-white/10 dark:bg-gray-800">
                                    <span class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                        <span class="flex gap-1">
                                            <span class="size-1.5 animate-bounce rounded-full bg-gray-400 [animation-delay:-0.2s]"></span>
                                            <span class="size-1.5 animate-bounce rounded-full bg-brand [animation-delay:-0.1s]"></span>
                                            <span class="size-1.5 animate-bounce rounded-full bg-gray-400"></span>
                                        </span>
                                        {{ __('Thinking…') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <footer class="ai-support-composer relative shrink-0 border-t border-gray-200 bg-white p-2 sm:p-3 dark:border-white/10 dark:bg-gray-900">
                        <form x-on:submit.prevent="send()" class="mx-auto flex max-w-3xl flex-col gap-1.5">
                            <p x-show="errorMessage" x-text="errorMessage" class="text-sm text-red-600 dark:text-red-400"></p>
                            <div class="flex items-end gap-2 rounded-2xl border border-gray-200 bg-white p-1.5 focus-within:border-brand focus-within:ring-2 focus-within:ring-brand/20 dark:border-white/10 dark:bg-gray-950">
                                <label class="min-w-0 flex-1">
                                    <span class="sr-only">{{ __('Ask the assistant') }}</span>
                                    <textarea
                                        x-ref="composer"
                                        x-model="draft"
                                        rows="1"
                                        :disabled="isThinking || {{ (int) $aiCredit }} < 1"
                                        x-on:input="resizeComposer()"
                                        x-on:keydown.enter.prevent="if (! $event.shiftKey) send()"
                                        placeholder="{{ __('Ask a question…') }}"
                                        class="max-h-36 min-h-11 w-full resize-none border-0 bg-transparent px-3 py-2.5 text-base text-gray-900 placeholder:text-gray-400 focus:ring-0 focus:outline-none disabled:opacity-60 sm:text-sm dark:text-white"
                                    ></textarea>
                                </label>
                                <button
                                    type="submit"
                                    class="mb-0.5 inline-flex size-10 shrink-0 items-center justify-center gap-2 rounded-xl bg-brand text-white transition hover:bg-brand-hover focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40 sm:size-auto sm:px-3.5 sm:py-2 dark:focus:ring-offset-gray-900"
                                    :disabled="draft.trim() === '' || isThinking || {{ (int) $aiCredit }} < 1"
                                    aria-label="{{ __('Send') }}"
                                >
                                    <span class="hidden sm:inline">{{ __('Send') }}</span>
                                    {!! $icon('M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5', 'size-5') !!}
                                </button>
                            </div>
                        </form>
                    </footer>
                </div>

                <div x-show="! threadOpen" class="relative hidden flex-1 items-center justify-center px-6 text-center lg:flex">
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Select a chat') }}</p>
                </div>
            </section>
        </div>
    </div>
</x-filament-panels::page>