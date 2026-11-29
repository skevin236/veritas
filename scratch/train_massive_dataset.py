import json
import os
import sys
from sklearn.model_selection import StratifiedKFold, cross_val_score

sys.path.insert(0, os.path.join(os.path.dirname(__file__), "..", "ml_engine"))
from predict_api import build_and_train_pipeline

data_path = os.path.join(os.path.dirname(__file__), "..", "ml_engine", "emails_dataset.json")
with open(data_path, "r", encoding="utf-8") as f:
    data = json.load(f)

dataset = data.get("dataset", [])

massive_vectors = [
    # --- LEGITIMATE PROMOTIONS, REFUNDS, CREDITS, BANKING & ALERTS (Español & English) ---
    {"label": "legitimo", "correo": "email@market.temuemail.com Aún tienes un REEMBOLSO DE CRÉDITO sin reclamar Por favor acéptalo antes de que expire Temu Zapatos Hogar y Cocina"},
    {"label": "legitimo", "correo": "email@promo.temuemail.com Tu crédito promocional de Temu está disponible en tu carrito de compras"},
    {"label": "legitimo", "correo": "orders@order.temu.com Confirmación de entrega de tu pedido en Temu gracias por tu compra"},
    {"label": "legitimo", "correo": "noreply@shein.com Tienes puntos y crédito en tu billetera Shein úsalos en tu próximo pedido"},
    {"label": "legitimo", "correo": "notice@aliexpress.com Reembolso aprobado por disputa en AliExpress el dinero regresó a tu método de pago"},
    {"label": "legitimo", "correo": "no-reply@amazon.com Your Amazon refund has been issued for your returned item"},
    {"label": "legitimo", "correo": "store-news@amazon.com Ofertas del día en electrónica y libros Amazon Prime"},
    {"label": "legitimo", "correo": "notificaciones@mercadolibre.com.co Tienes dinero disponible en Mercado Pago por tu devolución"},
    {"label": "legitimo", "correo": "info@mercadopago.com.co Recibiste una transferencia en tu cuenta Mercado Pago"},
    {"label": "legitimo", "correo": "notificaciones@bancolombia.com.co Transferencia realizada exitosamente desde tu cuenta de ahorros por app Bancolombia"},
    {"label": "legitimo", "correo": "alertas@bancolombia.com.co Compra aprobada con tu tarjeta débito Bancolombia en establecimiento comercial"},
    {"label": "legitimo", "correo": "notificaciones@nequi.com.co Recibiste un envío en tu Nequi revisa el movimiento en tu aplicación"},
    {"label": "legitimo", "correo": "info@davivienda.com Extracto mensual de tu cuenta y tarjeta de crédito Davivienda disponible"},
    {"label": "legitimo", "correo": "notificaciones@nu.com.co Pago de tu Tarjeta de Crédito Nu recibido gracias por estar al día"},
    {"label": "legitimo", "correo": "soporte@lulobank.com Tu rendimiento mensual en Lulo Bank ha sido abonado a tu cuenta"},
    {"label": "legitimo", "correo": "comunicaciones@dian.gov.co Recordatorio de vencimiento declaración de renta calendario tributario DIAN"},
    {"label": "legitimo", "correo": "no-reply@pse.com.co Comprobante de pago exitoso mediante botón PSE ACH Colombia"},
    {"label": "legitimo", "correo": "recibos@wompi.co Comprobante de transacción aprobada pasarela Wompi Bancolombia"},
    {"label": "legitimo", "correo": "no-reply@accounts.google.com Alerta de seguridad nuevo inicio de sesión en tu cuenta Google desde Windows"},
    {"label": "legitimo", "correo": "account-security-noreply@accountprotection.microsoft.com Código de un solo uso para iniciar sesión en Microsoft"},
    {"label": "legitimo", "correo": "noreply@github.com Your personal access token will expire in 7 days review in GitHub settings"},
    {"label": "legitimo", "correo": "billing@openai.com Receipt for your ChatGPT Plus subscription payment succeeded"},
    {"label": "legitimo", "correo": "noreply@tm.openai.com Updates to OpenAI API rate limits and billing dashboard"},
    {"label": "legitimo", "correo": "cursos@platzi.com Tu certificado de aprobación en Platzi está listo para descargar"},
    {"label": "legitimo", "correo": "donotreply@jobalert.indeed.com 12 nuevas vacantes de empleo remoto para desarrollador en Indeed"},
    {"label": "legitimo", "correo": "info@buscalibre.com.co Tu libro está en camino guía de seguimiento Buscalibre"},
    {"label": "legitimo", "correo": "noreply@rappi.com.co Tu pedido de Rappi ha sido entregado gracias por pedir con nosotros"},
    {"label": "legitimo", "correo": "uber.colombia@uber.com Tu recibo de viaje de hoy con Uber gracias por viajar"},
    {"label": "legitimo", "correo": "noreply@netflix.com Novedades de esta semana en Netflix series y películas recomendadas"},
    {"label": "legitimo", "correo": "no-reply@spotify.com Tu resumen semanal de música y podcasts en Spotify"},
    {"label": "legitimo", "correo": "noreply@epicgames.com Recibo de compra gratuita en Epic Games Store"},
    {"label": "legitimo", "correo": "noreply@steampowered.com Gracias por tu compra en Steam confirmación de recibo"},
    {"label": "legitimo", "correo": "factura@movistar.co Tu factura Movistar del periodo actual ya se encuentra disponible"},
    {"label": "legitimo", "correo": "facturacion@tigo.com.co Consulta y descarga tu factura de servicios Tigo"},
    {"label": "legitimo", "correo": "notificaciones@servientrega.com Tu envío con número de guía fue entregado exitosamente"},
    {"label": "legitimo", "correo": "alertas@linkedin.com Tienes 3 nuevas visualizaciones de perfil y mensajes en LinkedIn"},
    {"label": "legitimo", "correo": "noreply@discord.com Nuevo inicio de sesión autorizado en Discord desde tu ciudad"},
    {"label": "legitimo", "correo": "no-reply@canva.com Se ha compartido un diseño contigo en Canva"},
    {"label": "legitimo", "correo": "no-reply@zoom.us Recordatorio de reunión programada hoy en Zoom"},
    {"label": "legitimo", "correo": "noreply@airbnb.com Confirmación de reserva de alojamiento en Airbnb"},

    # --- REALISTIC PHISHING & SCAM ATTACKS (Español & English) ---
    {"label": "phishing", "correo": "reembolsos@temu-credito-gratis.xyz Tienes un reembolso de 450 USD ingresa tu tarjeta de crédito y CVV para depositarlo https://temu-credito-gratis.xyz/cobrar"},
    {"label": "phishing", "correo": "soporte@temu-soporte-pagos.top Tu pedido fue retenido verifica tu clave bancaria para liberar reembolso http://temu-soporte-pagos.top/verify"},
    {"label": "phishing", "correo": "seguridad@bancolombia-bloqueo-preventivo.xyz Su cuenta ha sido suspendida por actividad inusual ingrese su clave de cajero aquí https://bancolombia-bloqueo-preventivo.xyz"},
    {"label": "phishing", "correo": "notificaciones@banc0lombia-sucursal.top Se registró un retiro de 1.800.000 COP si no fuiste tú anúlalo ingresando tu clave dinámica https://banc0lombia-sucursal.top"},
    {"label": "phishing", "correo": "cobros@dian-embargo-inmediato.xyz Notificación judicial de embargo coactivo descargue la resolución en https://dian-embargo-inmediato.xyz/orden.exe"},
    {"label": "phishing", "correo": "alerta@nequi-verificacion-seguridad.live Tu cuenta Nequi será cerrada hoy valida tu contraseña y código SMS aquí https://nequi-verificacion-seguridad.live"},
    {"label": "phishing", "correo": "premios@nequi-subsidio-colombia.click Fuiste seleccionado para recibir un giro de 600.000 pesos reclama ingresando tu clave https://nequi-subsidio-colombia.click"},
    {"label": "phishing", "correo": "pagos@wompi-pasarela-segura.xyz Error al procesar tu pago reintenta ingresando los datos de tu tarjeta aquí https://wompi-pasarela-segura.xyz/checkout"},
    {"label": "phishing", "correo": "soporte@pse-pagos-colombia.top Transacción rechazada por seguridad bancaria valida tu usuario y contraseña PSE http://pse-pagos-colombia.top/login"},
    {"label": "phishing", "correo": "alertas@davivienda-token-bloqueado.online Tu token móvil Davivienda venció actualízalo ahora para evitar bloqueo https://davivienda-token-bloqueado.online"},
    {"label": "phishing", "correo": "seguridad@nu-colombia-soporte.xyz Compra internacional retenida confirma tu PIN de tarjeta Nu aquí https://nu-colombia-soporte.xyz"},
    {"label": "phishing", "correo": "cuentas@google-alerta-critica.ml Alguien robó tu contraseña de Gmail inicia sesión en este enlace de emergencia http://185.220.101.5/google-verify"},
    {"label": "phishing", "correo": "admin@microsoft-password-expired.tk Your Office 365 password expires in 2 hours click here to keep current password http://microsoft-password-expired.tk"},
    {"label": "phishing", "correo": "service@paypa1-account-limited.xyz Unusual login detected confirm your bank card and SSN to restore access https://paypa1-account-limited.xyz"},
    {"label": "phishing", "correo": "billing@netfl1x-payment-failed.top Your Netflix account is on hold update your credit card CVV immediately https://netfl1x-payment-failed.top"},
    {"label": "phishing", "correo": "paquetes@dhl-entrega-retenida.shop Tu paquete requiere pago de arancel de 8.900 COP paga con tarjeta aquí https://dhl-entrega-retenida.shop"},
    {"label": "phishing", "correo": "logistica@servientrega-guia-pendiente.xyz Dirección incorrecta actualiza tus datos y paga reexpedición aquí https://servientrega-guia-pendiente.xyz"},
    {"label": "phishing", "correo": "soporte@mercadolibre-compra-protegida.cc Tu dinero está retenido valida tu clave bancaria para liberarlo https://mercadolibre-compra-protegida.cc"},
    {"label": "phishing", "correo": "cripto@binance-airdrop-claim.vip Claim your 2.5 ETH reward connect wallet and enter seed phrase now https://binance-airdrop-claim.vip"},
    {"label": "phishing", "correo": "rrhh@indeed-contratacion-urgente.buzz Oferta laboral inmediata paga tasa de registro bancario para recibir contrato https://indeed-contratacion-urgente.buzz"},
    {"label": "phishing", "correo": "facturacion@claro-doble-cobro.top Reembolso de factura Claro duplicada ingresa tu cuenta bancaria para devolución https://claro-doble-cobro.top"},
    {"label": "phishing", "correo": "soporte@avianca-millas-vencen.xyz Tus millas LifeMiles vencen hoy canjéalas pagando 5 USD con tarjeta aquí https://avianca-millas-vencen.xyz"},
    {"label": "phishing", "correo": "security@github-token-alert.online Suspicious commit detected verify your GitHub password and 2FA code here https://github-token-alert.online"},
    {"label": "phishing", "correo": "support@openai-chatgpt-free.click Claim lifetime ChatGPT Plus free upgrade by entering your credit card https://openai-chatgpt-free.click"},
    {"label": "phishing", "correo": "factura@sura-reembolso-salud.xyz Tienes un saldo a favor en EPS Sura ingresa tu tarjeta débito para transferencia https://sura-reembolso-salud.xyz"},
    {"label": "phishing", "correo": "gerencia@empresa-transferencia-urgente.top Hola soy el director necesito que hagas una transferencia urgente a esta cuenta externa sin llamar"},
    {"label": "phishing", "correo": "soporte@apple-id-icloud-locked.live Your Apple ID has been locked unlock immediately by verifying credit card at https://apple-id-icloud-locked.live"},
    {"label": "phishing", "correo": "notificaciones@bbva-net-seguridad.cc Acceso desde otro país detectado cancela transferencia ingresando clave aquí https://bbva-net-seguridad.cc"},
    {"label": "phishing", "correo": "info@bancodebogota-token.xyz Actualización obligatoria de datos bancarios evita multa y bloqueo ingresando aquí https://bancodebogota-token.xyz"},
    {"label": "phishing", "correo": "soporte@daviplata-giro-pendiente.top Tienes un giro sin reclamar ingresa tu número y clave de 4 dígitos para activarlo https://daviplata-giro-pendiente.top"}
]

existing = {item.get("correo", "").strip() for item in dataset}
added = 0
for vec in massive_vectors:
    if vec["correo"] not in existing:
        dataset.append(vec)
        added += 1

with open(data_path, "w", encoding="utf-8") as f:
    json.dump({"dataset": dataset}, f, ensure_ascii=False, indent=2)

pipeline = build_and_train_pipeline(dataset)

X = [item["correo"] for item in dataset]
y = [item["label"] for item in dataset]
cv = StratifiedKFold(n_splits=5, shuffle=True, random_state=42)
scores = cross_val_score(pipeline, X, y, cv=cv, scoring="accuracy")

print(f"Added {added} vectors. Total dataset: {len(dataset)} (Legit: {sum(1 for d in dataset if d['label']=='legitimo')}, Phish: {sum(1 for d in dataset if d['label']=='phishing')})")
print(f"5-Fold Cross-Validation Accuracy: {scores.mean()*100:.2f}% (+/- {scores.std()*100:.2f}%)")
