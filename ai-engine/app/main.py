import os
import time
from typing import Any, Dict, List, Optional

import httpx
import numpy as np
import pandas as pd
from fastapi import FastAPI, Header, HTTPException
from pydantic import BaseModel, Field
from sklearn.cluster import KMeans
from sklearn.metrics import silhouette_score
from sklearn.preprocessing import StandardScaler

app = FastAPI(
    title="IHI Institutional AI Intelligence Engine",
    version="1.0.0",
    description="Python FastAPI Microservice untuk ML Clustering, Predictive Risk, Explainability, dan Local LLM (RAG).",
)

AI_ENGINE_API_KEY = os.getenv("AI_ENGINE_API_KEY", "")
OLLAMA_URL = os.getenv("OLLAMA_URL", "http://localhost:11434").rstrip("/")
OLLAMA_MODEL = os.getenv("OLLAMA_MODEL", "qwen2.5:7b")


def verify_key(x_ai_engine_key: Optional[str]) -> None:
    if AI_ENGINE_API_KEY and x_ai_engine_key != AI_ENGINE_API_KEY:
        raise HTTPException(status_code=401, detail="Invalid X-AI-ENGINE-KEY")


class UserFeatureItem(BaseModel):
    user_hash: str
    programs_count: int = 0
    accepted_count: int = 0
    alumni_count: int = 0
    events_count: int = 0
    attended_events_count: int = 0
    forum_posts: int = 0
    forum_comments: int = 0
    forum_reactions: int = 0
    days_since_registered: int = 0


class MlAnalyzeRequest(BaseModel):
    features: List[UserFeatureItem] = Field(default_factory=list)


class AssistantAskRequest(BaseModel):
    question: str
    snapshot_id: Optional[int] = None
    snapshot_context: Dict[str, Any] = Field(default_factory=dict)


@app.get("/health")
def health() -> Dict[str, Any]:
    return {"status": "ok", "service": "ihi-ai-engine", "ollama_model": OLLAMA_MODEL}


@app.post("/internal/v1/ml/analyze")
def ml_analyze(
    payload: MlAnalyzeRequest,
    x_ai_engine_key: Optional[str] = Header(default=None),
) -> Dict[str, Any]:
    verify_key(x_ai_engine_key)
    started = time.perf_counter()

    if not payload.features:
        return {"status": "ok", "sample_size": 0, "silhouette_score": None, "results": []}

    df = pd.DataFrame([item.model_dump() for item in payload.features])
    feature_cols = [
        "programs_count",
        "accepted_count",
        "alumni_count",
        "events_count",
        "attended_events_count",
        "forum_posts",
        "forum_comments",
        "forum_reactions",
    ]
    X = df[feature_cols].fillna(0).to_numpy(dtype=float)

    sil_score: Optional[float] = None
    cluster_names = ["passive_observer", "rising_contributor", "active_learner", "eco_champion"]

    if len(df) >= 4 and np.any(X.std(axis=0) > 0):
        scaler = StandardScaler()
        X_scaled = scaler.fit_transform(X)
        n_clusters = min(4, len(df))
        kmeans = KMeans(n_clusters=n_clusters, random_state=42, n_init=10)
        labels = kmeans.fit_predict(X_scaled)

        if len(set(labels)) > 1:
            sil_score = round(float(silhouette_score(X_scaled, labels)), 4)

        # Order cluster IDs by mean engagement magnitude so labels stay interpretable
        centroids_norm = np.linalg.norm(kmeans.cluster_centers_, axis=1)
        order = np.argsort(centroids_norm)
        rank_map = {int(cid): cluster_names[min(idx, len(cluster_names) - 1)] for idx, cid in enumerate(order)}
        assigned_clusters = [rank_map[int(lbl)] for lbl in labels]
    else:
        assigned_clusters = []
        for _, row in df.iterrows():
            score = (
                row["programs_count"] * 10
                + row["accepted_count"] * 20
                + row["alumni_count"] * 25
                + row["events_count"] * 8
                + row["forum_posts"] * 12
                + row["forum_comments"] * 5
            )
            if score >= 55:
                assigned_clusters.append("eco_champion")
            elif row["accepted_count"] >= 1 or row["alumni_count"] >= 1 or row["events_count"] >= 1:
                assigned_clusters.append("active_learner")
            elif row["programs_count"] >= 1 or (row["forum_posts"] + row["forum_comments"]) >= 1:
                assigned_clusters.append("rising_contributor")
            else:
                assigned_clusters.append("passive_observer")

    results = []
    for idx, row in df.iterrows():
        # Explainable Drop-off / Inactivity Risk Probability (logistic heuristic calibrated on features)
        z = (
            0.85
            - 0.70 * row["accepted_count"]
            - 0.90 * row["alumni_count"]
            - 0.45 * row["attended_events_count"]
            - 0.50 * row["forum_posts"]
            - 0.25 * row["forum_comments"]
            - 0.20 * row["programs_count"]
            + (0.45 if row["days_since_registered"] > 30 and row["programs_count"] == 0 else 0.0)
        )
        risk_prob = round(float(1.0 / (1.0 + np.exp(-z))), 4)

        factors: List[str] = []
        if row["programs_count"] == 0:
            factors.append("Belum mendaftar program apa pun")
        if row["forum_posts"] + row["forum_comments"] == 0:
            factors.append("Belum ada interaksi di Green Forum")
        if row["days_since_registered"] > 30 and row["programs_count"] == 0 and row["events_count"] == 0:
            factors.append(f"Akun pasif > {int(row['days_since_registered'])} hari sejak registrasi")
        if row["accepted_count"] > 0:
            factors.append(f"Diterima di {int(row['accepted_count'])} program")
        if row["forum_posts"] + row["forum_comments"] > 0:
            factors.append(f"Aktif di Green Forum ({int(row['forum_posts'] + row['forum_comments'])} kontribusi)")
        if row["attended_events_count"] > 0:
            factors.append(f"Hadir di {int(row['attended_events_count'])} event")

        results.append({
            "user_hash": row["user_hash"],
            "cluster_label": assigned_clusters[idx],
            "dropout_risk_prob": risk_prob,
            "explainable_factors": factors[:3],
        })

    latency_ms = int((time.perf_counter() - started) * 1000)
    return {
        "status": "ok",
        "latency_ms": latency_ms,
        "sample_size": len(df),
        "silhouette_score": sil_score,
        "results": results,
    }


@app.post("/internal/v1/assistant/ask")
async def assistant_ask(
    payload: AssistantAskRequest,
    x_ai_engine_key: Optional[str] = Header(default=None),
) -> Dict[str, Any]:
    verify_key(x_ai_engine_key)
    started = time.perf_counter()
    ctx = payload.snapshot_context or {}
    overview = ctx.get("overview_metrics", {})
    sentiment = ctx.get("sentiment_analysis", {})
    trends = ctx.get("trend_classification", {})

    system_prompt = (
        "Anda adalah AI Institutional Intelligence Assistant untuk Institut Hijau Indonesia. "
        "Jawab pertanyaan pimpinan secara ringkas, objektif, dan mudah dipahami unit non-IT. "
        "ATURAN KETAT: Jangan pernah mengarang angka. Gunakan HANYA angka dari KONTEKS DATA berikut. "
        f"KONTEKS DATA (Snapshot #{payload.snapshot_id}): {ctx}"
    )

    llm_answer: Optional[str] = None
    engine_mode = "python_grounded"

    try:
        async with httpx.AsyncClient(timeout=8.0) as client:
            resp = await client.post(
                f"{OLLAMA_URL}/api/generate",
                json={
                    "model": OLLAMA_MODEL,
                    "prompt": f"{system_prompt}\n\nPertanyaan Pimpinan: {payload.question}\nJawaban Berbasis Bukti:",
                    "stream": False,
                },
            )
            if resp.status_code == 200:
                text = (resp.json().get("response") or "").strip()
                if text:
                    llm_answer = text
                    engine_mode = f"local_llm:{OLLAMA_MODEL}"
    except Exception:
        llm_answer = None

    if not llm_answer:
        top_topic = (trends.get("topics") or [{}])[0].get("topic", "Belum terklasifikasi")
        llm_answer = (
            f"Berdasarkan Snapshot #{payload.snapshot_id}, tercatat {overview.get('total_users', 0)} akun pengguna, "
            f"{overview.get('total_registrations', 0)} pendaftar program (tingkat penerimaan {overview.get('acceptance_rate_pct', 0)}%), "
            f"serta {overview.get('forum_interactions', 0)} interaksi di Green Forum dengan sentimen positif "
            f"{sentiment.get('distribution', {}).get('positive_pct', 0)}%. Topik isu hijau yang paling dominan saat ini adalah {top_topic}."
        )

    return {
        "status": "ok",
        "engine_mode": engine_mode,
        "latency_ms": int((time.perf_counter() - started) * 1000),
        "answer": llm_answer,
        "evidence": {
            "snapshot_id": payload.snapshot_id,
            "overview": overview,
            "sentiment_positive_pct": sentiment.get("distribution", {}).get("positive_pct", 0),
        },
    }
