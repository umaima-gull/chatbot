import time
import numpy as np
from fastembed import TextEmbedding

CORPUS = [
    "Product delivery ke 7 din ke andar return ho sakta hai, product unused aur original packing mein hona chahiye.",
    "Refund approve hone ke baad 5 se 7 working days mein aap ke original payment method mein wapas aata hai.",
    "Lahore, Karachi aur Islamabad mein delivery 2 se 3 din mein hoti hai, baaqi shehron mein 4 se 6 din lagte hain.",
    "Rs 3000 se zyada ke order par delivery free hai, us se kam par Rs 200 delivery charges hain.",
    "Cash on delivery tamam shehron mein available hai, lekin Rs 50,000 se zyada ke order par advance payment zaroori hai.",
    "Order dispatch hone se pehle cancel ho sakta hai. Dispatch ke baad cancel nahi hota, sirf return ho sakta hai.",
    "Agar product kharab ya toota hua mile to 48 ghante ke andar photo ke saath humein batayein, hum replacement bhejenge.",
    "Size exchange delivery ke 7 din ke andar free hai, bas product pehna hua na ho.",
    "Hamari support team Monday se Saturday subah 10 baje se raat 8 baje tak available hai.",
    "Electronics par 1 saal ki warranty hai jis mein manufacturing fault shamil hai, pani se hone wala nuksan nahi.",
    "Hum Visa, Mastercard, JazzCash, Easypaisa aur bank transfer qabool karte hain.",
    "آرڈر ڈسپیچ ہونے کے بعد ٹریکنگ نمبر واٹس ایپ اور ای میل پر بھیج دیا جاتا ہے۔",
]

# (sawal, sahi chunk ka number)
QUESTIONS = [
    ("return kitne din mein hota hai?", 0),
    ("mera paisa wapas kab milega?", 1),
    ("Multan mein parcel kitne din mein pohanchega?", 2),
    ("shipping free kab hoti hai?", 3),
    ("bohat mehenga order hai, cash on delivery ho sakti hai?", 4),
    ("kya main order cancel kar sakta hoon jab wo bhej diya gaya ho?", 5),
    ("product kharab nikla to kya karun?", 6),
    ("jootay ka size chota hai badal sakte hain?", 7),
    ("aap ke office ka waqt kya hai?", 8),
    ("mobile kharab ho jaye to kya guarantee milti hai?", 9),
    ("kya easypaisa se payment ho jati hai?", 10),
    ("mera tracking number kahan se milega?", 11),
]

MODELS = [
    ("intfloat/multilingual-e5-large", "query: ", "passage: "),
]


def norm(m):
    return m / np.linalg.norm(m, axis=1, keepdims=True)


for name, qp, pp in MODELS:
    print(f"\n=== {name} ===")
    try:
        t = time.time()
        model = TextEmbedding(name)
        docs = norm(np.array(list(model.embed([pp + c for c in CORPUS]))))
        qs = norm(np.array(list(model.embed([qp + q for q, _ in QUESTIONS]))))
        scores = qs @ docs.T
        secs = time.time() - t
    except Exception as e:
        print("ERROR:", e)
        continue

    correct, margins, wrong = 0, [], []
    for i, (q, exp) in enumerate(QUESTIONS):
        row = scores[i]
        top = int(np.argmax(row))
        best_wrong = max(v for j, v in enumerate(row) if j != exp)
        margins.append(row[exp] - best_wrong)
        if top == exp:
            correct += 1
        else:
            wrong.append((q, top))

    top3 = sum(
        1 for i, (q, exp) in enumerate(QUESTIONS)
        if exp in np.argsort(-scores[i])[:3]
    )

    print(f"Sahi (top-1): {correct}/{len(QUESTIONS)}")
    print(f"Sahi top-3 ke andar: {top3}/{len(QUESTIONS)}")
    print(f"Average margin: {np.mean(margins):.3f}")
    print(f"Sahi jawab ka average score: {np.mean([scores[i][e] for i, (_, e) in enumerate(QUESTIONS)]):.3f}")
    print(f"Waqt (load + embed): {secs:.1f}s")
    for q, top in wrong:
        print(f"  GALAT: '{q}' -> chunk {top}")