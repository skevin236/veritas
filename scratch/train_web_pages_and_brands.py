import json
import os
import sys
from sklearn.model_selection import StratifiedKFold, cross_val_score

sys.path.insert(0, os.path.join(os.path.dirname(__file__), "..", "ml_engine"))
from predict_api import build_and_train_pipeline

json_path = os.path.join(os.path.dirname(__file__), "..", "config", "threat_intelligence_global.json")
with open(json_path, "r", encoding="utf-8") as f:
    intel = json.load(f)

brands = {m["dominio_oficial"].lower(): m for m in intel.get("marcas_blancas", [])}
safe_sites = [
    {"nombre": "YouTube", "dominio_oficial": "youtube.com", "dominios_secundarios": ["youtu.be", "m.youtube.com", "studio.youtube.com"], "categoria": "Streaming & Video"},
    {"nombre": "Twitch", "dominio_oficial": "twitch.tv", "dominios_secundarios": ["m.twitch.tv"], "categoria": "Streaming & Gaming"},
    {"nombre": "TikTok", "dominio_oficial": "tiktok.com", "dominios_secundarios": ["vm.tiktok.com"], "categoria": "Redes Sociales"},
    {"nombre": "Reddit", "dominio_oficial": "reddit.com", "dominios_secundarios": ["old.reddit.com"], "categoria": "Comunidades"},
    {"nombre": "Wikipedia", "dominio_oficial": "wikipedia.org", "dominios_secundarios": ["es.wikipedia.org", "en.wikipedia.org"], "categoria": "Educación"},
    {"nombre": "Stack Overflow", "dominio_oficial": "stackoverflow.com", "dominios_secundarios": ["stackexchange.com"], "categoria": "Desarrollo"},
    {"nombre": "El Tiempo", "dominio_oficial": "eltiempo.com", "dominios_secundarios": [], "categoria": "Noticias Colombia"},
    {"nombre": "Universidad Nacional", "dominio_oficial": "unal.edu.co", "dominios_secundarios": [], "categoria": "Educación"},
    {"nombre": "Universidad de los Andes", "dominio_oficial": "uniandes.edu.co", "dominios_secundarios": [], "categoria": "Educación"}
]
for s in safe_sites:
    d = s["dominio_oficial"]
    if d not in brands:
        brands[d] = s

intel["marcas_blancas"] = list(brands.values())
with open(json_path, "w", encoding="utf-8") as f:
    json.dump(intel, f, ensure_ascii=False, indent=2)

data_path = os.path.join(os.path.dirname(__file__), "..", "ml_engine", "emails_dataset.json")
with open(data_path, "r", encoding="utf-8") as f:
    ds_json = json.load(f)

dataset = ds_json.get("dataset", [])
web_vectors = [
    # Safe websites
    {"label": "legitimo", "correo": "https://www.youtube.com/watch?v=123 YouTube videos música tutoriales streaming oficial HTTPS"},
    {"label": "legitimo", "correo": "https://www.twitch.tv/ Twitch transmisiones en vivo videojuegos"},
    {"label": "legitimo", "correo": "https://www.wikipedia.org/ Wikipedia enciclopedia libre información académica"},
    {"label": "legitimo", "correo": "https://stackoverflow.com/questions/ Stack Overflow programación código PHP Python"},
    {"label": "legitimo", "correo": "https://www.reddit.com/ Reddit foros comunidad tecnología"},
    {"label": "legitimo", "correo": "https://www.tiktok.com/ TikTok videos cortos entretenimiento"},
    {"label": "legitimo", "correo": "https://www.bancolombia.com/personas Bancolombia sucursal virtual oficial HTTPS"},
    {"label": "legitimo", "correo": "https://www.nequi.com.co/ Nequi Colombia maneja tu plata oficial"},
    {"label": "legitimo", "correo": "https://www.dian.gov.co/ DIAN Dirección de Impuestos y Aduanas Nacionales Colombia"},
    {"label": "legitimo", "correo": "https://www.mercadolibre.com.co/ Mercado Libre Colombia compras seguras envío gratis"},
    {"label": "legitimo", "correo": "https://www.temu.com/ Temu compras en línea ofertas hogar tecnología"},
    {"label": "legitimo", "correo": "https://chatgpt.com/ ChatGPT OpenAI asistente de inteligencia artificial"},
    {"label": "legitimo", "correo": "https://github.com/ GitHub repositorios código abierto desarrollo"},
    {"label": "legitimo", "correo": "https://platzi.com/ Platzi cursos online educación tecnología"},
    {"label": "legitimo", "correo": "https://co.indeed.com/ Indeed búsqueda de empleo vacantes Colombia"},

    # Dangerous phishing / malware / scam websites
    {"label": "phishing", "correo": "https://youtube-premio-gratis.xyz/reclamar YouTube ganador iPhone ingresa tarjeta de crédito para envío"},
    {"label": "phishing", "correo": "https://y0utube-verificacion.top/login inicia sesión con tu cuenta Google para no perder canal"},
    {"label": "phishing", "correo": "https://wompi-pagos-colombia.xyz/checkout ingrese número de tarjeta CVV fecha vencimiento"},
    {"label": "phishing", "correo": "https://nequi-recarga-segura.top/validar clave dinámica nequi 4 dígitos desbloqueo"},
    {"label": "phishing", "correo": "http://185.220.101.5/bancolombia/login.php usuario clave cajero sucursal virtual"},
    {"label": "phishing", "correo": "https://dian-coactivo-colombia.xyz/embargo descargue citación judicial pdf.exe"},
    {"label": "phishing", "correo": "https://pse-bancolombia-verificacion.live/ debito automatico seleccione su banco"},
    {"label": "phishing", "correo": "https://temu-credito-gratis.xyz/reembolso ingresa tarjeta bancaria para recibir dinero"},
    {"label": "phishing", "correo": "https://netflix-pago-rechazado.click/card actualiza tu tarjeta de crédito o pierde acceso"},
    {"label": "phishing", "correo": "https://google-drive-documento-compartido.tk/ iniciar sesión Gmail contraseña"},
    {"label": "phishing", "correo": "https://microsoft-365-alerta.ml/owa password expired verify credentials now"},
    {"label": "phishing", "correo": "https://binance-airdrop-2026.vip/wallet connect metamask enter 12 seed phrase"},
    {"label": "phishing", "correo": "https://servientrega-paquete-aduana.shop/ pagar impuesto aduanero tarjeta"},
    {"label": "phishing", "correo": "https://nu-tarjeta-bloqueada.xyz/pin confirmar PIN 4 dígitos tarjeta Nu"},
    {"label": "phishing", "correo": "http://paypal-security-check.online/signin verify bank account and card"}
]

existing = {x.get("correo", "").strip() for x in dataset}
added = 0
for v in web_vectors:
    if v["correo"] not in existing:
        dataset.append(v)
        added += 1

with open(data_path, "w", encoding="utf-8") as f:
    json.dump({"dataset": dataset}, f, ensure_ascii=False, indent=2)

pipeline = build_and_train_pipeline(dataset)
X = [i["correo"] for i in dataset]
y = [i["label"] for i in dataset]
cv = StratifiedKFold(n_splits=5, shuffle=True, random_state=42)
scores = cross_val_score(pipeline, X, y, cv=cv, scoring="accuracy")

print(f"Total marcas: {len(intel['marcas_blancas'])}, Added web vectors: {added}, Total dataset: {len(dataset)}")
print(f"5-Fold Cross-Validation Accuracy: {scores.mean()*100:.2f}% (+/- {scores.std()*100:.2f}%)")
