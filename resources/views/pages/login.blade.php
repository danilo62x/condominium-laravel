{{-- Porte de src/pages/public/LoginPage.tsx.
     Aqui o envio é de verdade: o formulário posta para o Laravel, que grava a
     sessão e redireciona. A autenticação é fictícia — qualquer e-mail e senha
     não vazios entram, e a conta sugerida é sindico@portaria.com / demo123. --}}
@php
    $input = 'h-11 w-full rounded-lg border border-themed bg-gray-50 text-sm text-body outline-none focus:border-brand-300 focus-ring dark:bg-gray-900';
    $demoEmail = \App\Support\MockUsers::DEMO_EMAIL;
    $demoPassword = \App\Support\MockUsers::DEMO_PASSWORD;
@endphp
<x-layout.blank :pageTitle="$pageTitle ?? null">
    <div x-data="loginPage()">
        <x-ui.auth-shell title="$t('auth.loginTitle')" subtitle="$t('auth.loginSubtitle')">
            <form method="POST" action="{{ route('login.submit') }}" class="space-y-5" @submit="loading = true">
                @csrf
                @if (request('redirect'))
                    <input type="hidden" name="redirect" value="{{ request('redirect') }}" />
                @endif

                <div>
                    <label class="mb-2 block text-sm font-medium text-heading" for="email"
                        x-text="$t('auth.email')"></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                            <x-icon name="mail" :size="18" />
                        </span>
                        <input id="email" name="email" type="email" required x-model="email"
                            placeholder="{{ $demoEmail }}" class="{{ $input }} pl-10 pr-3" />
                    </div>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-heading" for="password"
                        x-text="$t('auth.password')"></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                            <x-icon name="lock" :size="18" />
                        </span>
                        <input id="password" name="password" :type="showPassword ? 'text' : 'password'" required
                            x-model="password" placeholder="••••••••" class="{{ $input }} pl-10 pr-10" />
                        <button type="button" @click="showPassword = !showPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                            <x-ui.icon-dyn expr="showPassword ? 'eye-off' : 'eye'" :names="['eye-off', 'eye']" :size="18" />
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="flex items-center gap-2 text-body">
                        <input type="checkbox" x-model="remember" class="h-4 w-4 rounded border-themed accent-brand-500" />
                        <span x-text="$t('auth.remember')"></span>
                    </label>
                    <span class="font-medium text-brand-500" x-text="$t('auth.forgot')"></span>
                </div>

                <button type="submit" :disabled="loading"
                    class="flex h-11 w-full items-center justify-center rounded-lg bg-brand-500 text-sm font-medium text-white shadow-theme-xs transition hover:bg-brand-600 focus-ring disabled:cursor-not-allowed disabled:opacity-60">
                    <template x-if="loading">
                        <span class="flex items-center gap-2">
                            <span class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
                            <span x-text="$t('auth.loggingIn')"></span>
                        </span>
                    </template>
                    <template x-if="!loading">
                        <span x-text="$t('auth.loginCta')"></span>
                    </template>
                </button>

                @if ($errors->any())
                    <p class="rounded-lg bg-error-50 px-4 py-2 text-center text-sm text-error-600 dark:bg-error-500/15 dark:text-error-500"
                        x-text="$t('auth.loginError')"></p>
                @endif
            </form>

            <div class="mt-6 rounded-lg border border-dashed border-themed bg-gray-50/60 p-3 text-xs text-muted dark:bg-gray-900/40">
                <p class="font-medium text-body" x-text="$t('auth.demoTitle')"></p>
                <p>{{ $demoEmail }} / {{ $demoPassword }}</p>
                <p class="mt-0.5" x-text="$t('auth.demoHint')"></p>
            </div>

            <x-slot:footer>
                <span x-text="$t('auth.noAccount')"></span>
                <a href="{{ route('register') }}" class="font-medium text-brand-500 hover:text-brand-600"
                    x-text="$t('auth.registerCta')"></a>
            </x-slot:footer>
        </x-ui.auth-shell>
    </div>

    @push('scripts')
        <script>
            function loginPage() {
                return {
                    // A tela já vem preenchida com a conta de demonstração.
                    email: CD.demo.email,
                    password: CD.demo.password,
                    showPassword: false,
                    remember: true,
                    loading: false,
                };
            }
        </script>
    @endpush
</x-layout.blank>
