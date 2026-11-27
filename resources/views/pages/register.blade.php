{{-- Porte de src/pages/public/RegisterPage.tsx.
     Cadastro fictício: o Laravel grava a sessão e leva direto para a administração. --}}
@php
    $input = 'h-11 w-full rounded-lg border border-themed bg-gray-50 px-3 text-sm text-body outline-none focus:border-brand-300 focus-ring dark:bg-gray-900';
@endphp
<x-layout.blank :pageTitle="$pageTitle ?? null">
    <div x-data="{ loading: false }">
        <x-ui.auth-shell title="$t('auth.registerTitle')" subtitle="$t('auth.registerSubtitle')">
            <form method="POST" action="{{ route('register.submit') }}" class="space-y-4" @submit="loading = true">
                @csrf
                <div>
                    <label class="mb-2 block text-sm font-medium text-heading" for="reg-name"
                        x-text="$t('auth.name')"></label>
                    <input id="reg-name" name="name" required value="{{ old('name') }}" class="{{ $input }}" />
                    @error('name')
                        <p class="mt-1 text-xs text-error-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-heading" for="reg-email"
                        x-text="$t('auth.email')"></label>
                    <input id="reg-email" name="email" type="email" required value="{{ old('email') }}"
                        class="{{ $input }}" />
                    @error('email')
                        <p class="mt-1 text-xs text-error-500">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-medium text-heading" for="reg-password"
                        x-text="$t('auth.password')"></label>
                    <input id="reg-password" name="password" type="password" required placeholder="••••••••"
                        class="{{ $input }}" />
                    @error('password')
                        <p class="mt-1 text-xs text-error-500">{{ $message }}</p>
                    @enderror
                </div>
                <label class="flex items-center gap-2 text-sm text-body">
                    <input type="checkbox" required class="h-4 w-4 rounded border-themed accent-brand-500" />
                    <span x-text="$t('auth.terms')"></span>
                </label>
                <button type="submit" :disabled="loading"
                    class="flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-brand-500 text-sm font-medium text-white transition hover:bg-brand-600 focus-ring disabled:opacity-60">
                    <template x-if="loading">
                        <span class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
                    </template>
                    <template x-if="!loading">
                        <span class="flex items-center gap-2">
                            <x-icon name="check" :size="18" />
                            <span x-text="$t('auth.registerCta')"></span>
                        </span>
                    </template>
                </button>
            </form>

            <x-slot:footer>
                <span x-text="$t('auth.hasAccount')"></span>
                <a href="{{ route('login') }}" class="font-medium text-brand-500 hover:text-brand-600"
                    x-text="$t('auth.loginLink')"></a>
            </x-slot:footer>
        </x-ui.auth-shell>
    </div>
</x-layout.blank>
