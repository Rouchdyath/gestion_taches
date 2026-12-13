@extends('layouts.app')

@section('content')
<div class="px-8 py-8 max-w-3xl">

    <h1 class="text-2xl font-bold text-gray-800 mb-1">Mon profil</h1>
    <p class="text-sm text-gray-500 mb-8">Gère tes informations personnelles et ta sécurité</p>

    <div class="space-y-6">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
            @include('profile.partials.update-password-form')
        </div>

        <div class="bg-white rounded-xl border border-red-100 shadow-sm p-6">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</div>
@endsection