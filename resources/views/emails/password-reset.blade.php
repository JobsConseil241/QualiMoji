<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>{{ $orgName }}</title></head>
<body style="margin:0; padding:32px 12px; background-color:#f4f4f5; font-family:'Segoe UI', Roboto, Arial, sans-serif; color:#1e293b;">
    <div style="max-width:560px; margin:0 auto; background-color:#ffffff; border-top:6px solid {{ $brandColor }}; padding:32px;">
        <h1 style="font-size:20px; margin:0 0 20px;">{{ $orgName }}</h1>
        <p style="font-size:15px; line-height:1.6;">Bonjour {{ $fullName }},</p>
        <p style="font-size:15px; line-height:1.6;">Vous avez demandé à changer votre mot de passe. Ce lien est valable {{ $minutes }} minutes :</p>
        <p style="margin:24px 0;"><a href="{{ $resetUrl }}" style="color:#1e293b; font-size:15px; font-weight:600; border:2px solid {{ $brandColor }}; border-radius:8px; padding:12px 24px; text-decoration:none; display:inline-block;">Choisir un nouveau mot de passe</a></p>
        <p style="font-size:13px; line-height:1.6; color:#64748b;">Si vous n'avez rien demandé, ignorez cet e-mail : votre mot de passe ne change pas.</p>
    </div>
</body>
</html>
