import csv
from pathlib import Path

import joblib
from sklearn.calibration import CalibratedClassifierCV
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics import classification_report
from sklearn.model_selection import StratifiedKFold, cross_val_predict
from sklearn.pipeline import make_pipeline, make_union
from sklearn.svm import LinearSVC

BASE = Path(__file__).parent

with open(BASE / "tickets.csv", encoding="utf-8") as f:
    rows = list(csv.DictReader(f))
X = [r["text"] for r in rows]
y = [r["category"] for r in rows]

# n-gram karakter membantu untuk salah ketik dan imbuhan
model = make_pipeline(
    make_union(
        TfidfVectorizer(ngram_range=(1, 2), sublinear_tf=True),
        TfidfVectorizer(analyzer="char_wb", ngram_range=(3, 5), sublinear_tf=True),
    ),
    CalibratedClassifierCV(LinearSVC(), cv=5),
)

cv = StratifiedKFold(n_splits=5, shuffle=True, random_state=42)
print(classification_report(y, cross_val_predict(model, X, y, cv=cv), digits=3))

model.fit(X, y)
joblib.dump(model, BASE / "model.joblib")
print("Model tersimpan")
