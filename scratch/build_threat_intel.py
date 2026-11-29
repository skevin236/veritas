import json
import os

json_path = os.path.join(os.path.dirname(__file__), "..", "config", "threat_intelligence_global.json")

with open(json_path, "r", encoding="utf-8") as f:
    data = json.load(f)

existing_brands = {m["dominio_oficial"].lower(): m for m in data.get("marcas_blancas", [])}

new_brands = [
    {"nombre": "OpenAI / ChatGPT", "dominio_oficial": "openai.com", "dominios_secundarios": ["chatgpt.com", "tm.openai.com", "billing.openai.com", "auth.openai.com", "mail.openai.com", "help.openai.com"], "categoria": "IA & Productividad", "palabras_clave_alerta": "api key, chatgpt plus, invoice, billing, organization"},
    {"nombre": "Anthropic / Claude", "dominio_oficial": "anthropic.com", "dominios_secundarios": ["claude.ai", "mail.anthropic.com"], "categoria": "IA & Productividad", "palabras_clave_alerta": "claude pro, api billing, console"},
    {"nombre": "Indeed Empleos", "dominio_oficial": "indeed.com", "dominios_secundarios": ["jobalert.indeed.com", "notifications.indeed.com", "alert.indeed.com", "indeedemail.com", "co.indeed.com"], "categoria": "Empleo & Reclutamiento", "palabras_clave_alerta": "job alert, application received, employer message"},
    {"nombre": "Computrabajo", "dominio_oficial": "computrabajo.com", "dominios_secundarios": ["computrabajo.com.co", "mail.computrabajo.com"], "categoria": "Empleo & Reclutamiento", "palabras_clave_alerta": "postulacion, vacante, oferta laboral"},
    {"nombre": "Elempleo", "dominio_oficial": "elempleo.com", "dominios_secundarios": ["mail.elempleo.com"], "categoria": "Empleo & Reclutamiento", "palabras_clave_alerta": "hoja de vida, reclutador"},
    {"nombre": "Platzi", "dominio_oficial": "platzi.com", "dominios_secundarios": ["cursos.platzi.com", "mail.platzi.com", "team.platzi.com"], "categoria": "Educación & EdTech", "palabras_clave_alerta": "suscripcion, curso, certificado, platzi day"},
    {"nombre": "Udemy", "dominio_oficial": "udemy.com", "dominios_secundarios": ["e.udemymail.com", "mail.udemy.com"], "categoria": "Educación & EdTech", "palabras_clave_alerta": "course enrollment, receipt, certificate"},
    {"nombre": "Coursera", "dominio_oficial": "coursera.org", "dominios_secundarios": ["m.coursera.org"], "categoria": "Educación & EdTech", "palabras_clave_alerta": "specialization, certificate, deadline"},
    {"nombre": "SENA Colombia", "dominio_oficial": "sena.edu.co", "dominios_secundarios": ["misena.edu.co", "sofiaplus.edu.co"], "categoria": "Educación & Gobierno", "palabras_clave_alerta": "sofia plus, matricula, certificado"},
    {"nombre": "Buscalibre", "dominio_oficial": "buscalibre.com", "dominios_secundarios": ["buscalibre.com.co", "mail.buscalibre.com", "boletin.buscalibre.com"], "categoria": "Comercio Electrónico", "palabras_clave_alerta": "pedido, envio, cyberbooks, factura"},
    {"nombre": "Mercado Libre", "dominio_oficial": "mercadolibre.com.co", "dominios_secundarios": ["mercadolibre.com", "mercadopago.com.co", "mercadopago.com", "mercadolibre.com.mx", "mercadolibre.com.ar"], "categoria": "Comercio Electrónico", "palabras_clave_alerta": "compra protegida, envio, pago acreditado"},
    {"nombre": "Falabella", "dominio_oficial": "falabella.com.co", "dominios_secundarios": ["falabella.com", "mail.falabella.com.co"], "categoria": "Comercio Electrónico", "palabras_clave_alerta": "despacho, cmr, orden de compra"},
    {"nombre": "Grupo Éxito", "dominio_oficial": "exito.com", "dominios_secundarios": ["grupoexito.com.co", "puntoscolombia.com"], "categoria": "Comercio Electrónico", "palabras_clave_alerta": "pedido, puntos colombia, factura"},
    {"nombre": "Alkosto", "dominio_oficial": "alkosto.com", "dominios_secundarios": ["ktronix.com"], "categoria": "Comercio Electrónico", "palabras_clave_alerta": "compra, garantia, envio"},
    {"nombre": "Nequi", "dominio_oficial": "nequi.com.co", "dominios_secundarios": ["nequi.com", "notificaciones.nequi.com.co"], "categoria": "Banca & Fintech Colombia", "palabras_clave_alerta": "recarga, transferencia, bolsillo, bloqueado"},
    {"nombre": "Davivienda / Daviplata", "dominio_oficial": "davivienda.com", "dominios_secundarios": ["daviplata.com", "davivienda.com.co"], "categoria": "Banca & Fintech Colombia", "palabras_clave_alerta": "clave virtual, transaccion, extracto"},
    {"nombre": "Banco de Bogotá", "dominio_oficial": "bancodebogota.com", "dominios_secundarios": ["bancodebogota.com.co"], "categoria": "Banca & Fintech Colombia", "palabras_clave_alerta": "banca movil, token, alerta"},
    {"nombre": "BBVA Colombia", "dominio_oficial": "bbva.com.co", "dominios_secundarios": ["bbva.com", "bbva.es"], "categoria": "Banca & Fintech Colombia", "palabras_clave_alerta": "clave de acceso, tarjeta, bbva net"},
    {"nombre": "Scotiabank Colpatria", "dominio_oficial": "scotiabankcolpatria.com", "dominios_secundarios": ["colpatria.com"], "categoria": "Banca & Fintech Colombia", "palabras_clave_alerta": "extracto, clave, token"},
    {"nombre": "Banco Popular", "dominio_oficial": "bancopopular.com.co", "dominios_secundarios": [], "categoria": "Banca & Fintech Colombia", "palabras_clave_alerta": "cuenta, clave, movimiento"},
    {"nombre": "Banco Caja Social", "dominio_oficial": "bancocajasocial.com.co", "dominios_secundarios": [], "categoria": "Banca & Fintech Colombia", "palabras_clave_alerta": "sucursal virtual, clave"},
    {"nombre": "Wompi", "dominio_oficial": "wompi.co", "dominios_secundarios": ["wompi.com"], "categoria": "Pasarelas de Pago", "palabras_clave_alerta": "comprobante de pago, transaccion aprobada"},
    {"nombre": "PSE Colombia", "dominio_oficial": "pse.com.co", "dominios_secundarios": ["achcolombia.com.co"], "categoria": "Pasarelas de Pago", "palabras_clave_alerta": "debito bancario, cus, transaccion"},
    {"nombre": "PayU", "dominio_oficial": "payu.com", "dominios_secundarios": ["payu.com.co", "payulatam.com"], "categoria": "Pasarelas de Pago", "palabras_clave_alerta": "pago confirmado, referencia"},
    {"nombre": "GitHub", "dominio_oficial": "github.com", "dominios_secundarios": ["noreply.github.com", "notifications.github.com"], "categoria": "Desarrollo & Cloud", "palabras_clave_alerta": "dependabot, pull request, personal access token"},
    {"nombre": "GitLab", "dominio_oficial": "gitlab.com", "dominios_secundarios": ["mg.gitlab.com"], "categoria": "Desarrollo & Cloud", "palabras_clave_alerta": "pipeline, merge request, token"},
    {"nombre": "Cloudflare", "dominio_oficial": "cloudflare.com", "dominios_secundarios": ["notify.cloudflare.com"], "categoria": "Desarrollo & Cloud", "palabras_clave_alerta": "dns, ssl certificate, workers, billing"},
    {"nombre": "Canva", "dominio_oficial": "canva.com", "dominios_secundarios": ["engage.canva.com"], "categoria": "Productividad & Diseño", "palabras_clave_alerta": "design shared, invoice, canva pro"},
    {"nombre": "Figma", "dominio_oficial": "figma.com", "dominios_secundarios": ["email.figma.com"], "categoria": "Productividad & Diseño", "palabras_clave_alerta": "comment, shared file, billing"},
    {"nombre": "Notion", "dominio_oficial": "notion.so", "dominios_secundarios": ["mail.notion.so"], "categoria": "Productividad & Diseño", "palabras_clave_alerta": "workspace, mentioned you"},
    {"nombre": "Slack", "dominio_oficial": "slack.com", "dominios_secundarios": ["slack-msgs.com"], "categoria": "Colaboración", "palabras_clave_alerta": "workspace, sign in, magic link"},
    {"nombre": "Discord", "dominio_oficial": "discord.com", "dominios_secundarios": ["discordapp.com", "notify.discord.com"], "categoria": "Colaboración", "palabras_clave_alerta": "login location, nitro, verify email"},
    {"nombre": "X / Twitter", "dominio_oficial": "x.com", "dominios_secundarios": ["twitter.com", "e.twitter.com"], "categoria": "Redes Sociales", "palabras_clave_alerta": "login alert, confirmation code"},
    {"nombre": "Rappi", "dominio_oficial": "rappi.com", "dominios_secundarios": ["rappi.com.co"], "categoria": "Servicios & Delivery", "palabras_clave_alerta": "pedido, factura, rappicreditos"},
    {"nombre": "Uber", "dominio_oficial": "uber.com", "dominios_secundarios": ["uber.com.co"], "categoria": "Servicios & Delivery", "palabras_clave_alerta": "trip receipt, uber eats"},
    {"nombre": "Airbnb", "dominio_oficial": "airbnb.com", "dominios_secundarios": ["airbnb.com.co"], "categoria": "Servicios & Delivery", "palabras_clave_alerta": "reservation, payout, booking"},
    {"nombre": "Servientrega", "dominio_oficial": "servientrega.com", "dominios_secundarios": [], "categoria": "Logística & Envíos", "palabras_clave_alerta": "guia, rastreo, entrega"},
    {"nombre": "Coordinadora", "dominio_oficial": "coordinadora.com", "dominios_secundarios": [], "categoria": "Logística & Envíos", "palabras_clave_alerta": "guia, despacho, entrega"},
    {"nombre": "Inter Rapidísimo", "dominio_oficial": "interrapidisimo.com", "dominios_secundarios": [], "categoria": "Logística & Envíos", "palabras_clave_alerta": "envio, guia, recogida"},
    {"nombre": "Hostinger", "dominio_oficial": "hostinger.com", "dominios_secundarios": ["hostinger.co"], "categoria": "Desarrollo & Cloud", "palabras_clave_alerta": "domain renewal, ssl, hosting"},
    {"nombre": "Vercel", "dominio_oficial": "vercel.com", "dominios_secundarios": [], "categoria": "Desarrollo & Cloud", "palabras_clave_alerta": "deployment, domain, invoice"},
    {"nombre": "DigitalOcean", "dominio_oficial": "digitalocean.com", "dominios_secundarios": [], "categoria": "Desarrollo & Cloud", "palabras_clave_alerta": "droplet, billing, security"},
    {"nombre": "Atlassian / Jira / Trello", "dominio_oficial": "atlassian.com", "dominios_secundarios": ["trello.com", "bitbucket.org"], "categoria": "Colaboración", "palabras_clave_alerta": "jira issue, bitbucket, trello card"}
]

for b in new_brands:
    dom = b["dominio_oficial"].lower()
    if dom in existing_brands:
        # Merge secundarios
        sec = set(existing_brands[dom].get("dominios_secundarios", []))
        sec.update(b["dominios_secundarios"])
        existing_brands[dom]["dominios_secundarios"] = sorted(list(sec))
    else:
        existing_brands[dom] = b

# Ensure bancolombia has bancolombia.com.co & grupobancolombia.com
if "bancolombia.com" in existing_brands:
    sec = set(existing_brands["bancolombia.com"].get("dominios_secundarios", []))
    sec.update(["bancolombia.com.co", "grupobancolombia.com", "sucursalpersonas.bancolombia.com"])
    existing_brands["bancolombia.com"]["dominios_secundarios"] = sorted(list(sec))

# Ensure amazon has amazon.com.co
if "amazon.com" in existing_brands:
    sec = set(existing_brands["amazon.com"].get("dominios_secundarios", []))
    sec.update(["amazon.com.co", "aws.amazon.com"])
    existing_brands["amazon.com"]["dominios_secundarios"] = sorted(list(sec))

data["marcas_blancas"] = list(existing_brands.values())
data["version"] = "3.0-enterprise"
data["actualizado"] = "2026-11-27"

# Add ESP autorizados (legitimate email service providers that send on behalf of brands)
data["esps_autorizados"] = [
    "sendgrid.net", "sendgrid.com", "amazonses.com", "mailgun.org", "mailgun.com",
    "mandrillapp.com", "rsgsv.net", "mcsv.net", "mcdlv.net", "mailchimp.com",
    "sparkpostmail.com", "postmarkapp.com", "mtasv.net", "brevo.com", "sendinblue.com",
    "hubspotemail.net", "intercom-mail.com", "zendesk.com", "exacttarget.com",
    "salesforce.com", "mailjet.com", "klaviyomail.com", "constantcontact.com",
    "emarsys.net", "sendpulse.com", "elasticemail.com", "smtp2go.com", "google.com"
]

# Top disposable email providers (sourced from github.com/disposable/disposable-email-domains)
data["dominios_desechables"] = [
    "mailinator.com", "yopmail.com", "yopmail.fr", "yopmail.net", "guerrillamail.com",
    "guerrillamail.org", "guerrillamail.net", "guerrillamail.biz", "sharklasers.com",
    "grr.la", "pokemail.net", "spam4.me", "10minutemail.com", "10minutemail.net",
    "tempmail.com", "temp-mail.org", "temp-mail.io", "tempmailo.com", "tempr.email",
    "throwawaymail.com", "trashmail.com", "trashmail.net", "trashmail.me", "dispostable.com",
    "fakeinbox.com", "burnermail.io", "getairmail.com", "mohmal.com", "mytemp.email",
    "crazymailing.com", "maildrop.cc", "mailnesia.com", "mintemail.com", "getnada.com",
    "nada.email", "emailondeck.com", "spamgourmet.com", "incognitomail.org", "anonbox.net",
    "binkmail.com", "bobmail.info", "chammy.info", "devnullmail.com", "dodgeit.com",
    "e4ward.com", "filzmail.com", "gishpuppy.com", "haltospam.com", "hidemail.de",
    "jetable.org", "kasmail.com", "klzlk.com", "koszmail.pl", "kurzepost.de",
    "mailbidon.com", "mailcatch.com", "mailexpire.com", "mailforspam.com", "mailin8r.com",
    "mailinator2.com", "mailme.lv", "mailmetrash.com", "mailmoat.com", "mailnull.com",
    "meltmail.com", "messagebeamer.de", "mierdamail.com", "mt2014.com", "mytrashmail.com",
    "nervmich.net", "netmails.net", "noclickemail.com", "nospamfor.us", "nowmymail.com",
    "pookmail.com", "proxymail.eu", "rcpt.at", "recode.me", "regbypass.com",
    "safetymail.info", "saynotospams.com", "selfdestructingmail.com", "sendspamhere.com",
    "shiftmail.com", "skeefmail.com", "slopsbox.com", "smellfear.com", "snakemail.com",
    "soodonims.com", "spamavert.com", "spambob.net", "spambog.com", "spambox.us",
    "spamcannon.net", "spamcero.com", "spamcorptastic.com", "spamcowboy.com", "spamday.com",
    "spamex.com", "spamfree24.org", "spamhole.com", "spamify.com", "spaminator.de",
    "spamkill.info", "spaml.com", "spammotel.com", "spamoff.de", "spamslicer.com",
    "spamspot.com", "spamthis.co.uk", "speed.1s.fr", "superrito.com", "teleworm.us",
    "tempalias.com", "tempe-mail.com", "tempinbox.com", "tempmailaddress.com",
    "thankyou2010.com", "thisisnotmyrealemail.com", "tradermail.info", "trash-mail.at",
    "trashymail.com", "tyldd.com", "uggsrock.com", "wegwerfmail.de", "wh4f.org",
    "willselfdestruct.com", "wuzupmail.net", "zehnminutenmail.de", "zippymail.info"
]

data["tlds_alto_riesgo"] = [
    ".xyz", ".top", ".tk", ".ml", ".ga", ".cf", ".gq", ".live", ".online",
    ".buzz", ".click", ".cyou", ".shop", ".vip", ".cc", ".work", ".icu",
    ".rest", ".bar", ".cam", ".monster", ".cfd", ".sbs", ".loan", ".win", ".pw"
]

with open(json_path, "w", encoding="utf-8") as f:
    json.dump(data, f, ensure_ascii=False, indent=2)

print(f"Updated threat_intelligence_global.json -> Marcas: {len(data['marcas_blancas'])}, ESPs: {len(data['esps_autorizados'])}, Desechables: {len(data['dominios_desechables'])}, TLDs: {len(data['tlds_alto_riesgo'])}, Maliciosos: {len(data['dominios_maliciosos'])}")
