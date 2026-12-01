from fastembed import TextEmbedding
from qdrant_client import QdrantClient, models

MODEL = "sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2"
COLLECTION = "chunks"

model = TextEmbedding(MODEL)
client = QdrantClient(path="qdrant_data")  # local folder, server nahi chahiye

if client.collection_exists(COLLECTION):
    client.delete_collection(COLLECTION)

client.create_collection(
    COLLECTION,
    vectors_config=models.VectorParams(size=384, distance=models.Distance.COSINE),
)

docs = [
    (1, "Return 7 din ke andar ho sakta hai, product unused hona chahiye."),
    (1, "Delivery Lahore mein 2 din aur baaqi shehron mein 4 din lagte hain."),
    (2, "Return 30 din ke andar ho sakta hai, receipt zaroori hai."),
    (2, "Hum sirf Karachi mein delivery karte hain."),
]

vectors = list(model.embed([text for _, text in docs]))

client.upsert(
    COLLECTION,
    points=[
        models.PointStruct(
            id=i,
            vector=vec.tolist(),
            payload={"business_id": biz, "text": text},
        )
        for i, ((biz, text), vec) in enumerate(zip(docs, vectors))
    ],
)


def search(business_id: int, question: str):
    qvec = list(model.embed([question]))[0].tolist()
    res = client.query_points(
        COLLECTION,
        query=qvec,
        query_filter=models.Filter(
            must=[
                models.FieldCondition(
                    key="business_id", match=models.MatchValue(value=business_id)
                )
            ]
        ),
        limit=2,
    )
    return [(round(p.score, 3), p.payload["text"]) for p in res.points]


for biz in (1, 2):
    print(f"\n--- Business {biz}: 'return kitne din mein hota hai?' ---")
    for score, text in search(biz, "return kitne din mein hota hai?"):
        print(score, text)