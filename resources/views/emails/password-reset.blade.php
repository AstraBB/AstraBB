Hallo {{ $user->name }},

du hast auf {{ $boardTitle }} das Zurücksetzen deines Passworts angefordert.

Öffne den folgenden Link, um ein neues Passwort zu vergeben (60 Minuten gültig):
{{ $resetUrl }}

Falls du diese Anfrage nicht gestellt hast, kannst du diese E-Mail einfach ignorieren – dein Passwort bleibt unverändert.

Viele Grüße
{{ $boardTitle }}
