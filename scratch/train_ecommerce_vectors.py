import json
import os
import sys

sys.path.insert(0, os.path.join(os.path.dirname(__file__), "..", "ml_engine"))
from predict_api import build_and_train_pipeline

data_path = os.path.join(os.path.dirname(__file__), "..", "ml_engine", "emails_dataset.json")
with open(data_path, "r", encoding="utf-8") as f:
    data = json.load(f)

dataset = data.get("dataset", [])

new_vectors = [
    # Legitimate e-commerce, refunds, promos, and notifications (prevents false positives!)
    {"label": "legitimo", "correo": "email@sales.temuemail.com Recibirás un reembolso por tu pago Obtén tu Tarjeta de Crédito De Reembolso Zapatos Hogar y Cocina Electrónica Belleza y Salud Temu"},
    {"label": "legitimo", "correo": "orders@order.temu.com El estado de envío de tu pedido de Temu se actualizó Actualización del estado del envío actualizaciones de seguimiento recientes"},
    {"label": "legitimo", "correo": "promo@promo.temuemail.com Cupón de descuento especial en Temu ofertas en hogar y tecnología envío gratis"},
    {"label": "legitimo", "correo": "noreply@shein.com Tu pedido de Shein ha sido enviado consulta el número de rastreo en la app oficial"},
    {"label": "legitimo", "correo": "no-reply@amazon.com.co Reembolso procesado para tu devolución el monto se verá reflejado en tu tarjeta de crédito en 3 a 5 días"},
    {"label": "legitimo", "correo": "notificaciones@mercadolibre.com.co Tu devolución fue aprobada ya tienes tu dinero disponible en Mercado Pago"},
    {"label": "legitimo", "correo": "info@buscalibre.com.co Confirmación de compra y factura electrónica de tus libros en Buscalibre"},
    {"label": "legitimo", "correo": "notificaciones@nu.com.co Extracto mensual de tu Tarjeta de Crédito Nu disponible para consulta en la app"},
    {"label": "legitimo", "correo": "noreply@rappi.com.co Tu reembolso de RappiCréditos fue aplicado exitosamente por tu último pedido"},
    {"label": "legitimo", "correo": "factura@claro.com.co Ya está disponible tu factura Claro del mes puedes pagarla desde Mi Claro App"},
    {"label": "legitimo", "correo": "notificaciones@avianca.com Tu check-in para el vuelo de mañana está habilitado descarga tu pase de abordar"},
    {"label": "legitimo", "correo": "noreply@netflix.com Confirmación de pago mensual de tu suscripción Netflix Estándar"},
    {"label": "legitimo", "correo": "billing@spotify.com Tu recibo de Spotify Premium ha sido generado exitosamente"},
    {"label": "legitimo", "correo": "noreply@steam.com Gracias por tu compra en Steam recibo de transacción"},
    {"label": "legitimo", "correo": "no-reply@accounts.google.com Alerta de seguridad crítica se inició sesión en tu cuenta de Google desde un nuevo dispositivo"},
    {"label": "legitimo", "correo": "billing@openai.com Your OpenAI invoice is now available for ChatGPT Plus view usage and billing"},
    {"label": "legitimo", "correo": "cursos@platzi.com Continúa aprendiendo en Platzi nuevos cursos de ciberseguridad y desarrollo web"},
    {"label": "legitimo", "correo": "donotreply@jobalert.indeed.com Nuevas ofertas de empleo en Colombia que coinciden con tu perfil profesional"},
    {"label": "legitimo", "correo": "comunicaciones@dian.gov.co Constancia de actualización del Registro Único Tributario RUT en portal Muisca"},
    {"label": "legitimo", "correo": "notificaciones@bancolombia.com.co Comprobante de transferencia exitosa desde tu cuenta de ahorros"},

    # Real phishing & fake refund / fake payment attacks (prevents false negatives!)
    {"label": "phishing", "correo": "soporte@temu-reembolso-colombia.xyz Reclama tu reembolso pendiente ingresando los 16 dígitos de tu tarjeta y CVV ahora https://temu-reembolso-colombia.xyz/tarjeta"},
    {"label": "phishing", "correo": "alerta@banc0lombia-seguridad.top Su cuenta bancaria será bloqueada en 2 horas confirme su clave dinámica aquí https://banc0lombia-seguridad.top/login"},
    {"label": "phishing", "correo": "notificaciones@dian-coactivo-colombia.xyz Mandamiento de embargo preventivo de cuentas bancarias descargue citación judicial https://dian-coactivo-colombia.xyz/descargar"},
    {"label": "phishing", "correo": "premios@nequi-bono-regalo.live Ganaste un bono de 500.000 pesos en Nequi ingresa tu número y clave para retirar https://nequi-bono-regalo.live/retirar"},
    {"label": "phishing", "correo": "pagos@wompi-verificacion-cobro.xyz Tu pago fue rechazado actualiza tu tarjeta de crédito inmediatamente https://wompi-verificacion-cobro.xyz/pay"},
    {"label": "phishing", "correo": "seguridad@pse-debito-alerta.click Se detectó un cobro no autorizado cancela la transacción ingresando tu usuario bancario https://pse-debito-alerta.click"},
    {"label": "phishing", "correo": "facturacion@netflix-pago-suspendido.online Tu suscripción de Netflix fue suspendida actualiza tu método de pago aquí http://netflix-pago-suspendido.online/card"},
    {"label": "phishing", "correo": "envios@servientrega-aduana-pago.top Tu paquete está retenido paga 12.500 COP de impuesto aduanero en http://servientrega-aduana-pago.top"},
    {"label": "phishing", "correo": "admin@microsoft-365-expira.ml Tu contraseña de correo corporativo expira hoy haz clic para mantener la misma clave http://185.220.101.5/owa"},
    {"label": "phishing", "correo": "reembolso@amazon-devolucion-urgente.cc Error en tu tarjeta confirma tu PIN bancario para recibir tu reembolso https://amazon-devolucion-urgente.cc/pin"},
    {"label": "phishing", "correo": "soporte@nu-tarjeta-bloqueada.xyz Detectamos compra sospechosa en Nu verifica tu clave de 4 dígitos para no bloquear tarjeta"},
    {"label": "phishing", "correo": "alerts@paypa1-resolution-center.com Your PayPal account has been permanently limited verify your SSN and bank login immediately"},
    {"label": "phishing", "correo": "verify@openai-billing-update.top Your ChatGPT Plus subscription failed update credit card CVV to keep access"},
    {"label": "phishing", "correo": "empleo@indeed-oferta-vip.buzz Trabajo remoto gana 800 USD diarios deposita primero para activar tu cuenta bancaria"},
    {"label": "phishing", "correo": "seguridad@davivienda-clave-virtual.tk Alerta de transferencia pendiente anula el movimiento ingresando tu clave virtual"}
]

existing = {item.get("correo", "").strip() for item in dataset}
added = 0
for vec in new_vectors:
    if vec["correo"] not in existing:
        dataset.append(vec)
        added += 1

with open(data_path, "w", encoding="utf-8") as f:
    json.dump({"dataset": dataset}, f, ensure_ascii=False, indent=2)

build_and_train_pipeline(dataset)
print(f"Added {added} vectors. Total dataset: {len(dataset)}")
