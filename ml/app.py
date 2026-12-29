from pathlib import Path

import joblib
from fastapi import FastAPI
from pydantic import BaseModel, Field

# hanya memuat model buatan sendiri (file joblib dari pihak lain tidak aman)
model = joblib.load(Path(__file__).parent / "model.joblib")
app = FastAPI()


class Ticket(BaseModel):
    text: str = Field(min_length=3, max_length=2200)


@app.post("/predict")
def predict(ticket: Ticket):
    scores = model.predict_proba([ticket.text])[0]
    best = scores.argmax()
    return {"category": str(model.classes_[best]), "confidence": round(float(scores[best]), 3)}
