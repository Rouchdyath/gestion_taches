<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        Mot de passe oublié ? Saisissez l’adresse e-mail de votre compte. Nous vous enverrons un lien sécurisé pour le réinitialiser.
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div>
            <x-input-label for="email" value="Adresse e-mail" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                Envoyer le lien
            </x-primary-button>
        </div>
    </form>

    @if(config('mail.default') === 'log')
        <p class="mt-4 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">
            Environnement local : aucun email n’est envoyé dans une boîte réelle. Le lien est inscrit dans <code>storage/logs/laravel.log</code>. Configurez un serveur SMTP pour recevoir les emails.
        </p>
    @endif
</x-guest-layout>
