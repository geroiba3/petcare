<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title>{{ $titulo }}</title></head>
<body style="margin:0;padding:0;background:#f6f6f6;font-family:Arial,Helvetica,sans-serif;color:#333;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f6f6;padding:24px 0;">
<tr><td align="center">
  <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:8px;overflow:hidden;max-width:96%;">
    <tr><td style="background:#ff7a1a;padding:18px 28px;color:#ffffff;font-size:22px;font-weight:bold;">🐾 PetCare</td></tr>
    <tr><td style="padding:28px;">
      <h2 style="margin:0 0 14px;font-size:20px;color:#222;">{{ $titulo }}</h2>
      <p style="margin:0 0 14px;line-height:1.5;">Hola {{ $nombre }},</p>
      @foreach($lineas as $linea)
        <p style="margin:0 0 12px;line-height:1.5;">{{ $linea }}</p>
      @endforeach

      @if(!empty($detalle))
        <table role="presentation" width="100%" cellpadding="6" cellspacing="0" style="margin:16px 0;background:#fff7f0;border-radius:6px;">
          @foreach($detalle as $etiqueta => $valor)
            <tr>
              <td style="width:36%;color:#777;font-size:14px;">{{ $etiqueta }}</td>
              <td style="font-size:14px;font-weight:bold;">{{ $valor }}</td>
            </tr>
          @endforeach
        </table>
      @endif

      @if($boton && $enlace)
        <p style="margin:22px 0 6px;">
          <a href="{{ $enlace }}" style="background:#ff7a1a;color:#ffffff;text-decoration:none;padding:10px 20px;border-radius:6px;font-weight:bold;display:inline-block;">{{ $boton }}</a>
        </p>
      @endif
    </td></tr>
    <tr><td style="padding:14px 28px;background:#fafafa;color:#999;font-size:12px;">
      Recibís este correo porque tenés una cuenta en PetCare. Si no reconocés esta actividad, ignoralo.
    </td></tr>
  </table>
</td></tr>
</table>
</body>
</html>
