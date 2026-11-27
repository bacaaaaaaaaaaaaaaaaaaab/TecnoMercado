<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notificación de TecnoMercado</title>
</head>
<body style="margin: 0; padding: 24px; font-family: Arial, sans-serif; color: #222;">
    <div style="max-width: 600px; margin: 0 auto;">
        <h1 style="font-size: 24px;">TecnoMercado</h1>

        <p>Hola, {{ $nombre }}.</p>

        <p>Has recibido una nueva notificación:</p>

        <div style="padding: 16px; background-color: #f3f4f6; border-radius: 8px;">
            <p style="margin: 0;">{{ $notificacion->mensaje }}</p>
        </div>

        <p style="margin-top: 24px; color: #666; font-size: 13px;">
            Este correo fue generado automáticamente por TecnoMercado.
        </p>
    </div>
</body>
</html>