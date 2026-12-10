<x-admin-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-lg font-bold text-foreground">Droits d'accès</h1>
            <p class="text-xs text-muted-foreground hidden sm:block">
                Habilitations par groupe pour {{ $user->name }}
            </p>
        </div>
    </x-slot>

    @php $checked = old('permissions', $assignedPermissions ?? []); @endphp

    <div class="max-w-4xl space-y-6">
        @if (session('error'))
            <div class="rounded-xl bg-destructive/10 border border-destructive/30 px-4 py-3 text-sm font-medium text-destructive">
                {{ session('error') }}
            </div>
        @endif

        <x-ui.card class="bg-background">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <p class="text-sm font-bold text-foreground">{{ $user->name }}</p>
                    <p class="text-xs text-muted-foreground">{{ $user->email }} · Rôle : {{ $user->roles->first()?->name ?? 'Aucun' }}</p>
                </div>
                @if ($user->hasRole('admin'))
                    <x-ui.badge variant="primary">Administrateur : accès complet automatique</x-ui.badge>
                @endif
            </div>
        </x-ui.card>

        <form
            method="POST"
            action="{{ route('admin.users.permissions.update', $user) }}"
            x-data="{
                presets: @js($presets),
                count: 0,
                perms() { return Array.from(this.$el.querySelectorAll('[data-perm]')); },
                inGroup(key) { return this.perms().filter((cb) => cb.dataset.permGroup === key); },
                toggleGroup(key, value) { this.inGroup(key).forEach((cb) => cb.checked = value); this.syncAll(); },
                syncAll() {
                    Array.from(this.$el.querySelectorAll('[data-group-parent]')).forEach((parent) => {
                        const boxes = this.inGroup(parent.dataset.groupParent);
                        const n = boxes.filter((cb) => cb.checked).length;
                        parent.checked = boxes.length > 0 && n === boxes.length;
                        parent.indeterminate = n > 0 && n < boxes.length;
                    });
                    this.count = this.perms().filter((cb) => cb.checked).length;
                },
                applyPreset(name) {
                    const list = this.presets[name] || [];
                    this.perms().forEach((cb) => cb.checked = list.includes(cb.value));
                    this.syncAll();
                },
                clearAll() { this.perms().forEach((cb) => cb.checked = false); this.syncAll(); }
            }"
            x-init="syncAll()"
            class="space-y-5"
        >
            @csrf
            @method('PUT')

            @error('permissions') <p class="text-xs font-medium text-destructive">{{ $message }}</p> @enderror
            @error('permissions.*') <p class="text-xs font-medium text-destructive">{{ $message }}</p> @enderror

            <!-- Profils rapides -->
            <x-ui.card class="bg-background" padding="p-4 sm:p-5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-muted-foreground mr-1">Profil rapide</span>
                    @foreach ($presets as $presetName => $list)
                        <button type="button" @click="applyPreset(@js($presetName))"
                            class="px-3 py-1.5 rounded-full border border-border text-xs font-semibold text-foreground hover:border-brand hover:text-primary transition">
                            {{ $presetName }}
                        </button>
                    @endforeach
                    <button type="button" @click="clearAll()" class="px-3 py-1.5 text-xs font-semibold text-destructive hover:underline">
                        Tout décocher
                    </button>
                    <span class="ml-auto text-xs text-muted-foreground">
                        <span x-text="count" class="font-bold text-foreground"></span> droit(s) sélectionné(s)
                    </span>
                </div>
            </x-ui.card>

            @foreach ($permissionGroups as $groupKey => $group)
                <x-ui.card class="bg-background" padding="p-5 sm:p-6">
                    <div class="pb-3 mb-3 border-b border-border flex items-start justify-between gap-4">
                        <label class="inline-flex items-start gap-3 cursor-pointer">
                            <input type="checkbox"
                                data-group-parent="{{ $groupKey }}"
                                @change="toggleGroup(@js($groupKey), $event.target.checked)"
                                class="mt-1 rounded border-border text-primary focus:ring-brand w-4 h-4">
                            <span>
                                <span class="block text-base font-bold text-foreground">{{ $group['label'] }}</span>
                                <span class="block text-xs text-muted-foreground">{{ $group['description'] }}</span>
                            </span>
                        </label>
                        <span class="text-xs font-medium text-muted-foreground shrink-0">
                            {{ count($group['permissions']) }} action(s)
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3 pl-1 sm:pl-7">
                        @foreach ($group['permissions'] as $permKey => $permLabel)
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="checkbox"
                                    name="permissions[]"
                                    value="{{ $permKey }}"
                                    data-perm
                                    data-perm-group="{{ $groupKey }}"
                                    @checked(in_array($permKey, $checked, true))
                                    @change="syncAll()"
                                    class="mt-0.5 rounded border-border text-primary focus:ring-brand">
                                <span class="text-sm text-foreground leading-snug">
                                    {{ $permLabel }}
                                    <span class="block text-[11px] font-mono text-muted-foreground">{{ $permKey }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </x-ui.card>
            @endforeach

            <div class="flex items-center justify-end gap-3">
                <x-ui.button :href="route('admin.users.index')" variant="outline" size="md">Annuler</x-ui.button>
                <x-ui.button type="submit" variant="primary" size="md">Enregistrer les droits d'accès</x-ui.button>
            </div>
        </form>
    </div>
</x-admin-layout>