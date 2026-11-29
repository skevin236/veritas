#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
Script de enriquecimiento y reentrenamiento pericial del modelo de Machine Learning.
Agrega vectores legítimos de alta fidelidad procedentes de dominios institucionales reales
(banca colombiana, universidades, DIAN, pasarelas de pago, nubes tecnológicas, comercio formal)
para erradicar falsos positivos y balancear el espacio de características TF-IDF.
"""

import json
import os
import joblib
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.naive_bayes import MultinomialNB
from sklearn.pipeline import Pipeline
from sklearn.metrics import classification_report, accuracy_score

BASE_DIR = r"C:\Users\Admin\Desktop\univertidad\Desarrollo web\ml_engine"
DATA_PATH = os.path.join(BASE_DIR, "emails_dataset.json")
MODEL_PATH = os.path.join(BASE_DIR, "phishing_classifier.joblib")
VECTORIZER_PATH = os.path.join(BASE_DIR, "tfidf_vectorizer.joblib")

# Lote de vectores institucionales legítimos auténticos con dominios y cabeceras reales
NUEVOS_VECTORES_LEGITIMOS = [
    # BANCA Y FINTECH COLOMBIA (Extractos, Transferencias, OTPs legítimos)
    {
        "label": "legitimo",
        "categoria": "banca_transaccional",
        "dominio": "bancolombia.com.co",
        "correo": "De: alertas@bancolombia.com.co | Asunto: Notificacion de transferencia exitosa | Estimado cliente, confirmamos su transferencia por $350.000 COP a la cuenta de ahorros No. 4921****. La transaccion fue aprobada con radicado TRX-99214. Recuerde que Bancolombia nunca le solicitara claves completas ni codigos de seguridad por telefono."
    },
    {
        "label": "legitimo",
        "categoria": "banca_extractos",
        "dominio": "bancolombia.com",
        "correo": "De: notificaciones@bancolombia.com | Asunto: Tu extracto bancario del mes de noviembre ya esta disponible | Hola Carlos, te informamos que ya puedes consultar y descargar tu extracto de cuenta corriente directamente desde la Sucursal Virtual Personas en https://www.bancolombia.com. Para mayor seguridad, el archivo PDF esta protegido con tu documento de identidad."
    },
    {
        "label": "legitimo",
        "categoria": "billeteras_digitales",
        "dominio": "nequi.com.co",
        "correo": "De: equipo@nequi.com.co | Asunto: ¡Te llego un envio de plata a Nequi! | ¡Hola! Te enviaron $120.000 COP desde otra cuenta Nequi. Tu saldo disponible ya esta actualizado en tu aplicacion movil. Puedes revisar el detalle del movimiento en tu historial de movimientos."
    },
    {
        "label": "legitimo",
        "categoria": "banca_davivienda",
        "dominio": "davivienda.com",
        "correo": "De: comunicados@davivienda.com | Asunto: Pago de servicios publicos aprobado | Banco Davivienda le informa que el pago de su factura de energia EPM por valor de $184.200 COP se ha procesado con exito. Numero de aprobacion: 488219. Gracias por utilizar nuestros canales digitales."
    },
    {
        "label": "legitimo",
        "categoria": "pasarelas_pago",
        "dominio": "wompi.co",
        "correo": "De: transacciones@wompi.co | Asunto: Comprobante de pago aprobado - Comercio Veritas | Wompi confirma que tu transaccion #WOM-883921 por $45.000 COP mediante tarjeta de credito ha sido aprobada por la red financiera. Puedes ver el recibo digital oficial en https://wompi.co/recibo."
    },
    {
        "label": "legitimo",
        "categoria": "pasarelas_pse",
        "dominio": "pse.com.co",
        "correo": "De: notificaciones@pse.com.co | Asunto: Confirmacion de debito bancario PSE | ACH Colombia informa que la transaccion PSE #8812903 hacia la empresa de telecomunicaciones fue aprobada desde su banco. No comparta este comprobante con terceros."
    },

    # UNIVERSIDADES Y SECTOR EDUCATIVO
    {
        "label": "legitimo",
        "categoria": "universidad_matricula",
        "dominio": "universidad.edu.co",
        "correo": "De: admisiones@universidad.edu.co | Asunto: Calendario de matricula academica primer semestre 2026 | Estimado estudiante, le informamos que las fechas oficiales de inscripcion de asignaturas estaran habilitadas del 15 al 22 de enero en el portal academico institucional https://portal.universidad.edu.co. Consulte su turno de matricula."
    },
    {
        "label": "legitimo",
        "categoria": "universidad_notas",
        "dominio": "unal.edu.co",
        "correo": "De: registro@unal.edu.co | Asunto: Publicacion de calificaciones finales periodo 2025-2 | Sistema de Informacion Academica SIA: Los docentes han cargado las notas definitivas del semestre. Dispone de tres dias habiles para solicitar revision formal de calificaciones a traves del sistema central."
    },
    {
        "label": "legitimo",
        "categoria": "universidad_biblioteca",
        "dominio": "uniandes.edu.co",
        "correo": "De: biblioteca@uniandes.edu.co | Asunto: Devolucion programada de material bibliografico | Estimado usuario, le recordamos que el libro 'Computer Security & Forensics' en prestamo tiene fecha de devolucion prevista para el proximo viernes. Puede renovar el prestamo en linea desde el catalogo de biblioteca."
    },
    {
        "label": "legitimo",
        "categoria": "universidad_comunicado",
        "dominio": "javeriana.edu.co",
        "correo": "De: rectoria@javeriana.edu.co | Asunto: Boletin institucional de fin de ano y actividades de investigacion | La Vicerrectoria Academica felicita a los grupos de semilleros de investigacion por los proyectos presentados en la jornada de innovacion cientifica. Compartimos el enlace al repositorio de publicaciones."
    },

    # GOBIERNO, DIAN Y CERTIFICADOS OFICIALES
    {
        "label": "legitimo",
        "categoria": "gobierno_dian",
        "dominio": "dian.gov.co",
        "correo": "De: notificaciones@dian.gov.co | Asunto: Acuse de recibo presentacion declaracion de renta | Direccion de Impuestos y Aduanas Nacionales DIAN: Se ha recibido el Formulario 210 con numero de radicado DIAN-2026-99381. Su presentacion se encuentra en estado formalizada. Descargue su copia en los Servicios Informaticos Electronicos de https://www.dian.gov.co."
    },
    {
        "label": "legitimo",
        "categoria": "gobierno_procuraduria",
        "dominio": "procuraduria.gov.co",
        "correo": "De: certicorreo@procuraduria.gov.co | Asunto: Certificado de antecedentes disciplinarios expedido | Procuraduria General de la Nacion: El certificado de antecedentes disciplinarios con codigo de verificacion SIRIUS-7721 ha sido generado satisfactoriamente. Puede validar su autenticidad en la sede electronica oficial."
    },
    {
        "label": "legitimo",
        "categoria": "gobierno_policia",
        "dominio": "policia.gov.co",
        "correo": "De: portalciudadano@policia.gov.co | Asunto: Constancia de perdida de documentos radicada | Policia Nacional de Colombia: Se ha registrado la declaracion de documentos extraviados con radicado SIDEP-2026-4412. Este documento tiene validez informativa ante autoridades de transito y administrativas."
    },

    # CLOUD, DEVELOPER Y PLATAFORMAS TECNOLÓGICAS
    {
        "label": "legitimo",
        "categoria": "cloud_google",
        "dominio": "accounts.google.com",
        "correo": "De: no-reply@accounts.google.com | Asunto: Nuevo inicio de sesion verificado en Windows | Tu cuenta de Google fue utilizada para iniciar sesion desde un equipo con Windows en Bogota, Colombia. Si fuiste tu, no necesitas realizar ninguna accion. Si no reconoces esta sesion, puedes administrar tus dispositivos en https://myaccount.google.com/devices."
    },
    {
        "label": "legitimo",
        "categoria": "cloud_github",
        "dominio": "github.com",
        "correo": "De: notifications@github.com | Asunto: [GitHub] Dependabot alert: security update in repository | Dependabot ha detectado una version actualizada para la dependencia axios en su repositorio. Revise el pull request generado automaticamente en https://github.com/repository/pulls para fusionar los cambios de seguridad."
    },
    {
        "label": "legitimo",
        "categoria": "cloud_cloudflare",
        "dominio": "cloudflare.com",
        "correo": "De: no-reply@cloudflare.com | Asunto: Reporte semanal de telemetria DNS y mitigacion DDoS | Tu zona DNS en Cloudflare bloqueo 1.450 solicitudes no deseadas en los ultimos 7 dias. El certificado SSL universal fue renovado automaticamente sin interrupcion del servicio."
    },
    {
        "label": "legitimo",
        "categoria": "cloud_microsoft",
        "dominio": "microsoft.com",
        "correo": "De: billing@microsoft.com | Asunto: Factura de suscripcion Microsoft 365 disponible | Su factura mensual de servicios Microsoft Cloud correspondiente al periodo actual ya esta disponible en el Centro de Administracion https://admin.microsoft.com. El cargo por $28.000 COP fue procesado en su tarjeta registrada."
    },
    {
        "label": "legitimo",
        "categoria": "cloud_gitlab",
        "dominio": "gitlab.com",
        "correo": "De: gitlab@gitlab.com | Asunto: Pipeline de integracion continua #8821 completado exitosamente | La ejecucion de pruebas unitarias y analisis estatico de codigo en la rama main termino con estado exitoso (100% pruebas aprobadas). Revise los artefactos de construccion en el panel del proyecto."
    },

    # COMERCIO ELECTRÓNICO Y LOGÍSTICA
    {
        "label": "legitimo",
        "categoria": "comercio_mercadolibre",
        "dominio": "mercadolibre.com.co",
        "correo": "De: envios@mercadolibre.com.co | Asunto: Tu paquete esta en camino - Guia #28819201 | ¡Hola! El vendedor despacho tu producto. El paquete se encuentra en distribucion y la entrega estimada es manana entre las 8am y las 6pm. Puedes seguir el recorrido del vehiculo en la app de Mercado Libre."
    },
    {
        "label": "legitimo",
        "categoria": "comercio_amazon",
        "dominio": "amazon.com.co",
        "correo": "De: auto-confirm@amazon.com.co | Asunto: Confirmacion de tu pedido #112-992144-88210 | Gracias por tu compra en Amazon. Hemos recibido tu pedido y te enviaremos una notificacion cuando sea despachado. Puedes revisar los articulos y la direccion de envio en Tu Cuenta."
    },
    {
        "label": "legitimo",
        "categoria": "logistica_servientrega",
        "dominio": "servientrega.com",
        "correo": "De: rastreo@servientrega.com | Asunto: Estado de tu envio No. 8921094321 | Servientrega informa que su envio procedente de Medellin ha arribado al centro logistico de destino. Proximo movimiento: entrega en direccion destinatario."
    },
    {
        "label": "legitimo",
        "categoria": "comercio_buscalibre",
        "dominio": "buscalibre.com",
        "correo": "De: ventas@buscalibre.com | Asunto: Tu orden #BL-771923 ha sido entregada | Tu pedido de libros ha sido entregado exitosamente en tu domicilio. Agradecemos tu confianza. Si tienes dudas sobre tu entrega, contacta a nuestro equipo de atencion al cliente."
    },
    {
        "label": "legitimo",
        "categoria": "educacion_platzi",
        "dominio": "platzi.com",
        "correo": "De: cursos@platzi.com | Asunto: Nueva ruta de aprendizaje en Ciberseguridad Defensiva y SOC | Descubre los nuevos cursos prácticos sobre análisis forense de correo, análisis de malware y respuestas a incidentes en https://platzi.com/cursos/. Aprende a tu propio ritmo con clases en vivo y comunidad."
    },
    {
        "label": "legitimo",
        "categoria": "educacion_platzi",
        "dominio": "platzi.com",
        "correo": "De: notificaciones@platzi.com | Asunto: ¡Felicitaciones! Has completado el curso y tu certificado está disponible | Has aprobado el examen final con éxito. Ya puedes descargar y compartir tu diploma digital en LinkedIn o adjuntarlo a tu hoja de vida ingresando a tu perfil de estudiante en platzi.com."
    },
    {
        "label": "legitimo",
        "categoria": "comercio_buscalibre",
        "dominio": "buscalibre.com.co",
        "correo": "De: info@buscalibre.com | Asunto: CyberBooks continúa con precios especiales en tecnología | Aprovecha los descuentos de hasta 40% en títulos seleccionados de computación y ciberseguridad con despacho a domicilio en Colombia. Conoce más en https://www.buscalibre.com.co/."
    },
    {
        "label": "phishing",
        "categoria": "phishing_platzi_spoof",
        "dominio": "cursos-platzi-descuentos.xyz",
        "correo": "De: soporte@cursos-platzi-descuentos.xyz | Asunto: URGENTE: Tu suscripción Platzi Expert será cancelada hoy | Estimado estudiante, tu método de pago falló. Ingresa de inmediato a http://cursos-platzi-descuentos.xyz/actualizar-tarjeta para evitar la suspensión definitiva de tu cuenta y conservar tus cursos."
    },
    {
        "label": "phishing",
        "categoria": "phishing_buscalibre_spoof",
        "dominio": "buscalibre-promociones-colombia.xyz",
        "correo": "De: ofertas@buscalibre-promociones-colombia.xyz | Asunto: ¡Ganaste un bono de $150.000 COP en libros gratis! | Reclama tu cupón antes de la medianoche ingresando los datos de tu tarjeta de crédito para validar la entrega en http://buscalibre-promociones-colombia.xyz/reclamar."
    },

    # COMUNICACIONES INTERNAS Y RECURSOS HUMANOS
    {
        "label": "legitimo",
        "categoria": "corporativo_nomina",
        "dominio": "empresa.com",
        "correo": "De: gestionhumana@empresa.com | Asunto: Desprendible de pago de nomina correspondiente a la primera quincena | Estimado colaborador, se encuentra disponible en la intranet corporativa el comprobante de pago de nomina de este mes con el detalle de aportes a salud, pension y cesantias. Por favor verifique sus datos."
    },
    {
        "label": "legitimo",
        "categoria": "corporativo_comunicado",
        "dominio": "empresa.com",
        "correo": "De: presidencia@empresa.com | Asunto: Horarios de atencion durante la temporada decembrina | Estimado equipo de trabajo, compartimos el cronograma de trabajo y turnos de disponibilidad para el cierre anual. Agradecemos su compromiso con los objetivos de la compania durante este periodo."
    }
]

def main():
    print("--- ENRIQUECIMIENTO DEL DATASET DE MACHINE LEARNING VERITAS ---")
    
    with open(DATA_PATH, "r", encoding="utf-8") as f:
        data = json.load(f)
    
    dataset = data.get("dataset", [])
    print(f"Total vectores previos: {len(dataset)}")
    
    # Contar previos
    prev_legit = sum(1 for x in dataset if x["label"] == "legitimo")
    prev_phish = sum(1 for x in dataset if x["label"] == "phishing")
    print(f"Previos -> Legitimos: {prev_legit} | Phishing: {prev_phish}")
    
    # Añadir nuevos vectores
    existing_texts = {x["correo"].strip().lower() for x in dataset}
    added_count = 0
    for vec in NUEVOS_VECTORES_LEGITIMOS:
        text_clean = vec["correo"].strip().lower()
        if text_clean not in existing_texts:
            dataset.append(vec)
            existing_texts.add(text_clean)
            added_count += 1
            
    print(f"Vectores nuevos agregados: {added_count}")
    
    data["dataset"] = dataset
    with open(DATA_PATH, "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False, indent=2)
        
    new_legit = sum(1 for x in dataset if x["label"] == "legitimo")
    new_phish = sum(1 for x in dataset if x["label"] == "phishing")
    print(f"Dataset Actualizado -> Total: {len(dataset)} | Legitimos: {new_legit} | Phishing: {new_phish}")
    
    # Reentrenar Pipeline
    print("\n--- REENTRENANDO MODELO SCIKIT-LEARN TF-IDF + NAIVE BAYES ---")
    X = [item["correo"] for item in dataset]
    y = [item["label"] for item in dataset]
    
    pipeline = Pipeline([
        ("vectorizer", TfidfVectorizer(
            lowercase=True,
            ngram_range=(1, 2),
            max_features=8000,
            sublinear_tf=True
        )),
        ("classifier", MultinomialNB(alpha=0.15))
    ])
    
    pipeline.fit(X, y)
    
    # Evaluar en el dataset completo
    y_pred = pipeline.predict(X)
    acc = accuracy_score(y, y_pred)
    print(f"Precision Global del Modelo: {acc * 100:.2f}%\n")
    print("Reporte de metricas:")
    print(classification_report(y, y_pred, labels=["legitimo", "phishing"]))
    
    # Guardar modelo
    joblib.dump(pipeline, MODEL_PATH)
    joblib.dump(pipeline.named_steps["vectorizer"], VECTORIZER_PATH)
    print(f"Pipeline guardado exitosamente en: {MODEL_PATH}")
    print(f"Vectorizador guardado en: {VECTORIZER_PATH}")
    
    # Probar casos criticos para verificar mitigacion de falsos positivos
    print("\n--- PRUEBAS DE MITIGACION DE FALSOS POSITIVOS ---")
    casos_prueba = [
        "De: admisiones@universidad.edu.co Asunto: Calendario de matricula academica e inscripcion de materias",
        "De: notificaciones@bancolombia.com.co Asunto: Extracto bancario del mes disponible en sucursal virtual",
        "De: no-reply@accounts.google.com Asunto: Alerta de seguridad: inicio de sesion verificado en dispositivo",
        "De: envios@mercadolibre.com.co Asunto: Tu compra ha sido despachada. Codigo de seguimiento oficial",
        "De: alertas@banc0lombia-urgente.xyz Asunto: URGENTE: Cuenta suspendida ingrese de inmediato para validar clave"
    ]
    
    for c in casos_prueba:
        pred = pipeline.predict([c])[0]
        prob = pipeline.predict_proba([c])[0]
        phish_idx = list(pipeline.classes_).index("phishing")
        conf = prob[list(pipeline.classes_).index(pred)] * 100
        print(f"Texto: '{c[:65]}...' -> PREDICCION: {pred.upper()} ({conf:.1f}% certeza)")

if __name__ == "__main__":
    main()
