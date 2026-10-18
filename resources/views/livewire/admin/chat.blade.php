<div class="space-y-5" wire:poll.5s>

    {{-- Page header --}}
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm px-5 py-4 flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[22px]">forum</span>
        </div>
        <div class="min-w-0">
            <h1 class="text-xl font-black text-gray-900 tracking-tight">Team Chat</h1>
            <p class="text-xs text-gray-500">Message teammates, create groups and mention orders with #</p>
        </div>
    </div>

    <div class="flex h-[calc(100vh-14rem)] min-h-[480px] bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">

        {{-- ═════════ Conversation list ═════════ --}}
        <aside class="{{ $active ? 'hidden md:flex' : 'flex' }} w-full md:w-80 lg:w-96 flex-shrink-0 flex-col border-r border-gray-100">

            <div class="px-4 py-3.5 border-b border-gray-100 flex items-center justify-between gap-2">
                <h2 class="text-sm font-black text-gray-900 flex items-center gap-2">
                    <span class="material-symbols-outlined text-gray-500 text-[20px]">chat</span>
                    Conversations
                </h2>
                <div class="flex items-center gap-1.5">
                    @if ($canStartDirect)
                        <button type="button" wire:click="openModal('direct')"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold bg-primary-600 hover:bg-primary-700 text-white shadow-sm transition">
                            <span class="material-symbols-outlined text-[15px]">add</span> Chat
                        </button>
                    @endif
                    @if ($canCreateGroup)
                        <button type="button" wire:click="openModal('group')"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold bg-primary-50 hover:bg-primary-100 text-primary-600 transition">
                            <span class="material-symbols-outlined text-[15px]">groups</span> Group
                        </button>
                    @endif
                </div>
            </div>

            <div class="flex-1 overflow-y-auto divide-y divide-gray-50">
                @forelse ($conversations as $conv)
                    @php
                        $convName = $chat->conversationName($conv, $me->id);
                        $isActive = $active && $active->id === $conv->id;
                    @endphp
                    <button type="button" wire:key="conv-{{ $conv->id }}" wire:click="selectConversation({{ $conv->id }})"
                            class="w-full text-left px-4 py-3 flex items-center gap-3 hover:bg-gray-50 transition {{ $isActive ? 'bg-primary-50/60' : '' }}">
                        @if ($conv->isGroup())
                            <div class="w-10 h-10 rounded-full flex-shrink-0 flex items-center justify-center bg-primary-100 text-primary-700">
                                <span class="material-symbols-outlined text-[20px]">groups</span>
                            </div>
                        @else
                            <div class="w-10 h-10 rounded-full flex-shrink-0 flex items-center justify-center text-xs font-bold text-white bg-gradient-to-tr from-primary-600 to-primary-400 shadow-sm">
                                {{ $chat->initials($convName) }}
                            </div>
                        @endif
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-bold text-gray-900 truncate">{{ $convName }}</p>
                                @if ($conv->latestMessage)
                                    <span class="text-[11px] text-gray-400 font-medium flex-shrink-0">{{ $conv->latestMessage->created_at->diffForHumans(null, true, true) }}</span>
                                @endif
                            </div>
                            <div class="flex items-center justify-between gap-2 mt-0.5">
                                <p class="text-xs text-gray-500 truncate">{{ $chat->preview($conv->latestMessage, $conv, $me->id) }}</p>
                                @if ($conv->unread_count > 0)
                                    <span class="flex-shrink-0 inline-flex min-w-[1.25rem] items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-bold leading-none text-white {{ $conv->is_muted ? 'bg-gray-400' : 'bg-primary-600' }}">
                                        {{ $conv->unread_count > 99 ? '99+' : $conv->unread_count }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </button>
                @empty
                    <div class="px-6 py-14 text-center space-y-1">
                        <div class="w-12 h-12 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-2">
                            <span class="material-symbols-outlined text-[26px] text-gray-300">forum</span>
                        </div>
                        <p class="text-sm font-bold text-gray-900">No conversations yet</p>
                        <p class="text-xs text-gray-500">Start a chat with a teammate to get going.</p>
                    </div>
                @endforelse
            </div>
        </aside>

        {{-- ═════════ Thread ═════════ --}}
        <section class="{{ $active ? 'flex' : 'hidden md:flex' }} flex-1 min-w-0 flex-col">
            @if ($active)
                @php $activeName = $chat->conversationName($active, $me->id); @endphp

                {{-- Header --}}
                <div class="px-4 py-3 border-b border-gray-100 flex items-center gap-3">
                    <button type="button" wire:click="closeConversation"
                            class="md:hidden p-1.5 -ml-1 rounded-lg border border-gray-200 hover:bg-gray-100 text-gray-600 transition-colors" aria-label="Back">
                        <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                    </button>

                    @if ($active->isGroup())
                        <div class="w-10 h-10 rounded-full flex-shrink-0 flex items-center justify-center bg-primary-100 text-primary-700">
                            <span class="material-symbols-outlined text-[20px]">groups</span>
                        </div>
                    @else
                        <div class="w-10 h-10 rounded-full flex-shrink-0 flex items-center justify-center text-xs font-bold text-white bg-gradient-to-tr from-primary-600 to-primary-400 shadow-sm">
                            {{ $chat->initials($activeName) }}
                        </div>
                    @endif

                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-black text-gray-900 truncate">{{ $activeName }}</p>
                        @if ($active->isGroup())
                            <p class="text-xs text-gray-500">{{ $active->participants->count() }} members</p>
                        @else
                            <p class="text-xs text-gray-500">Direct message</p>
                        @endif
                    </div>

                    <button type="button" wire:click="toggleMute"
                            title="{{ $active->is_muted ? 'Turn notifications back on' : 'Mute push notifications' }}"
                            class="inline-flex items-center gap-1 px-3 py-2 rounded-lg border text-xs font-bold transition {{ $active->is_muted ? 'bg-gray-100 text-gray-600 border-gray-200' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50' }}">
                        <span class="material-symbols-outlined text-[15px]">{{ $active->is_muted ? 'notifications_off' : 'notifications' }}</span>
                        <span class="hidden sm:inline">{{ $active->is_muted ? 'Unmute' : 'Mute' }}</span>
                    </button>

                    @if ($active->isGroup())
                        <button type="button" wire:click="openModal('settings')"
                                class="inline-flex items-center gap-1 px-3 py-2 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-600 text-xs font-bold transition">
                            <span class="material-symbols-outlined text-[15px]">group</span>
                            <span class="hidden sm:inline">Members</span>
                        </button>
                    @endif
                </div>

                {{-- Messages --}}
                <div wire:key="thread-{{ $active->id }}"
                     x-data="{ stick: true, lightbox: null }"
                     x-on:scroll.passive="stick = ($el.scrollHeight - $el.scrollTop - $el.clientHeight) < 80"
                     x-init="
                        const el = $el;
                        const toBottom = () => { el.scrollTop = el.scrollHeight; };
                        $nextTick(toBottom);
                        new MutationObserver(() => { if (stick) toBottom(); }).observe(el, { childList: true, subtree: true });
                     "
                     class="flex-1 overflow-y-auto px-4 py-4 space-y-3 bg-gray-50 border-y border-gray-100">

                    {{-- Full-size image viewer --}}
                    <div x-show="lightbox" x-cloak style="display: none;"
                         x-transition.opacity
                         x-on:keydown.escape.window="lightbox = null"
                         x-on:click="lightbox = null"
                         class="fixed inset-0 z-[60] bg-black/80 flex items-center justify-center p-4">
                        <button type="button" x-on:click.stop="lightbox = null" aria-label="Close"
                                class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition">
                            <span class="material-symbols-outlined text-[22px]">close</span>
                        </button>
                        <img :src="lightbox" alt="" x-on:click.stop class="max-h-full max-w-full rounded-xl shadow-2xl">
                        <a :href="lightbox" target="_blank" rel="noopener" x-on:click.stop
                           class="absolute bottom-4 left-1/2 -translate-x-1/2 inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition">
                            <span class="material-symbols-outlined text-[16px]">open_in_new</span> Open original
                        </a>
                    </div>

                    @if ($hasMore)
                        <div class="text-center pb-1">
                            <button type="button" wire:click="loadOlder" class="text-xs font-bold text-primary-600 hover:text-primary-700">Load earlier messages</button>
                        </div>
                    @endif

                    @php $prevDate = null; @endphp

                    @forelse ($messages as $m)
                        @php
                            $mine        = $m->user_id === $me->id;
                            $date        = $m->created_at->toDateString();
                            $senderName  = $m->user->name ?? 'Deleted user';
                            $chipSelf    = $mine
                                ? 'inline-block px-1.5 py-0.5 rounded-md text-[11px] font-bold bg-white/25 text-white'
                                : 'inline-block px-1.5 py-0.5 rounded-md text-[11px] font-bold bg-amber-100 text-amber-900';
                            $chipUser    = $mine
                                ? 'inline-block px-1.5 py-0.5 rounded-md text-[11px] font-bold bg-white/20 text-white'
                                : 'inline-block px-1.5 py-0.5 rounded-md text-[11px] font-bold bg-primary-50 text-primary-700';
                            $chipOrder   = $mine
                                ? 'inline-block px-1.5 py-0.5 rounded-md text-[11px] font-bold bg-white/20 text-white hover:bg-white/30'
                                : 'inline-block px-1.5 py-0.5 rounded-md text-[11px] font-bold bg-amber-100 text-amber-800 hover:bg-amber-200';
                        @endphp

                        @if ($date !== $prevDate)
                            <div class="flex items-center gap-3 py-0.5">
                                <span class="flex-1 border-t border-gray-200"></span>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">
                                    {{ $m->created_at->isToday() ? 'Today' : ($m->created_at->isYesterday() ? 'Yesterday' : $m->created_at->format('d M Y')) }}
                                </span>
                                <span class="flex-1 border-t border-gray-200"></span>
                            </div>
                            @php $prevDate = $date; @endphp
                        @endif

                        <div wire:key="msg-{{ $m->id }}" class="group flex items-end gap-2 {{ $mine ? 'justify-end' : 'justify-start' }}">

                            @if (! $mine)
                                <span class="w-7 h-7 rounded-full bg-primary-100 text-primary-700 font-bold flex items-center justify-center text-[10px] shrink-0" title="{{ $senderName }}">
                                    {{ $chat->initials($senderName) }}
                                </span>
                            @endif

                            <div class="max-w-[85%] sm:max-w-[70%] min-w-0">
                                @if (! $mine && $active->isGroup())
                                    <p class="text-[11px] font-black text-gray-700 mb-0.5 ml-1 truncate">{{ $senderName }}</p>
                                @endif

                                <div class="px-3.5 py-2.5 text-sm leading-relaxed break-words shadow-sm
                                            {{ $mine ? 'bg-primary-600 text-white rounded-2xl rounded-br-md' : 'bg-white border border-gray-100 text-gray-800 rounded-2xl rounded-bl-md' }}">
                                    @if ($m->trashed())
                                        <span class="italic opacity-70">This message was deleted</span>
                                    @else
                                        @if ($m->body !== '')
                                            <div>@foreach ($chat->segments($m->body) as $seg)@if ($seg['type'] === 'text'){!! nl2br(e($seg['value'])) !!}@elseif ($seg['type'] === 'user')<span class="{{ $seg['id'] === $me->id ? $chipSelf : $chipUser }}">{{ '@' . $seg['label'] }}</span>@elseif ($seg['type'] === 'order' && $orders->has($seg['id']))<a href="{{ route('admin.orders.show', $seg['id']) }}" title="{{ $orders[$seg['id']]->customer_name }}" class="{{ $chipOrder }}">{{ '#' . $seg['label'] }} · {{ ucfirst(str_replace('_', ' ', (string) $orders[$seg['id']]->status)) }}</a>@else<span class="{{ $chipUser }}">{{ '#' . $seg['label'] }}</span>@endif @endforeach</div>
                                        @endif

                                        @if ($m->attachments->isNotEmpty())
                                            <div class="{{ $m->body !== '' ? 'mt-2' : '' }} space-y-1.5">
                                                @foreach ($m->attachments as $att)
                                                    @if ($att->isImage())
                                                        <button type="button"
                                                                x-on:click="lightbox = '{{ route('admin.chat.attachment', $att) }}'"
                                                                class="block cursor-zoom-in" title="{{ $att->original_name }}">
                                                            <img src="{{ route('admin.chat.attachment', $att) }}" alt="{{ $att->original_name }}" loading="lazy"
                                                                 class="max-h-52 max-w-full rounded-xl bg-white/10 object-cover">
                                                        </button>
                                                    @else
                                                        <a href="{{ route('admin.chat.attachment', $att) }}" target="_blank" rel="noopener"
                                                           class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs font-bold {{ $mine ? 'bg-white/15 text-white hover:bg-white/25' : 'bg-gray-50 text-gray-700 border border-gray-200 hover:bg-gray-100' }}">
                                                            <span class="material-symbols-outlined text-[16px] flex-shrink-0">attach_file</span>
                                                            <span class="truncate">{{ $att->original_name }}</span>
                                                            <span class="opacity-70 font-medium flex-shrink-0">{{ \Illuminate\Support\Number::fileSize($att->size) }}</span>
                                                        </a>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif
                                    @endif
                                </div>

                                <div class="mt-1 px-1 flex items-center gap-2 text-[10px] font-medium text-gray-400 {{ $mine ? 'justify-end' : '' }}">
                                    <span>{{ $m->created_at->format('h:i A') }}</span>
                                    @if ($m->edited_at && ! $m->trashed())
                                        <span>· edited</span>
                                    @endif
                                    @if ($mine && ! $m->trashed() && $canSend)
                                        <span class="hidden group-hover:inline-flex items-center gap-2">
                                            <button type="button" wire:click="startEdit({{ $m->id }})" class="font-bold hover:text-primary-600">Edit</button>
                                            <button type="button" wire:click="deleteMessage({{ $m->id }})" wire:confirm="Delete this message?" class="font-bold hover:text-red-600">Delete</button>
                                        </span>
                                    @endif
                                    @if ($mine && $m->id === $lastOwnId)
                                        <span class="font-bold {{ $seenCount > 0 ? 'text-primary-600' : '' }}">
                                            @if ($seenCount > 0)
                                                {{ $active->isDirect() ? 'Seen' : "Seen by {$seenCount}/{$otherCount}" }}
                                            @else
                                                Sent
                                            @endif
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="h-full flex items-center justify-center">
                            <div class="text-center space-y-1">
                                <span class="material-symbols-outlined text-[28px] text-gray-300">forum</span>
                                <p class="text-xs text-gray-400">No messages yet. Say hello 👋</p>
                            </div>
                        </div>
                    @endforelse
                </div>

                {{-- Errors --}}
                @if ($error || $errors->has('uploads') || $errors->has('uploads.*'))
                    <div class="px-4 py-2 bg-red-50 border-b border-red-100 text-xs font-bold text-red-600 space-y-0.5">
                        @if ($error)<p>{{ $error }}</p>@endif
                        @error('uploads')<p>{{ $message }}</p>@enderror
                        @foreach ($errors->get('uploads.*') as $fileErrors)
                            <p>{{ $fileErrors[0] }}</p>
                        @endforeach
                    </div>
                @endif

                {{-- Composer --}}
                @if ($canSend)
                    <div wire:ignore
                         class="p-3 bg-white relative"
                         x-on:dragenter="onDragEnter($event)"
                         x-on:dragover="onDragOver($event)"
                         x-on:dragleave="onDragLeave($event)"
                         x-on:drop="onDrop($event)"
                         x-on:livewire-upload-start="uploading = true"
                         x-on:livewire-upload-finish="uploading = false"
                         x-on:livewire-upload-error="uploading = false"
                         x-on:chat-edit.window="startEditing($event.detail)"
                         x-on:chat-reset.window="reset()"
                         x-data="{
                            text: '', mentions: [], editing: false, sending: false, uploading: false, files: [], timer: null,
                            dragging: false, dragDepth: 0, notice: '', noticeTimer: null,
                            allowed: ['jpg','jpeg','png','gif','webp','pdf','doc','docx','xls','xlsx','csv','txt','zip'],
                            maxFiles: 5,
                            maxBytes: 10 * 1024 * 1024,
                            s: { open: false, type: '', items: [], index: 0, start: 0, end: 0 },

                            resize() {
                                const el = this.$refs.box;
                                el.style.height = 'auto';
                                el.style.height = Math.min(el.scrollHeight, 112) + 'px';
                            },
                            closeSuggest() { this.s.open = false; this.s.items = []; },
                            flash(message) {
                                this.notice = message;
                                clearTimeout(this.noticeTimer);
                                this.noticeTimer = setTimeout(() => { this.notice = ''; }, 4000);
                            },
                            hasFiles(e) {
                                return Array.from(e.dataTransfer?.types || []).includes('Files');
                            },
                            onDragEnter(e) {
                                if (this.editing || !this.hasFiles(e)) return;
                                e.preventDefault();
                                this.dragDepth++;
                                this.dragging = true;
                            },
                            onDragOver(e) {
                                if (this.editing || !this.hasFiles(e)) return;
                                e.preventDefault();
                                e.dataTransfer.dropEffect = 'copy';
                            },
                            onDragLeave(e) {
                                if (!this.dragging) return;
                                this.dragDepth = Math.max(0, this.dragDepth - 1);
                                if (this.dragDepth === 0) this.dragging = false;
                            },
                            onDrop(e) {
                                this.dragDepth = 0;
                                this.dragging = false;
                                if (this.editing || !this.hasFiles(e)) return;
                                e.preventDefault();
                                this.addFiles(Array.from(e.dataTransfer.files));
                            },
                            onPaste(e) {
                                if (this.editing) return;
                                const pasted = Array.from(e.clipboardData?.files || []).filter(f => f.type.startsWith('image/'));
                                if (pasted.length === 0) return; // plain text paste: let the browser handle it
                                e.preventDefault();
                                const stamp = Date.now();
                                this.addFiles(pasted.map((f, i) => {
                                    const generic = !f.name || f.name.toLowerCase() === 'image.png';
                                    if (!generic) return f;
                                    const ext = (f.type.split('/')[1] || 'png').replace('jpeg', 'jpg');
                                    return new File([f], 'pasted-' + stamp + '-' + (i + 1) + '.' + ext, { type: f.type, lastModified: stamp });
                                }));
                            },
                            addFiles(incoming) {
                                const input = this.$refs.file;
                                if (!input || incoming.length === 0) return;

                                const existing = Array.from(input.files);
                                const dt = new DataTransfer();
                                const seen = new Set();
                                const push = (f) => {
                                    const key = f.name + '|' + f.size + '|' + f.lastModified;
                                    if (seen.has(key)) return;
                                    seen.add(key);
                                    dt.items.add(f);
                                };

                                existing.forEach(push);

                                let problem = '';
                                for (const f of incoming) {
                                    const ext = (f.name.split('.').pop() || '').toLowerCase();
                                    if (!this.allowed.includes(ext)) { problem = f.name + ' is not an allowed file type.'; continue; }
                                    if (f.size > this.maxBytes) { problem = f.name + ' is larger than 10 MB.'; continue; }
                                    if (dt.files.length >= this.maxFiles) { problem = 'You can attach up to ' + this.maxFiles + ' files per message.'; break; }
                                    push(f);
                                }

                                if (problem) this.flash(problem);
                                if (dt.files.length === existing.length) return;

                                input.files = dt.files;
                                // Triggers Livewire's upload (wire:model) and pickFiles() for the previews.
                                input.dispatchEvent(new Event('change', { bubbles: true }));
                            },
                            revokeFiles() {
                                this.files.forEach(f => { if (f.url) URL.revokeObjectURL(f.url); });
                                this.files = [];
                            },
                            pickFiles(e) {
                                this.revokeFiles();
                                this.files = Array.from(e.target.files).map(f => ({
                                    name: f.name,
                                    isImage: f.type.startsWith('image/'),
                                    url: f.type.startsWith('image/') ? URL.createObjectURL(f) : null,
                                }));
                            },
                            reset() {
                                this.text = ''; this.mentions = []; this.editing = false; this.revokeFiles();
                                this.closeSuggest();
                                if (this.$refs.file) this.$refs.file.value = '';
                                this.$nextTick(() => this.resize());
                            },
                            startEditing(detail) {
                                this.text = detail.text || '';
                                this.mentions = detail.mentions || [];
                                this.editing = true;
                                this.revokeFiles();
                                this.$nextTick(() => { this.resize(); this.$refs.box.focus(); });
                            },
                            onInput() {
                                this.resize();
                                const pos = this.$refs.box.selectionStart;
                                const m = this.text.slice(0, pos).match(/(^|\s)([@#])([^\s@#]{0,30})$/);
                                if (!m) { this.closeSuggest(); return; }
                                const type = m[2] === '@' ? 'user' : 'order';
                                const q = m[3];
                                this.s.type = type; this.s.start = pos - q.length - 1; this.s.end = pos;
                                clearTimeout(this.timer);
                                this.timer = setTimeout(async () => {
                                    const items = await this.$wire.searchMentions(type, q);
                                    this.s.items = Array.isArray(items) ? items : [];
                                    this.s.index = 0;
                                    this.s.open = this.s.items.length > 0;
                                }, 200);
                            },
                            pick(item) {
                                const prefix = this.s.type === 'user' ? '@' : '#';
                                const before = this.text.slice(0, this.s.start);
                                const after = this.text.slice(this.s.end);
                                const insert = prefix + item.label + ' ';
                                this.text = before + insert + after;
                                if (!this.mentions.some(m => m.type === this.s.type && m.id === item.id)) {
                                    this.mentions.push({ type: this.s.type, id: item.id, label: item.label });
                                }
                                this.closeSuggest();
                                const caret = (before + insert).length;
                                this.$nextTick(() => { this.$refs.box.focus(); this.$refs.box.setSelectionRange(caret, caret); this.resize(); });
                            },
                            onKey(e) {
                                if (this.s.open) {
                                    if (e.key === 'ArrowDown') { e.preventDefault(); this.s.index = (this.s.index + 1) % this.s.items.length; return; }
                                    if (e.key === 'ArrowUp') { e.preventDefault(); this.s.index = (this.s.index - 1 + this.s.items.length) % this.s.items.length; return; }
                                    if (e.key === 'Enter' || e.key === 'Tab') { e.preventDefault(); this.pick(this.s.items[this.s.index]); return; }
                                    if (e.key === 'Escape') { e.preventDefault(); this.closeSuggest(); return; }
                                }
                                if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); this.send(); }
                            },
                            async send() {
                                if (this.sending || this.uploading) return;
                                if (this.text.trim() === '' && this.files.length === 0) return;
                                this.sending = true;
                                const used = this.mentions.filter(m => this.text.includes((m.type === 'user' ? '@' : '#') + m.label));
                                let ok = false;
                                try { ok = await this.$wire.send(this.text, used); } finally { this.sending = false; }
                                if (ok) this.reset();
                            }
                         }">

                        {{-- Drag & drop overlay --}}
                        <div x-show="dragging" style="display: none;"
                             class="absolute inset-0 z-20 rounded-xl border-2 border-dashed border-primary-400 bg-primary-50/90 flex items-center justify-center gap-2 text-sm font-bold text-primary-700 pointer-events-none">
                            <span class="material-symbols-outlined text-[22px]">upload_file</span>
                            Drop files to attach
                        </div>

                        {{-- Attachment notice --}}
                        <p x-show="notice" x-text="notice" style="display: none;"
                           class="mb-2 px-3 py-1.5 rounded-lg bg-red-50 border border-red-100 text-xs font-bold text-red-600"></p>

                        {{-- Mention suggestions --}}
                        <div x-show="s.open" style="display: none;"
                             class="absolute left-3 right-3 bottom-full mb-1 bg-white border border-gray-100 rounded-xl shadow-xl overflow-hidden z-10 divide-y divide-gray-50">
                            <template x-for="(item, i) in s.items" :key="s.type + item.id">
                                <button type="button" x-on:mousedown.prevent="pick(item)"
                                        :class="i === s.index ? 'bg-primary-50' : 'hover:bg-gray-50'"
                                        class="w-full text-left px-3.5 py-2 flex items-center justify-between gap-3">
                                    <span class="text-sm font-bold text-gray-900 truncate" x-text="(s.type === 'user' ? '@' : '#') + item.label"></span>
                                    <span class="text-xs text-gray-400 truncate" x-text="item.sub"></span>
                                </button>
                            </template>
                        </div>

                        {{-- Editing banner --}}
                        <div x-show="editing" style="display: none;" class="mb-2 flex items-center justify-between px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-800">
                            <span class="font-bold flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">edit</span> Editing message
                            </span>
                            <button type="button" class="font-bold hover:underline" x-on:click="$wire.cancelEdit(); reset()">Cancel</button>
                        </div>

                        {{-- Selected files (with image previews) --}}
                        <div x-show="files.length > 0 && !editing" style="display: none;" class="mb-2 px-3 py-2.5 rounded-xl bg-gray-50 border border-gray-100">
                            <div class="flex flex-wrap gap-2">
                                <template x-for="(f, i) in files" :key="i">
                                    <div class="relative">
                                        <template x-if="f.isImage">
                                            <img :src="f.url" :alt="f.name" class="w-16 h-16 rounded-lg object-cover border border-gray-200 bg-white">
                                        </template>
                                        <template x-if="!f.isImage">
                                            <div class="h-16 max-w-[9rem] px-2.5 rounded-lg border border-gray-200 bg-white flex items-center gap-1.5 text-xs font-bold text-gray-600">
                                                <span class="material-symbols-outlined text-[18px] text-gray-400 shrink-0">description</span>
                                                <span class="truncate" x-text="f.name"></span>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                            <div class="flex items-center justify-between gap-3 mt-2 text-[11px]">
                                <span class="text-gray-500 font-medium" x-text="files.length + (files.length === 1 ? ' file' : ' files') + ' ready to send'"></span>
                                <span x-show="uploading" style="display: none;" class="text-primary-600 font-bold">Uploading…</span>
                                <button type="button" class="font-bold text-red-500 hover:underline"
                                        x-on:click="revokeFiles(); $refs.file.value = ''; $wire.clearUploads()">Remove all</button>
                            </div>
                        </div>

                        <div class="flex items-end gap-2">
                            <label x-show="!editing" class="w-10 h-10 rounded-xl border border-gray-200 text-gray-500 hover:bg-gray-100 hover:text-primary-600 cursor-pointer transition flex-shrink-0 flex items-center justify-center" title="Attach files (max 5, 10 MB each)">
                                <span class="material-symbols-outlined text-[20px]">attach_file</span>
                                <input type="file" multiple x-ref="file" wire:model="uploads" class="hidden"
                                       accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.zip"
                                       x-on:change="pickFiles($event)">
                            </label>

                            <textarea x-ref="box" x-model="text" rows="1" maxlength="4000"
                                      x-on:input="onInput()" x-on:keydown="onKey($event)" x-on:paste="onPaste($event)"
                                      placeholder="Write a message… @ to mention a teammate, # to mention an order"
                                      class="flex-1 min-w-0 px-3.5 py-2.5 text-sm bg-gray-50 border border-gray-200 rounded-xl placeholder:text-gray-400 resize-none max-h-28 focus:outline-none focus:bg-white focus:border-primary-500 focus:ring-1 focus:ring-primary-500 transition"></textarea>

                            <button type="button" x-on:click="send()" :disabled="sending || uploading"
                                    :title="editing ? 'Save changes' : 'Send message'"
                                    class="w-10 h-10 shrink-0 rounded-xl bg-gray-900 hover:bg-gray-800 disabled:opacity-60 text-white shadow-sm transition flex items-center justify-center">
                                <span x-show="!sending && !editing" class="material-symbols-outlined text-[18px]">send</span>
                                <span x-show="!sending && editing" style="display: none;" class="material-symbols-outlined text-[18px]">check</span>
                                <span x-show="sending" style="display: none;" class="material-symbols-outlined text-[18px] animate-spin">progress_activity</span>
                            </button>
                        </div>
                        <p class="text-[10px] text-gray-400 px-1 mt-1.5">Enter to send · Shift+Enter for new line · Paste or drop files to attach</p>
                    </div>
                @else
                    <div class="px-4 py-3 text-xs font-medium text-gray-500 bg-gray-50">
                        You can read this conversation but don't have permission to send messages.
                    </div>
                @endif
            @else
                <div class="flex-1 flex items-center justify-center p-8 text-center">
                    <div class="space-y-1">
                        <div class="w-14 h-14 bg-primary-50 rounded-full flex items-center justify-center mx-auto mb-3">
                            <span class="material-symbols-outlined text-[28px] text-primary-400">forum</span>
                        </div>
                        <p class="text-sm font-black text-gray-900">Select a conversation</p>
                        <p class="text-xs text-gray-500">Pick a chat on the left or start a new one.</p>
                    </div>
                </div>
            @endif
        </section>
    </div>

    {{-- ═════════ Modals ═════════ --}}
    @if ($modal)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40" wire:click.self="closeModal">
            <div class="w-full max-w-md bg-white rounded-2xl shadow-xl overflow-hidden max-h-[90vh] flex flex-col">

                <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-sm font-black text-gray-900 flex items-center gap-2">
                        <span class="material-symbols-outlined text-gray-500 text-[20px]">
                            {{ $modal === 'direct' ? 'person_add' : 'groups' }}
                        </span>
                        @if ($modal === 'direct') Start a chat
                        @elseif ($modal === 'group') New group
                        @else Group members
                        @endif
                    </h3>
                    <button type="button" wire:click="closeModal" class="p-1 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition" aria-label="Close">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <div class="p-5 space-y-3 overflow-y-auto">
                    @if ($error)
                        <p class="text-xs font-bold text-red-600">{{ $error }}</p>
                    @endif

                    {{-- Group name (create) --}}
                    @if ($modal === 'group')
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Group name</label>
                            <input type="text" wire:model="groupName" maxlength="100" placeholder="e.g. Dispatch team"
                                   class="w-full px-3.5 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                            @error('groupName')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                        </div>
                    @endif

                    {{-- Rename (settings) --}}
                    @if ($modal === 'settings' && $canManage)
                        <div>
                            <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-wider mb-1">Group name</label>
                            <div class="flex items-start gap-2">
                                <div class="flex-1">
                                    <input type="text" wire:model="renameValue" maxlength="100"
                                           class="w-full px-3.5 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">
                                    @error('renameValue')<p class="text-red-500 text-xs mt-1 font-bold">{{ $message }}</p>@enderror
                                </div>
                                <button type="button" wire:click="renameGroup" class="px-4 py-2.5 rounded-xl bg-gray-900 hover:bg-gray-800 text-white text-xs font-bold shadow-sm transition">Rename</button>
                            </div>
                        </div>
                    @endif

                    {{-- Current members (settings) --}}
                    @if ($modal === 'settings' && $active)
                        <div class="divide-y divide-gray-50 border border-gray-100 rounded-xl overflow-hidden">
                            @foreach ($active->participants as $p)
                                <div wire:key="member-{{ $p->user_id }}" class="px-3.5 py-2.5 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-8 h-8 rounded-full bg-primary-100 text-primary-700 text-[10px] font-bold flex items-center justify-center shrink-0">
                                            {{ $chat->initials($p->user->name ?? '?') }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-gray-900 truncate">{{ $p->user->name ?? 'Deleted user' }}{{ $p->user_id === $me->id ? ' (you)' : '' }}</p>
                                            @if ($p->role === 'admin')<p class="text-[10px] font-bold uppercase tracking-wider text-primary-600">Group admin</p>@endif
                                        </div>
                                    </div>
                                    @if ($canManage && $p->user_id !== $me->id)
                                        <button type="button" wire:click="removeMember({{ $p->user_id }})" wire:confirm="Remove this member?"
                                                class="text-xs font-bold text-red-500 hover:text-red-700 shrink-0">Remove</button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- People picker --}}
                    @if ($modal !== 'settings' || $canManage)
                        @if ($modal === 'settings')
                            <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider pt-1">Add people</p>
                        @elseif ($modal === 'group')
                            <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider pt-1">Members</p>
                        @endif

                        <input type="text" wire:model.live.debounce.300ms="userSearch" placeholder="Search teammates…"
                               class="w-full px-3.5 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-500">

                        <div class="max-h-60 overflow-y-auto divide-y divide-gray-50 border border-gray-100 rounded-xl">
                            @forelse ($people as $person)
                                @if ($modal === 'direct')
                                    <button type="button" wire:key="person-{{ $person->id }}" wire:click="openDirect({{ $person->id }})"
                                            class="w-full text-left px-3.5 py-2.5 hover:bg-gray-50 flex items-center gap-3 transition">
                                        <span class="w-8 h-8 rounded-full bg-primary-100 text-primary-700 text-[10px] font-bold flex items-center justify-center shrink-0">{{ $chat->initials($person->name) }}</span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-bold text-gray-900 truncate">{{ $person->name }}</span>
                                            <span class="block text-xs text-gray-500 truncate">{{ $person->email }}</span>
                                        </span>
                                    </button>
                                @else
                                    <label wire:key="person-{{ $person->id }}" class="px-3.5 py-2.5 hover:bg-gray-50 flex items-center gap-3 cursor-pointer transition">
                                        @if ($modal === 'group')
                                            <input type="checkbox" wire:model="groupMembers" value="{{ $person->id }}" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                                        @else
                                            <input type="checkbox" wire:model="addMembers" value="{{ $person->id }}" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                                        @endif
                                        <span class="w-8 h-8 rounded-full bg-primary-100 text-primary-700 text-[10px] font-bold flex items-center justify-center shrink-0">{{ $chat->initials($person->name) }}</span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-bold text-gray-900 truncate">{{ $person->name }}</span>
                                            <span class="block text-xs text-gray-500 truncate">{{ $person->email }}</span>
                                        </span>
                                    </label>
                                @endif
                            @empty
                                <p class="px-3.5 py-6 text-center text-xs text-gray-400">No teammates found.</p>
                            @endforelse
                        </div>

                        @if ($modal === 'group')
                            @error('groupMembers')<p class="text-xs font-bold text-red-500">{{ $message }}</p>@enderror
                            <button type="button" wire:click="createGroup" wire:loading.attr="disabled" wire:target="createGroup"
                                    class="w-full py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white text-sm font-bold shadow-sm transition">
                                <span wire:loading.remove wire:target="createGroup">Create group</span>
                                <span wire:loading wire:target="createGroup">Creating…</span>
                            </button>
                        @elseif ($modal === 'settings')
                            <button type="button" wire:click="addGroupMembers" wire:loading.attr="disabled" wire:target="addGroupMembers"
                                    class="w-full py-2.5 rounded-xl bg-primary-600 hover:bg-primary-700 disabled:opacity-60 text-white text-sm font-bold shadow-sm transition">
                                <span wire:loading.remove wire:target="addGroupMembers">Add selected</span>
                                <span wire:loading wire:target="addGroupMembers">Adding…</span>
                            </button>
                        @endif
                    @endif

                    @if ($modal === 'settings')
                        <button type="button" wire:click="leaveGroup" wire:confirm="Leave this group?"
                                class="w-full py-2.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 text-sm font-bold transition">
                            Leave group
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
