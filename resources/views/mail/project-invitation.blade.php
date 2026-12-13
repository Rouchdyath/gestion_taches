<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
</head>
<body>
    <h1>Invitation au projet {{ $invitation->project->name }}</h1>
    <p>{{ $invitation->inviter->name }} vous invite à rejoindre ce projet.</p>
    <p><a href="{{ $acceptUrl }}">Accepter l’invitation</a></p>
    <p>Ce lien expire dans 7 jours.</p>
</body>
</html>
