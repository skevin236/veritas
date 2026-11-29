import json
import os
import sys

sys.path.insert(0, os.path.join(os.path.dirname(__file__), "..", "ml_engine"))
from predict_api import build_and_train_pipeline

data_path = os.path.join(os.path.dirname(__file__), "..", "ml_engine", "emails_dataset.json")
with open(data_path, "r", encoding="utf-8") as f:
    data = json.load(f)

dataset = data.get("dataset", [])

payment_vectors = [
    # Legitimate payment & gateway URLs
    {"label": "legitimo", "correo": "https://checkout.wompi.co/p/ pago seguro Bancolombia Wompi referencia oficial"},
    {"label": "legitimo", "correo": "https://recarga.nequi.com.co/ recarga oficial Nequi Colombia certificado HTTPS"},
    {"label": "legitimo", "correo": "https://registro.pse.com.co/PSEUserRegister/ debito bancario oficial ACH Colombia PSE"},
    {"label": "legitimo", "correo": "https://checkout.payulatam.com/ppp-web-gateway-payu/ pasarela oficial PayU Latam"},
    {"label": "legitimo", "correo": "https://www.mercadopago.com.co/checkout/ pago protegido Mercado Libre MercadoPago"},
    {"label": "legitimo", "correo": "https://www.bancolombia.com/personas sucursal virtual oficial Bancolombia"},
    {"label": "legitimo", "correo": "https://muisca.dian.gov.co/WebRut portal oficial tributario DIAN Colombia"},
    {"label": "legitimo", "correo": "https://platform.openai.com/account/billing factura oficial ChatGPT Plus OpenAI"},
    {"label": "legitimo", "correo": "https://platzi.com/pagos/ suscripcion oficial Platzi educacion"},
    {"label": "legitimo", "correo": "https://www.buscalibre.com.co/checkout carrito oficial Buscalibre Colombia"},

    # Fraudulent payment & checkout clones
    {"label": "phishing", "correo": "https://wompi-pagos-colombia.xyz/checkout/ ingrese tarjeta cvv para confirmar pago urgente"},
    {"label": "phishing", "correo": "https://nequi-recarga-segura.top/validar clave dinamica nequi desbloqueo cuenta"},
    {"label": "phishing", "correo": "https://pse-bancolombia-verificacion.live/login/ pasarela falsa debito automatico"},
    {"label": "phishing", "correo": "http://185.220.101.5/nequi/pago-pendiente.php ingrese su numero y clave"},
    {"label": "phishing", "correo": "https://payu-factura-pendiente.click/pagar-ahora suplantacion pasarela cobro"},
    {"label": "phishing", "correo": "https://w0mpi-checkout.online/pay/ tarjeta de credito expirada actualizar"},
    {"label": "phishing", "correo": "https://nequ1-colombia-soporte.xyz/premio reclama tu bono nequi ingresando clave"},
    {"label": "phishing", "correo": "https://banc0lombia-pse.shop/sucursal-virtual-personas/ ingrese usuario y clave"},
    {"label": "phishing", "correo": "https://mercadopago-reembolso.vip/confirmar/ valida tus datos bancarios para recibir dinero"},
    {"label": "phishing", "correo": "http://checkout-pagos-dian.ml/embargo/ pague multa coactiva inmediatamente"}
]

existing_texts = {item.get("correo", "").strip() for item in dataset}
added = 0
for vec in payment_vectors:
    if vec["correo"] not in existing_texts:
        dataset.append(vec)
        added += 1

with open(data_path, "w", encoding="utf-8") as f:
    json.dump({"dataset": dataset}, f, ensure_ascii=False, indent=2)

build_and_train_pipeline(dataset)
print(f"Added {added} payment/URL vectors. Total dataset: {len(dataset)}")
