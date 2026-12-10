# IHI AI Intelligence Engine (Python FastAPI + Scikit-learn + Local LLM)

Microservice analitik lanjutan untuk **AI-Powered Institutional Intelligence & Decision Support System** Institut Hijau Indonesia.

## Menjalankan dengan Docker Compose

```bash
cd ai-engine
docker compose up -d --build
# Opsional: pull model Local LLM (Qwen 2.5 7B) ke container Ollama
docker exec -it ihi-local-llm ollama pull qwen2.5:7b
```

Lalu tambahkan pada `.env` Laravel (`program.instituthijauindonesia.or.id`):

```env
AI_ENGINE_URL=http://127.0.0.1:8001
AI_ENGINE_API_KEY=ihi-internal-ai-key
```
