import json
import os

json_path = os.path.join(os.path.dirname(__file__), "..", "config", "threat_intelligence_global.json")

with open(json_path, "r", encoding="utf-8") as f:
    data = json.load(f)

existing_brands = {m["dominio_oficial"].lower(): m for m in data.get("marcas_blancas", [])}

extra_brands = [
    {"nombre": "Temu", "dominio_oficial": "temu.com", "dominios_secundarios": ["order.temu.com", "temuemail.com", "sales.temuemail.com", "mail.temu.com", "promo.temuemail.com"], "categoria": "Comercio Electrónico", "palabras_clave_alerta": "pedido, reembolso, envio"},
    {"nombre": "Shein", "dominio_oficial": "shein.com", "dominios_secundarios": ["shein.com.mx", "mail.shein.com", "edm.shein.com"], "categoria": "Comercio Electrónico", "palabras_clave_alerta": "orden, envio"},
    {"nombre": "AliExpress", "dominio_oficial": "aliexpress.com", "dominios_secundarios": ["mail.aliexpress.com", "notice.aliexpress.com"], "categoria": "Comercio Electrónico", "palabras_clave_alerta": "pedido, disputa"},
    {"nombre": "eBay", "dominio_oficial": "ebay.com", "dominios_secundarios": ["ebay.es", "reply.ebay.com"], "categoria": "Comercio Electrónico", "palabras_clave_alerta": "order, bid"},
    {"nombre": "Nu Colombia / Nubank", "dominio_oficial": "nu.com.co", "dominios_secundarios": ["nubank.com.co", "nubank.com.br", "sou.nu"], "categoria": "Banca & Fintech Colombia", "palabras_clave_alerta": "tarjeta, extracto, cajita"},
    {"nombre": "Lulo Bank", "dominio_oficial": "lulobank.com", "dominios_secundarios": ["lulo.com", "lulo.co"], "categoria": "Banca & Fintech Colombia", "palabras_clave_alerta": "cuenta, bolsillo"},
    {"nombre": "RappiPay", "dominio_oficial": "rappipay.co", "dominios_secundarios": ["rappipay.com"], "categoria": "Banca & Fintech Colombia", "palabras_clave_alerta": "rappicard, pago"},
    {"nombre": "Movii", "dominio_oficial": "movii.com.co", "dominios_secundarios": [], "categoria": "Banca & Fintech Colombia", "palabras_clave_alerta": "recarga, giro"},
    {"nombre": "Dale!", "dominio_oficial": "dale.com.co", "dominios_secundarios": [], "categoria": "Banca & Fintech Colombia", "palabras_clave_alerta": "transferencia"},
    {"nombre": "Bold", "dominio_oficial": "bold.co", "dominios_secundarios": [], "categoria": "Pasarelas de Pago", "palabras_clave_alerta": "datafono, venta"},
    {"nombre": "Claro Colombia", "dominio_oficial": "claro.com.co", "dominios_secundarios": ["miclaro.com.co"], "categoria": "Telecomunicaciones", "palabras_clave_alerta": "factura, plan"},
    {"nombre": "Movistar Colombia", "dominio_oficial": "movistar.co", "dominios_secundarios": ["telefonica.com"], "categoria": "Telecomunicaciones", "palabras_clave_alerta": "factura, linea"},
    {"nombre": "Tigo Colombia", "dominio_oficial": "tigo.com.co", "dominios_secundarios": ["une.net.co"], "categoria": "Telecomunicaciones", "palabras_clave_alerta": "factura"},
    {"nombre": "WOM Colombia", "dominio_oficial": "wom.co", "dominios_secundarios": [], "categoria": "Telecomunicaciones", "palabras_clave_alerta": "factura"},
    {"nombre": "Sura / EPS Sura", "dominio_oficial": "epssura.com", "dominios_secundarios": ["sura.com", "segurossura.com.co"], "categoria": "Salud & Seguros", "palabras_clave_alerta": "cita, poliza"},
    {"nombre": "Avianca", "dominio_oficial": "avianca.com", "dominios_secundarios": ["lifemiles.com"], "categoria": "Aerolíneas & Viajes", "palabras_clave_alerta": "vuelo, check-in"},
    {"nombre": "LATAM Airlines", "dominio_oficial": "latamairlines.com", "dominios_secundarios": ["latam.com"], "categoria": "Aerolíneas & Viajes", "palabras_clave_alerta": "vuelo, reserva"},
    {"nombre": "Booking.com", "dominio_oficial": "booking.com", "dominios_secundarios": ["mailer.booking.com"], "categoria": "Aerolíneas & Viajes", "palabras_clave_alerta": "reserva"},
    {"nombre": "Disney+", "dominio_oficial": "disneyplus.com", "dominios_secundarios": ["mail.disneyplus.com"], "categoria": "Streaming & Entretenimiento", "palabras_clave_alerta": "suscripcion"},
    {"nombre": "Max / HBO", "dominio_oficial": "max.com", "dominios_secundarios": ["hbomax.com"], "categoria": "Streaming & Entretenimiento", "palabras_clave_alerta": "suscripcion"},
    {"nombre": "Epic Games", "dominio_oficial": "epicgames.com", "dominios_secundarios": ["acct.epicgames.com"], "categoria": "Gaming & Software", "palabras_clave_alerta": "receipt, 2fa"},
    {"nombre": "Riot Games", "dominio_oficial": "riotgames.com", "dominios_secundarios": ["mail.riotgames.com"], "categoria": "Gaming & Software", "palabras_clave_alerta": "valorant, league"},
    {"nombre": "PlayStation", "dominio_oficial": "playstation.com", "dominios_secundarios": ["sony.com"], "categoria": "Gaming & Software", "palabras_clave_alerta": "psn, receipt"},
    {"nombre": "Nintendo", "dominio_oficial": "nintendo.com", "dominios_secundarios": ["accounts.nintendo.com"], "categoria": "Gaming & Software", "palabras_clave_alerta": "eshop"},
    {"nombre": "Instagram", "dominio_oficial": "instagram.com", "dominios_secundarios": ["mail.instagram.com"], "categoria": "Redes Sociales", "palabras_clave_alerta": "security"},
    {"nombre": "Facebook", "dominio_oficial": "facebookmail.com", "dominios_secundarios": ["facebook.com"], "categoria": "Redes Sociales", "palabras_clave_alerta": "security"}
]

for b in extra_brands:
    dom = b["dominio_oficial"].lower()
    if dom in existing_brands:
        sec = set(existing_brands[dom].get("dominios_secundarios", []))
        sec.update(b["dominios_secundarios"])
        existing_brands[dom]["dominios_secundarios"] = sorted(list(sec))
    else:
        existing_brands[dom] = b

# Ensure temuemail.com is also registered as top-level brand
if "temuemail.com" not in existing_brands:
    existing_brands["temuemail.com"] = {
        "nombre": "Temu Mail Official",
        "dominio_oficial": "temuemail.com",
        "dominios_secundarios": ["sales.temuemail.com", "promo.temuemail.com"],
        "categoria": "Comercio Electrónico",
        "palabras_clave_alerta": "reembolso, pedido"
    }

data["marcas_blancas"] = list(existing_brands.values())
data["version"] = "3.2-enterprise"
data["actualizado"] = "2026-11-27"

with open(json_path, "w", encoding="utf-8") as f:
    json.dump(data, f, ensure_ascii=False, indent=2)

print(f"Total marcas_blancas in JSON: {len(data['marcas_blancas'])}")
