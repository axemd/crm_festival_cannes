#!/usr/bin/env python3
"""
Serveur HTTP pour embeddings + extraction d'entites spaCy.

Modele embeddings : paraphrase-multilingual-MiniLM-L12-v2 (multilingue, 384 dimensions)
Usage : python bin/chatbot/embedding_server.py [--port 5776] [--model MODEL_NAME] [--spacy-model MODEL]

Endpoints :
  POST /embed    - { "text": "..." } ou { "text": ["...", "..."] } -> { "embeddings": [[...], ...] }
  POST /extract  - { "text": "..." } -> { "entities": [...], "structured": {...} }
  GET  /health   - { "status": "ok", "model": "...", "spacy_model": "..." }
"""

import argparse
import os
import sys
import json
import re

from flask import Flask, request, jsonify
import spacy
from spacy.pipeline import EntityRuler

app = Flask(__name__)

_model = None
_model_name = None
_nlp = None
_spacy_model_name = None
_dynamic_gazetteer = {
    "films": [],
    "locations": [],
}

KNOWN_SALLES = [
    "debussy",
    "lumiere",
    "bazin",
    "grand theatre",
    "claude debussy",
    "bunuel",
    "agnes varda",
    "soixantieme",
]


def get_model():
    global _model, _model_name
    if _model is None:
        from sentence_transformers import SentenceTransformer
        _model_name = os.environ.get(
            "CHATBOT_MODEL",
            "paraphrase-multilingual-MiniLM-L12-v2",
        )
        print(f"[embedding_server] Chargement du modèle '{_model_name}'…")
        _model = SentenceTransformer(_model_name)
        print(f"[embedding_server] Modèle chargé (dim={_model.get_sentence_embedding_dimension()}).")
    return _model


def get_nlp():
    global _nlp, _spacy_model_name
    if _nlp is not None:
        return _nlp

    requested_model = os.environ.get("CHATBOT_SPACY_MODEL", "fr_core_news_sm")
    _spacy_model_name = requested_model

    try:
        _nlp = spacy.load(requested_model)
        print(f"[embedding_server] spaCy model loaded: '{requested_model}'")
    except Exception:
        print(f"[embedding_server] spaCy model '{requested_model}' unavailable, fallback to blank(fr)")
        _nlp = spacy.blank("fr")
        _spacy_model_name = "blank_fr"

    if "entity_ruler" not in _nlp.pipe_names:
        _nlp.add_pipe("entity_ruler", config={"overwrite_ents": False})

    refresh_entity_patterns(_nlp)

    return _nlp


def refresh_entity_patterns(nlp):
    ruler = nlp.get_pipe("entity_ruler")
    ruler.clear()

    add_entity_patterns(ruler)


def add_entity_patterns(ruler: EntityRuler):
    patterns = []

    all_locations = list(KNOWN_SALLES) + list(_dynamic_gazetteer.get("locations", []))

    for salle in dedupe_values(all_locations):
        words = salle.split(" ")
        patterns.append({"label": "LOCATION", "pattern": [{"LOWER": w} for w in words]})

    for film in dedupe_values(_dynamic_gazetteer.get("films", [])):
        words = [w for w in film.split(" ") if w.strip()]
        if len(words) < 1:
            continue
        patterns.append({"label": "FILM", "pattern": [{"LOWER": w} for w in words]})

    patterns.extend([
        {"label": "TIME_CONTEXT", "pattern": [{"LOWER": "ce"}, {"LOWER": "soir"}]},
        {"label": "TIME_CONTEXT", "pattern": [{"LOWER": "ce"}, {"LOWER": "matin"}]},
        {"label": "TIME_CONTEXT", "pattern": [{"LOWER": "cet"}, {"LOWER": "apres-midi"}]},
        {"label": "TIME_CONTEXT", "pattern": [{"LOWER": "maintenant"}]},
        {"label": "TIME_CONTEXT", "pattern": [{"LOWER": "en"}, {"LOWER": "ce"}, {"LOWER": "moment"}]},
        {"label": "DATE", "pattern": [{"LOWER": "aujourd'hui"}]},
        {"label": "DATE", "pattern": [{"LOWER": "aujourd"}, {"LOWER": "hui"}]},
        {"label": "DATE", "pattern": [{"LOWER": "demain"}]},
        {"label": "DATE", "pattern": [{"LOWER": "lundi"}]},
        {"label": "DATE", "pattern": [{"LOWER": "mardi"}]},
        {"label": "DATE", "pattern": [{"LOWER": "mercredi"}]},
        {"label": "DATE", "pattern": [{"LOWER": "jeudi"}]},
        {"label": "DATE", "pattern": [{"LOWER": "vendredi"}]},
        {"label": "DATE", "pattern": [{"LOWER": "samedi"}]},
        {"label": "DATE", "pattern": [{"LOWER": "dimanche"}]},
    ])

    ruler.add_patterns(patterns)


def dedupe_values(values):
    seen = set()
    clean = []
    for value in values:
        normalized = normalize_location(str(value))
        if normalized and normalized not in seen:
            clean.append(normalized)
            seen.add(normalized)
    return clean


def normalize_location(value: str) -> str:
    value = value.strip(" .,!?:;\t\n\r").lower()
    value = re.sub(r"\s+", " ", value)
    return value


def extract_film(text: str):
    patterns = [
        r'(?:le\s+)?film\s+["«]?([^"»\?]+)["»]?',
        r'(?:ou|où|quand)\s+passe\s+(?:le\s+film\s+)?["«]?([^"»\?]+)["»]?',
        r'seances?\s+de\s+["«]?([^"»\?]+)["»]?',
    ]

    for pattern in patterns:
        match = re.search(pattern, text, flags=re.IGNORECASE)
        if match:
            film = match.group(1).strip(" .,!?:;\t\n\r")
            if len(film) >= 2:
                return film

    return None


def extract_time_values(text: str):
    between = re.search(r'(?:entre|de)\s+(\d{1,2})(?:[h:](\d{2}))?\s*(?:et|a|à)\s*(\d{1,2})(?:[h:](\d{2}))?', text, flags=re.IGNORECASE)
    if between:
        h1 = int(between.group(1))
        m1 = int(between.group(2) or 0)
        h2 = int(between.group(3))
        m2 = int(between.group(4) or 0)
        return {
            "time_start": f"{h1:02d}:{m1:02d}",
            "time_end": f"{h2:02d}:{m2:02d}",
            "time": None,
        }

    after = re.search(r'apres\s+(\d{1,2})(?:[h:](\d{2}))?', text, flags=re.IGNORECASE)
    if after:
        h = int(after.group(1))
        m = int(after.group(2) or 0)
        return {
            "time_start": f"{h:02d}:{m:02d}",
            "time_end": "23:59",
            "time": None,
        }

    before = re.search(r'avant\s+(\d{1,2})(?:[h:](\d{2}))?', text, flags=re.IGNORECASE)
    if before:
        h = int(before.group(1))
        m = int(before.group(2) or 0)
        return {
            "time_start": "00:00",
            "time_end": f"{h:02d}:{m:02d}",
            "time": None,
        }

    single = re.search(r'\b(\d{1,2})(?:[h:](\d{2}))?\b', text)
    if single:
        h = int(single.group(1))
        m = int(single.group(2) or 0)
        if 0 <= h <= 23 and 0 <= m <= 59:
            return {
                "time": f"{h:02d}:{m:02d}",
                "time_start": None,
                "time_end": None,
            }

    if re.search(r'\bmidi\b', text, flags=re.IGNORECASE):
        return {"time": "12:00", "time_start": None, "time_end": None}
    if re.search(r'\bminuit\b', text, flags=re.IGNORECASE):
        return {"time": "00:00", "time_start": None, "time_end": None}

    return {"time": None, "time_start": None, "time_end": None}


def extract_date_value(text: str):
    lower = text.lower()
    if "demain" in lower:
        return "tomorrow"
    if "aujourd" in lower:
        return "today"

    weekday_match = re.search(r'\b(lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche)\b', lower)
    if weekday_match:
        return weekday_match.group(1)

    numeric = re.search(r'\b(\d{1,2}[/-]\d{1,2}(?:[/-]\d{2,4})?)\b', text)
    if numeric:
        return numeric.group(1)

    textual = re.search(r'\b(\d{1,2}\s*(?:janvier|fevrier|février|mars|avril|mai|juin|juillet|aout|août|septembre|octobre|novembre|decembre|décembre))\b', lower)
    if textual:
        return textual.group(1)

    return None


def extract_time_context(text: str):
    lower = text.lower()
    if re.search(r'\b(?:ce\s+)?soir\b', lower):
        return "ce_soir"
    if re.search(r'\b(?:cet\s+)?apres[- ]?midi\b', lower):
        return "cet_apres_midi"
    if re.search(r'\b(?:ce\s+)?matin\b', lower):
        return "ce_matin"
    if re.search(r'\b(?:maintenant|en\s+ce\s+moment|actuellement)\b', lower):
        return "maintenant"
    return None


def extract_structured_entities(text: str):
    nlp = get_nlp()
    doc = nlp(text)

    entities = []
    for ent in doc.ents:
        entities.append({
            "label": ent.label_,
            "text": ent.text,
            "start": ent.start_char,
            "end": ent.end_char,
            "source": "spacy",
        })

    location = None
    for ent in doc.ents:
        if ent.label_ == "LOCATION":
            location = ent.text
            break

    if not location:
        location_match = re.search(r'(?:dans\s+la\s+|de\s+la\s+)?salle\s+([A-Za-zÀ-ÿ0-9\-\s]+)', text, flags=re.IGNORECASE)
        if location_match:
            location = location_match.group(1).strip(" .,!?:;\t\n\r")

    time_data = extract_time_values(text)

    structured = {
        "film": extract_film(text),
        "date": extract_date_value(text),
        "time": time_data["time"],
        "time_start": time_data["time_start"],
        "time_end": time_data["time_end"],
        "location": location,
        "time_context": extract_time_context(text),
    }

    if structured["location"]:
        structured["location"] = normalize_location(structured["location"])

    return entities, structured


def normalize_gazetteer_payload(payload):
    films = payload.get("films", [])
    locations = payload.get("locations", [])

    if not isinstance(films, list):
        films = []
    if not isinstance(locations, list):
        locations = []

    clean_films = dedupe_values(films)
    clean_locations = dedupe_values(locations)

    return {
        "films": clean_films,
        "locations": clean_locations,
    }


# ---------- Routes ---------- #

@app.route("/embed", methods=["POST"])
def embed():
    data = request.get_json(silent=True) or {}
    text = data.get("text", "")

    if isinstance(text, str):
        text = [text]

    if not text or all(t.strip() == "" for t in text):
        return jsonify({"error": "Le champ 'text' est requis et ne doit pas être vide."}), 400

    model = get_model()
    embeddings = model.encode(text, normalize_embeddings=True)

    return jsonify({"embeddings": embeddings.tolist()})


@app.route("/health", methods=["GET"])
def health():
    return jsonify({
        "status": "ok",
        "model": _model_name or os.environ.get("CHATBOT_MODEL", "paraphrase-multilingual-MiniLM-L12-v2"),
        "spacy_model": _spacy_model_name or os.environ.get("CHATBOT_SPACY_MODEL", "fr_core_news_sm"),
        "gazetteer_counts": {
            "films": len(_dynamic_gazetteer.get("films", [])),
            "locations": len(_dynamic_gazetteer.get("locations", [])),
        },
    })


@app.route("/extract", methods=["POST"])
def extract():
    data = request.get_json(silent=True) or {}
    text = data.get("text", "")

    if not isinstance(text, str) or text.strip() == "":
        return jsonify({"error": "Le champ 'text' est requis et ne doit pas etre vide."}), 400

    entities, structured = extract_structured_entities(text)

    return jsonify({
        "entities": entities,
        "structured": structured,
    })


@app.route("/gazetteer", methods=["POST"])
def gazetteer():
    global _dynamic_gazetteer

    data = request.get_json(silent=True) or {}
    normalized = normalize_gazetteer_payload(data)

    _dynamic_gazetteer = normalized

    nlp = get_nlp()
    refresh_entity_patterns(nlp)

    return jsonify({
        "status": "ok",
        "films_count": len(_dynamic_gazetteer["films"]),
        "locations_count": len(_dynamic_gazetteer["locations"]),
    })


# ---------- Main ---------- #

if __name__ == "__main__":
    parser = argparse.ArgumentParser(description="Embedding server for chatbot intent classification")
    parser.add_argument("--port", type=int, default=int(os.environ.get("CHATBOT_EMBEDDING_PORT", "5776")))
    parser.add_argument("--host", type=str, default="127.0.0.1")
    parser.add_argument("--model", type=str, default=None)
    parser.add_argument("--spacy-model", type=str, default=None)
    args = parser.parse_args()

    if args.model:
        os.environ["CHATBOT_MODEL"] = args.model

    if args.spacy_model:
        os.environ["CHATBOT_SPACY_MODEL"] = args.spacy_model

    # Pré-charge le modèle au démarrage
    get_model()
    get_nlp()

    print(f"[embedding_server] Démarrage sur http://{args.host}:{args.port}")
    app.run(host=args.host, port=args.port, debug=False)

