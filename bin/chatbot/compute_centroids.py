#!/usr/bin/env python3
"""
Pré-calcul des centroids d'intent pour la classification sémantique.

Lit les exemples depuis config/chatbot/intent_examples.json,
génère les embeddings, calcule un centroid normalisé par intent,
et sauvegarde le résultat dans var/chatbot/centroids.json.

Usage :
  python bin/chatbot/compute_centroids.py [--examples PATH] [--output PATH] [--model MODEL]
"""

import argparse
import json
import os
import sys

import numpy as np
from sentence_transformers import SentenceTransformer


def compute_centroids(examples_path: str, output_path: str, model_name: str) -> None:
    # Charger les exemples
    with open(examples_path, "r", encoding="utf-8") as f:
        examples = json.load(f)

    print(f"[compute_centroids] {len(examples)} intents trouvés dans {examples_path}")
    print(f"[compute_centroids] Chargement du modèle '{model_name}'…")

    model = SentenceTransformer(model_name)
    dimension = model.get_sentence_embedding_dimension()

    print(f"[compute_centroids] Modèle chargé (dimension={dimension})")

    intents_data = {}
    total_phrases = 0

    for intent, phrases in examples.items():
        if not phrases:
            print(f"  ⚠ Intent '{intent}' : aucune phrase, ignoré.")
            continue

        embeddings = model.encode(phrases, normalize_embeddings=True)
        centroid = np.mean(embeddings, axis=0)

        # Normaliser le centroid (L2)
        norm = np.linalg.norm(centroid)
        if norm > 1e-10:
            centroid = centroid / norm

        intents_data[intent] = {
            "centroid": centroid.tolist(),
            "examples_count": len(phrases),
        }

        total_phrases += len(phrases)
        print(f"  ✓ {intent}: {len(phrases)} exemples → centroid calculé")

    # Vérification de séparation : similarité inter-centroids
    print("\n[compute_centroids] Matrice de similarité inter-centroids :")
    intent_names = list(intents_data.keys())
    for i, name_a in enumerate(intent_names):
        for j, name_b in enumerate(intent_names):
            if j <= i:
                continue
            ca = np.array(intents_data[name_a]["centroid"])
            cb = np.array(intents_data[name_b]["centroid"])
            sim = float(np.dot(ca, cb))
            if sim > 0.85:
                print(f"  ⚠ ATTENTION : {name_a} ↔ {name_b} = {sim:.4f} (trop proches !)")
            elif sim > 0.70:
                print(f"  △ {name_a} ↔ {name_b} = {sim:.4f}")

    # Sauvegarder
    output = {
        "model": model_name,
        "dimension": dimension,
        "total_examples": total_phrases,
        "intents": intents_data,
    }

    os.makedirs(os.path.dirname(output_path), exist_ok=True)

    with open(output_path, "w", encoding="utf-8") as f:
        json.dump(output, f, ensure_ascii=False, indent=2)

    print(f"\n[compute_centroids] Centroids sauvegardés dans {output_path}")
    print(f"[compute_centroids] {len(intents_data)} intents, {total_phrases} phrases, dimension {dimension}")


if __name__ == "__main__":
    # Résoudre le répertoire racine du projet
    project_root = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))

    parser = argparse.ArgumentParser(description="Compute intent centroids for semantic chatbot classification")
    parser.add_argument(
        "--examples",
        type=str,
        default=os.path.join(project_root, "config", "chatbot", "intent_examples.json"),
        help="Path to intent examples JSON file",
    )
    parser.add_argument(
        "--output",
        type=str,
        default=os.path.join(project_root, "var", "chatbot", "centroids.json"),
        help="Path to output centroids JSON file",
    )
    parser.add_argument(
        "--model",
        type=str,
        default=os.environ.get("CHATBOT_MODEL", "paraphrase-multilingual-MiniLM-L12-v2"),
        help="Sentence Transformers model name",
    )
    args = parser.parse_args()

    compute_centroids(args.examples, args.output, args.model)

