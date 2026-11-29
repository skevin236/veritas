#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
Entrenador de clasificador de correos electronicos (Phishing vs Legitimo).
Utiliza TF-IDF + Naive Bayes para una clasificacion rapida y ligera.
Soporta reentrenamiento facil con nuevos correos (para corregir falsos positivos/negativos).
"""

import json
import os
import joblib
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.naive_bayes import MultinomialNB
from sklearn.pipeline import Pipeline
from sklearn.model_selection import train_test_split
from sklearn.metrics import classification_report

# Rutas de archivo
BASE_DIR = os.path.dirname(os.path.abspath(__file__))
DATA_PATH = os.path.join(BASE_DIR, "emails_dataset.json")
MODEL_PATH = os.path.join(BASE_DIR, "phishing_classifier.joblib")
VECTORIZER_PATH = os.path.join(BASE_DIR, "tfidf_vectorizer.joblib")


def cargar_dataset():
    """Carga el dataset de correos electronicos desde el archivo JSON."""
    with open(DATA_PATH, "r", encoding="utf-8") as f:
        data = json.load(f)
    return data["dataset"]


def preparar_datos(dataset):
    """Separa los correos por etiqueta (legitimo/phishing)."""
    X = [item["correo"] for item in dataset]
    y = [item["label"] for item in dataset]
    return X, y


def entrenar_modelo(X_train, y_train):
    """Entrena un pipeline TF-IDF + Naive Bayes."""
    modelo = Pipeline([
        ("vectorizer", TfidfVectorizer(
            lowercase=True,
            stop_words=None,
            ngram_range=(1, 2),
            max_features=5000,
        )),
        ("classifier", MultinomialNB(alpha=0.1)),
    ])
    modelo.fit(X_train, y_train)
    return modelo


def evaluar_modelo(modelo, X_test, y_test):
    """Muestra reporte de clasificacion en la consola."""
    y_pred = modelo.predict(X_test)
    print("\n=== REPORT DE CLASIFICACION ===")
    print(classification_report(y_test, y_pred, labels=["legitimo", "phishing"]))


def guardar_modelo(modelo, vectorizer):
    """Persiste el modelo y el vectorizador en disco."""
    joblib.dump(modelo, MODEL_PATH)
    joblib.dump(vectorizer, VECTORIZER_PATH)
    print("MODELO guardado en: " + MODEL_PATH)
    print("Vectorizador guardado en: " + VECTORIZER_PATH)


def cargar_modelo_ya_entrenado():
    """Carga el modelo y vectorizador si existen, de lo contrario retorna None."""
    if os.path.exists(MODEL_PATH) and os.path.exists(VECTORIZER_PATH):
        modelo = joblib.load(MODEL_PATH)
        vectorizer = joblib.load(VECTORIZER_PATH)
        print("Modelos cargados desde disco.")
        return modelo, vectorizer
    return None, None


def predecir_correo(correo, modelo, vectorizer):
    """Predice si un correo es legítimo o phishing."""
    if modelo is None or vectorizer is None:
        print("No hay modelo entrenado. Ejecuta train_classifier.py primero.")
        return None
    
    X_vec = vectorizer.transform([correo])
    prediccion = modelo.predict(X_vec)[0]
    probabilidad = modelo.predict_proba(X_vec)[0]
    confianza = max(probabilidad) * 100
    
    print("\nCorreo analizado:")
    print("   " + correo[:60] + ("..." if len(correo) > 60 else ""))
    print("Predicción: " + prediccion.upper())
    print("Confianza: " + str(confianza) + "%")
    return prediccion


def agregar_nuevo_correo(label, correo):
    """Añade un nuevo correo al dataset y reentrena el modelo."""
    print("\nAgregando nuevo correo etiquetado como '" + label + "'...")
    
    dataset = cargar_dataset()
    dataset.append({"label": label, "correo": correo})
    
    # Guardar dataset actualizado
    import json as json_module
    with open(DATA_PATH, "w", encoding="utf-8") as f:
        json_module.dump({"dataset": dataset}, f, ensure_ascii=False, indent=2)
    
    # Reentrenar
    X, y = preparar_datos(dataset)
    X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42, stratify=y)
    
    modelo = entrenar_modelo(X_train, y_train)
    evaluar_modelo(modelo, X_test, y_test)
    guardar_modelo(modelo, modelo.named_steps["vectorizer"])
    
    print("Dataset actualizado y modelo reentrenado exitosamente.")


def main():
    print("=" * 60)
    print("ENTRENADOR DE CLASIFICADOR DE CORREOS ELECTRÓNICOS")
    print("=" * 60)
    
    # Intentar cargar modelo existente
    modelo, vectorizer = cargar_modelo_ya_entrenado()
    
    # Mostrar estado actual
    if modelo is not None:
        print("✅ Modelo existente cargado. Liste para hacer predicciones o reentrenar.\n")
    
    # Cargar dataset
    dataset = cargar_dataset()
    print("Dataset actual: " + str(len(dataset)) + " correos")
    print(" - Legítimos: " + str(sum(1 for d in dataset if d["label"] == "legitimo")))
    print(" - Phishing: " + str(sum(1 for d in dataset if d["label"] == "phishing")))
    
    # Dividir y entrenar si no hay modelo
    if modelo is None:
        print("\nNo hay modelo entrenado. Iniciando entrenamiento inicial...")
        X, y = preparar_datos(dataset)
        X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42, stratify=y)
        
        modelo = entrenar_modelo(X_train, y_train)
        evaluar_modelo(modelo, X_test, y_test)
        guardar_modelo(modelo, modelo.named_steps["vectorizer"])
    
    # Bucle de interacción
    while True:
        print("\n" + "=" * 50)
        print("OPCIONES:")
        print("1. Predecir un correo nuevo")
        print("2. Agregar nuevo correo y reentrenar")
        print("3. Mostrar reporte de clasificación")
        print("4. Salir")
        
        opcion = input("Elige una opción (1-4): ").strip()
        
        if opcion == "1":
            correo = input("Introduce el correo para analizar: ")
            predecir_correo(correo, modelo, vectorizer)
        
        elif opcion == "2":
            label = input("Etiqueta (legitimo/phishing): ").strip().lower()
            if label not in ["legitimo", "phishing"]:
                print("❌ Etiqueta inválida. Usa 'legitimo' o 'phishing'.")
                continue
            correo = input("Introduce el contenido del correo: ")
            agregar_nuevo_correo(label, correo)
        
        elif opcion == "3":
            if modelo:
                X, y = preparar_datos(dataset)
                X_train, X_test, y_train, y_test = train_test_split(X, y, test_size=0.2, random_state=42, stratify=y)
                evaluar_modelo(modelo, X_test, y_test)
            else:
                print("❌ No hay modelo entrenado.")
        
        elif opcion == "4":
            print("👋 Saliendo...")
            break
        
        else:
            print("❌ Opción no válida. Intenta de nuevo.")


if __name__ == "__main__":
    main()