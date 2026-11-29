#!/usr/bin/env python
# -*- coding: utf-8 -*-
"""
Endpoint CLI para el clasificador Ensemble de Machine Learning local de Veritas Web.
Combina Word TF-IDF + Char-WB TF-IDF (para detección de typosquatting y URLs)
con VotingClassifier Soft (LogisticRegression + MultinomialNB + RandomForest).
"""

import sys
import json
import os
import argparse
import joblib
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.pipeline import Pipeline, FeatureUnion
from sklearn.linear_model import LogisticRegression
from sklearn.naive_bayes import MultinomialNB
from sklearn.ensemble import RandomForestClassifier, VotingClassifier

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
DATA_PATH = os.path.join(BASE_DIR, "emails_dataset.json")
MODEL_PATH = os.path.join(BASE_DIR, "phishing_classifier.joblib")


def build_and_train_pipeline(dataset):
    X = [str(item.get("correo", "")).strip() for item in dataset if item.get("correo")]
    y = [str(item.get("label", "legitimo")).strip() for item in dataset if item.get("correo")]

    features = FeatureUnion([
        ("word_tfidf", TfidfVectorizer(
            lowercase=True,
            ngram_range=(1, 2),
            sublinear_tf=True,
            max_features=8000
        )),
        ("char_tfidf", TfidfVectorizer(
            lowercase=True,
            analyzer="char_wb",
            ngram_range=(3, 5),
            sublinear_tf=True,
            max_features=8000
        ))
    ])

    ensemble = VotingClassifier(
        estimators=[
            ("lr", LogisticRegression(C=2.0, max_iter=1000, class_weight="balanced")),
            ("nb", MultinomialNB(alpha=0.1)),
            ("rf", RandomForestClassifier(n_estimators=120, random_state=42, class_weight="balanced"))
        ],
        voting="soft",
        weights=[2, 1, 2]
    )

    pipeline = Pipeline([
        ("features", features),
        ("classifier", ensemble)
    ])
    pipeline.fit(X, y)
    joblib.dump(pipeline, MODEL_PATH)
    return pipeline


def load_or_train_pipeline():
    if os.path.exists(MODEL_PATH):
        try:
            return joblib.load(MODEL_PATH)
        except Exception as e:
            sys.stderr.write(f"Error cargando modelo: {e}\n")

    with open(DATA_PATH, "r", encoding="utf-8") as f:
        data = json.load(f)
    return build_and_train_pipeline(data.get("dataset", []))


def compute_risk_score(prediction, prob_phishing):
    risk_score = int(round(prob_phishing * 100))
    if prediction == "phishing" and risk_score < 68:
        risk_score = 75
    elif prediction == "legitimo" and risk_score > 30:
        risk_score = 18
    return risk_score


def predict_email(text):
    pipeline = load_or_train_pipeline()
    clean_text = text.strip() if text else ""
    if not clean_text:
        return {"success": False, "error": "Texto vacío"}

    prediction = str(pipeline.predict([clean_text])[0])
    probs = pipeline.predict_proba([clean_text])[0]
    classes = list(pipeline.classes_)

    phishing_idx = classes.index("phishing") if "phishing" in classes else 1
    legitimo_idx = classes.index("legitimo") if "legitimo" in classes else 0

    prob_phishing = float(probs[phishing_idx])
    prob_legitimo = float(probs[legitimo_idx])
    risk_score = compute_risk_score(prediction, prob_phishing)

    return {
        "success": True,
        "prediction": prediction,
        "is_phishing": (prediction == "phishing"),
        "confidence": round(float(max(probs) * 100), 2),
        "risk_score": risk_score,
        "status": "critico" if prediction == "phishing" else "seguro",
        "probabilities": {
            "phishing": round(prob_phishing, 4),
            "legitimo": round(prob_legitimo, 4)
        },
        "engine": "Scikit-Learn Ensemble (Word+Char TF-IDF + LR/NB/RF)"
    }


def predict_batch_items(items):
    pipeline = load_or_train_pipeline()
    classes = list(pipeline.classes_)
    phishing_idx = classes.index("phishing") if "phishing" in classes else 1

    clean_texts = [str(x.get("text", "")).strip() or "vacio" for x in items]
    predictions = pipeline.predict(clean_texts)
    probabilities = pipeline.predict_proba(clean_texts)

    results = {}
    for i, item in enumerate(items):
        item_id = str(item.get("id", i))
        pred = str(predictions[i])
        probs = probabilities[i]
        p_phish = float(probs[phishing_idx])
        risk_score = compute_risk_score(pred, p_phish)

        results[item_id] = {
            "prediction": pred,
            "is_phishing": (pred == "phishing"),
            "confidence": round(float(max(probs) * 100), 2),
            "risk_score": risk_score,
            "status": "critico" if pred == "phishing" else "seguro",
            "engine": "Scikit-Learn Ensemble (Word+Char TF-IDF + LR/NB/RF)"
        }

    return {"success": True, "batch": results}


def retrain_full():
    with open(DATA_PATH, "r", encoding="utf-8") as f:
        data = json.load(f)
    dataset = data.get("dataset", [])
    build_and_train_pipeline(dataset)
    return {
        "success": True,
        "message": "Modelo Ensemble reentrenado con éxito.",
        "total_dataset": len(dataset),
        "legitimos": sum(1 for d in dataset if d["label"] == "legitimo"),
        "phishing": sum(1 for d in dataset if d["label"] == "phishing")
    }


def add_feedback_and_retrain(label, text):
    if label not in ["legitimo", "phishing"]:
        return {"success": False, "error": "Etiqueta inválida. Debe ser 'legitimo' o 'phishing'"}

    clean_text = text.strip()
    if len(clean_text) < 5:
        return {"success": False, "error": "Texto demasiado corto para entrenar"}

    with open(DATA_PATH, "r", encoding="utf-8") as f:
        data = json.load(f)
    dataset = data.get("dataset", [])

    # Evitar duplicados exactos
    if not any(d.get("correo") == clean_text and d.get("label") == label for d in dataset):
        dataset.append({"label": label, "correo": clean_text})
        with open(DATA_PATH, "w", encoding="utf-8") as f:
            json.dump({"dataset": dataset}, f, ensure_ascii=False, indent=2)

    build_and_train_pipeline(dataset)

    return {
        "success": True,
        "message": f"Nuevo correo incorporado como '{label}'. Modelo Ensemble reentrenado.",
        "total_dataset": len(dataset),
        "legitimos": sum(1 for d in dataset if d["label"] == "legitimo"),
        "phishing": sum(1 for d in dataset if d["label"] == "phishing")
    }


def main():
    parser = argparse.ArgumentParser(description="Veritas Local ML Ensemble Classifier")
    parser.add_argument("--predict", type=str, help="Texto del correo a predecir")
    parser.add_argument("--batch-file", type=str, help="Ruta de archivo JSON con lote de correos")
    parser.add_argument("--feedback", type=str, choices=["legitimo", "phishing"], help="Etiqueta para corregir falso positivo/negativo")
    parser.add_argument("--text", type=str, help="Contenido del correo para feedback")
    parser.add_argument("--retrain", action="store_true", help="Reentrenar modelo Ensemble completo")

    args = parser.parse_args()

    if args.retrain:
        print(json.dumps(retrain_full(), ensure_ascii=False))
        return

    if args.feedback and args.text:
        print(json.dumps(add_feedback_and_retrain(args.feedback, args.text), ensure_ascii=False))
        return

    if args.batch_file and os.path.exists(args.batch_file):
        try:
            with open(args.batch_file, "r", encoding="utf-8") as f:
                items = json.load(f)
            print(json.dumps(predict_batch_items(items), ensure_ascii=False))
            return
        except Exception as e:
            print(json.dumps({"success": False, "error": str(e)}))
            return

    if args.predict:
        print(json.dumps(predict_email(args.predict), ensure_ascii=False))
        return

    parser.print_help()


if __name__ == "__main__":
    main()
