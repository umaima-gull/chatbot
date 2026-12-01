import hmac
import os
from contextlib import asynccontextmanager

from dotenv import load_dotenv
from fastapi import Depends, FastAPI, Header, HTTPException
from fastembed import TextEmbedding
from pydantic import BaseModel, Field
from qdrant_client import QdrantClient, models

load_dotenv()

API_KEY = os.getenv("AI_API_KEY", "")
QDRANT_PATH = os.getenv("QDRANT_PATH", "qdrant_store")
EMBED_MODEL = os.getenv("EMBED_MODEL", "intfloat/multilingual-e5-large")
CACHE_DIR = os.getenv("MODEL_CACHE_DIR") or None
COLLECTION = "chunks"
DIM = 1024

state = {}


@asynccontextmanager
async def lifespan(app: FastAPI):
    state["model"] = TextEmbedding(EMBED_MODEL, cache_dir=CACHE_DIR)
    client = QdrantClient(path=QDRANT_PATH)
    if not client.collection_exists(COLLECTION):
        client.create_collection(
            COLLECTION,
            vectors_config=models.VectorParams(size=DIM, distance=models.Distance.COSINE),
        )
    state["client"] = client
    yield
    client.close()


app = FastAPI(title="AI Support Service", lifespan=lifespan)


def require_key(x_api_key: str = Header(default="")):
    if not API_KEY or not hmac.compare_digest(x_api_key, API_KEY):
        raise HTTPException(status_code=401, detail="Invalid API key")


class ChunkIn(BaseModel):
    id: int
    document_id: int
    text: str = Field(min_length=1, max_length=5000)


class IngestIn(BaseModel):
    business_id: int
    chunks: list[ChunkIn] = Field(min_length=1, max_length=200)


class SearchIn(BaseModel):
    business_id: int
    query: str = Field(min_length=1, max_length=1000)
    limit: int = Field(default=5, ge=1, le=10)


def business_filter(business_id: int, document_id: int | None = None) -> models.Filter:
    must = [models.FieldCondition(key="business_id", match=models.MatchValue(value=business_id))]
    if document_id is not None:
        must.append(models.FieldCondition(key="document_id", match=models.MatchValue(value=document_id)))
    return models.Filter(must=must)


@app.get("/health")
def health():
    return {"status": "ok", "service": "ai-service"}


@app.post("/ingest", dependencies=[Depends(require_key)])
def ingest(body: IngestIn):
    vectors = list(state["model"].embed(["passage: " + c.text for c in body.chunks]))

    state["client"].upsert(
        COLLECTION,
        points=[
            models.PointStruct(
                id=c.id,  # Laravel ke document_chunks.id, jo sab businesses mein unique hai
                vector=v.tolist(),
                payload={
                    "business_id": body.business_id,
                    "document_id": c.document_id,
                    "text": c.text,
                },
            )
            for c, v in zip(body.chunks, vectors)
        ],
    )
    return {"ingested": len(body.chunks)}


@app.post("/search", dependencies=[Depends(require_key)])
def search(body: SearchIn):
    qvec = list(state["model"].embed(["query: " + body.query]))[0].tolist()

    res = state["client"].query_points(
        COLLECTION,
        query=qvec,
        query_filter=business_filter(body.business_id),
        limit=body.limit,
    )
    return {
        "results": [
            {
                "chunk_id": p.id,
                "document_id": p.payload["document_id"],
                "score": round(p.score, 3),
                "text": p.payload["text"],
            }
            for p in res.points
        ]
    }


@app.delete("/documents/{document_id}", dependencies=[Depends(require_key)])
def delete_document(document_id: int, business_id: int):
    state["client"].delete(
        COLLECTION,
        points_selector=models.FilterSelector(filter=business_filter(business_id, document_id)),
    )
    return {"deleted_document": document_id}