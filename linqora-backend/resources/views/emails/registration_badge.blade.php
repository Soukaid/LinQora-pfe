<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #eee; border-radius: 10px; }
        .header { text-align: center; margin-bottom: 30px; }
        .badge { background: #4361EE; color: white; padding: 30px; border-radius: 15px; text-align: center; margin: 20px 0; }
        .qr-code { background: white; padding: 10px; display: inline-block; margin-top: 15px; }
        .footer { font-size: 12px; color: #777; text-align: center; margin-top: 30px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Confirmation d'inscription</h1>
            <p>Bonjour {{ $registration->first_name }}, votre inscription est confirmée !</p>
        </div>

        <div class="badge">
            <h2>{{ $registration->event->title }}</h2>
            <p>{{ $registration->first_name }} {{ $registration->last_name }}</p>
            <p><strong>Type de billet :</strong> {{ $registration->ticket_type }}</p>
            
            <div class="qr-code">
                <!-- On affiche le QR code sous forme de texte UUID pour le moment -->
                <p style="color: black; font-size: 10px; margin: 0;">Badge ID :</p>
                <code style="color: black;">{{ $registration->codeQr }}</code>
            </div>
        </div>

        <p><strong>Détails de l'événement :</strong></p>
        <ul>
            <li><strong>Date :</strong> {{ $registration->event->dateDebut->format('d/m/Y H:i') }}</li>
            <li><strong>Lieu :</strong> {{ $registration->event->location }}</li>
        </ul>

        <p>Présentez ce badge (ou l'ID ci-dessus) à l'entrée pour valider votre présence.</p>

        <div class="footer">
            <p>Cet email a été envoyé par LinQora.</p>
        </div>
    </div>
</body>
</html>
