import os
import numpy as np
import json
import pickle
from skimage.feature import hog
from skimage.io import imread
from skimage.transform import resize
from sklearn.svm import SVC
from sklearn.neighbors import KNeighborsClassifier
from sklearn.ensemble import RandomForestClassifier
from sklearn.model_selection import train_test_split
from sklearn.metrics import accuracy_score
from sklearn.preprocessing import LabelEncoder

DATASET_DIR = "dataset"
IMG_SIZE = (224, 224)

CLASS_NAMES = [
    "Potato___Early_blight",
    "Potato___healthy",
    "Tomato_Early_blight",
    "Tomato_Late_blight",
    "Tomato_healthy"
]

print("Loading images and extracting HOG features...")
X = []
y = []

for label in CLASS_NAMES:
    folder = os.path.join(DATASET_DIR, label)
    if not os.path.exists(folder):
        print("Folder not found: " + folder)
        continue
    count = 0
    for fname in os.listdir(folder):
        if fname.lower().endswith((".jpg", ".jpeg", ".png")):
            fpath = os.path.join(folder, fname)
            try:
                img = imread(fpath)
                img = resize(img, IMG_SIZE)
                if img.ndim == 2:
                    img = np.stack([img]*3, axis=-1)
                if img.shape[2] == 4:
                    img = img[:,:,:3]
                feat = hog(img, pixels_per_cell=(16,16), cells_per_block=(2,2), channel_axis=-1)
                X.append(feat)
                y.append(label)
                count += 1
            except Exception as e:
                pass
    print("  " + label + ": " + str(count) + " images loaded")

X = np.array(X)
le = LabelEncoder()
y_enc = le.fit_transform(y)
print("Total samples: " + str(len(X)))
print("Feature vector size: " + str(X.shape[1]))

X_train, X_test, y_train, y_test = train_test_split(
    X, y_enc, test_size=0.20, random_state=42, stratify=y_enc
)
print("Train: " + str(len(X_train)) + " | Test: " + str(len(X_test)))

print("Training SVM...")
svm = SVC(kernel="rbf", C=10, probability=True, random_state=42)
svm.fit(X_train, y_train)
svm_acc = accuracy_score(y_test, svm.predict(X_test))
print("SVM Accuracy: " + str(round(svm_acc*100, 2)) + "%")

print("Training KNN...")
knn = KNeighborsClassifier(n_neighbors=5)
knn.fit(X_train, y_train)
knn_acc = accuracy_score(y_test, knn.predict(X_test))
print("KNN Accuracy: " + str(round(knn_acc*100, 2)) + "%")

print("Training Random Forest...")
rf = RandomForestClassifier(n_estimators=100, random_state=42)
rf.fit(X_train, y_train)
rf_acc = accuracy_score(y_test, rf.predict(X_test))
print("RF Accuracy: " + str(round(rf_acc*100, 2)) + "%")

print("Saving models...")
with open("model/svm_model.pkl", "wb") as f:
    pickle.dump(svm, f)
with open("model/knn_model.pkl", "wb") as f:
    pickle.dump(knn, f)
with open("model/rf_model.pkl", "wb") as f:
    pickle.dump(rf, f)

accuracy_data = {
    "cnn": 96.58,
    "svm": round(svm_acc * 100, 2),
    "knn": round(knn_acc * 100, 2),
    "rf" : round(rf_acc  * 100, 2)
}
with open("models_accuracy.json", "w") as f:
    json.dump(accuracy_data, f)

print("CNN : 96.58%")
print("SVM : " + str(round(svm_acc*100, 2)) + "%")
print("KNN : " + str(round(knn_acc*100, 2)) + "%")
print("RF  : " + str(round(rf_acc*100,  2)) + "%")
print("All done! models_accuracy.json saved.")