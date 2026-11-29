import json, os
import sys
from sklearn.model_selection import train_test_split
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.naive_bayes import MultinomialNB
from sklearn.pipeline import Pipeline
from sklearn.metrics import classification_report

BASE = os.path.dirname(os.path.abspath(__file__))
DATA_PATH = os.path.join(BASE, "emails_dataset.json")
MODEL_PATH = os.path.join(BASE, "phishing_classifier.joblib")
VECT_PATH = os.path.join(BASE, "tfidf_vectorizer.joblib")

def cargar_dataset():
    with open(DATA_PATH, "r", encoding="utf-8") as f:
        data = json.load(f)
    return data["dataset"]

def preparar_datos(dataset):
    X = [item["correo"] for item in dataset]
    y = [item["label"] for item in dataset]
    return X, y

def entrenar_modelo(X_train, y_train):
    modelo = Pipeline([
        ("vectorizer", TfidfVectorizer(lowercase=True, stop_words=None, ngram_range=(1,2), max_features=5000)),
        ("classifier", MultinomialNB(alpha=0.1)),
    ])
    modelo.fit(X_train, y_train)
    return modelo

def evaluar_modelo(modelo, X_test, y_test):
    y_pred = modelo.predict(X_test)
    print("\n=== REPORT DE CLASIFICACION ===")
    print(classification_report(y_test, y_pred, labels=["legitimo", "phishing"]))

def guardar_modelo(modelo, vectorizer):
    import joblib
    joblib.dump(modelo, MODEL_PATH)
    joblib.dump(vectorizer, VECT_PATH)
    print("MODELO guardado en: " + MODEL_PATH)
    print("Vectorizador guardado en: " + VECT_PATH)

# Cargar dataset actual
dataset = cargar_dataset()
print("Dataset actual:", len(dataset), "correos")

# Nuevos correos legítimos (15)
legitimos = [
    "Aviso importante: La universidad ha prorrogado el plazo de inscripción hasta el 15 de diciembre. Por favor, verifica tu correo institucional.",
    "Resumen de cuenta Bancolombia - Mes de noviembre: total $2.500.000, compras por $350.000, pagos automáticos realizados. Tu saldo actual es $2.150.000.",
    "Estado de cuenta Davivienda - Periodo octubre: débitos $1.200.000, créditos $3.500.000. Saldo final $4.800.000.",
    "Tu compra en MercadoLibre ha sido despachada. Código de seguimiento: LM123456789CO. Estimada entrega: 5-7 días hábiles.",
    "Google Security: Se ha detectado un intento de inicio de sesión no exitoso desde una ubicación desconocida. Tu cuenta sigue siendo segura. No se requiere acción.",
    "Recordatorio: La fecha límite para solicitar la beca es mañana 5pm. Asegúrate de completar el formulario en el portal estudiantil.",
    "Instituto de Estudios Superiores: Recuerda realizar el pago de matrícula antes del 30 de noviembre para evitar cargos adicionales.",
    "Bancolombia: Tu transferencia de $500.000 a nombre de Juan Pérez se completó exitosamente. Recibí este correo por confirmación de la transacción.",
    "Actualización de tu venta en MercadoLibre: El comprador ha confirmado receipt. El pago será liberado en 24 horas.",
    "Importante: Se ha actualizado la política de seguridad de tu cuenta Google Workspace. Revisa los ajustes de dos factores.",
    "Notificación de cambio de horario: El examen de matemáticas se moverá de 10am a 2pm el próximo viernes. Se emitirá nueva convocatoria.",
    "Resumen mensual Banco Davivienda: Ingresos $4.000.000, egresos $2.800.000. Saldo anterior $1.200.000, saldo actual $2.400.000.",
    "Tu pedido #ML1234567 ha sido entregado. Gracias por tu compra. Deja una reseña si lo deseas.",
    "Tu cuenta Google ha sido protegida con verificación en dos pasos. No ha habido actividad sospechosa. Puedes revisar la actividad reciente.",
    "Alerta: Solicitud de ayuda financiera pendiente. El sistema mostrará una notificación en tu portal estudiantil en las próximas 24 horas."
]

# Nuevos correos de phishing sofisticado (15)
phishing = [
    "DIAN: Hemos detectado inconsistencias en tu declaración de renta. Para evitar multas, actualiza tus datos en: [enlace falso]. Responde en 24 horas.",
    "SIMIT: Se ha generado una multa por exceso de velocidad en la vía Bogotá - Medellín. Paga en línea antes del 15/12 para descuento del 50%. Enlace: [falso].",
    "Servientrega: Tu paquete No. 1234567890 no pudo ser entregado por dirección incompleta. Programa reenvío en: [falso enlace] con cargo de $15.000.",
    "DHL: Tu envío internacional retiene enaduana por documentación incompleta. Regulariza en 48h en: [falso] para evitar devolución.",
    "Tu cuenta bancaria requerirá un restablecimiento de contraseña urgente. Haz clic aquí para verificar tu identidad antes de que la cuenta se congele.",
    "DIAN: Te corresponde un reembolso de impuestos de $1.500.000. Proporciona tu número de cuenta bancaria para recibir el depósito.",
    "ATENCIÓN: Cámara de tráfico registró tu vehículo pasando en rojo. Multa $200.000. Paga aquí: [falso].",
    "Servientrega: Paquete a tu nombre retenido por temperatura inadecuada. Debes pagar $25.000 para mantenerlo en frío.",
    "Bancolombia: Restablece tu contraseña segura aquí. Tu cuenta será desactivada en 1 hora si no verificas.",
    "DHL: Tu paquete retiene en retención arancelaria. Paga el impuesto estimado $30.000 en: [falso] para liberar.",
    "URGENTE: Tu contraseña de Gmail expirará en 2 horas. Haz clic para evitar la pérdida permanente de acceso.",
    "DIAN: Iniciamos auditoría a tu declaración patrimonial. Debes presentar comprobantes en 48h o enfrentar sanciones.",
    "SIMIT: Adicional a la multa por exceso, se retiene tu licencia por falta de seguro. Regulariza en: [falso].",
    "DHL: Envíe notificación de que tu envío requiere desembarque pagando $40.000 antes del 10/12.",
    "Google: Restablece tu contraseña ahora para evitar la suspensión de la cuenta. Enlace sensillo."
]

for e in legitimos:
    dataset.append({"label": "legitimo", "correo": e})
for e in phishing:
    dataset.append({"label": "phishing", "correo": e})

# Guardar dataset actualizado
with open(DATA_PATH, "w", encoding="utf-8") as f:
    json.dump({"dataset": dataset}, f, ensure_ascii=False, indent=2)

print("Dataset actualizado a", len(dataset), "correos (legitimo:", sum(1 for d in dataset if d["label"]=="legitimo"), ", phishing:", sum(1 for d in dataset if d["label"]=="phishing"), ")")

# Preparar datos y entrenar
X, y = preparar_datos(dataset)
X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42, stratify=y)

modelo = entrenar_modelo(X_train, y_train)
evaluar_modelo(modelo, X_test, y_test)
guardar_modelo(modelo, modelo.named_steps["vectorizer"])

print("\nReentrenamiento completado. Modelos actualizados.")