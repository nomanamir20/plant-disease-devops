import base64
import json
import urllib.request

# Load a real leaf image from your dataset
image_path = "dataset/Tomato_Early_blight/0001_0001.JPG"

# Try to find any image in the dataset
import os
for folder in os.listdir("dataset"):
    folder_path = os.path.join("dataset", folder)
    if os.path.isdir(folder_path):
        for fname in os.listdir(folder_path):
            if fname.lower().endswith((".jpg", ".jpeg", ".png")):
                image_path = os.path.join(folder_path, fname)
                break
        break

print("Testing with image: " + image_path)

# Read and encode image to base64
with open(image_path, "rb") as f:
    b64_image = base64.b64encode(f.read()).decode("utf-8")

# Send POST request to /predict
import urllib.request
import json

data = json.dumps({"image": b64_image}).encode("utf-8")
req  = urllib.request.Request(
    "http://127.0.0.1:5000/predict",
    data    = data,
    headers = {"Content-Type": "application/json"},
    method  = "POST"
)

print("Sending request to /predict...")
with urllib.request.urlopen(req) as response:
    result = json.loads(response.read().decode("utf-8"))

print("\n===== PREDICT RESULT =====")
print("Disease    : " + result["disease"])
print("Confidence : " + str(result["confidence"]) + "%")
print("Treatment  : " + result["treatment"][:80] + "...")
if result.get("heatmap"):
    print("Heatmap    : base64 generated (" + str(len(result["heatmap"])) + " chars)")
else:
    print("Heatmap    : Not generated")

# Save heatmap to file so we can view it
if result.get("heatmap"):
    heatmap_data = base64.b64decode(result["heatmap"])
    with open("test_heatmap.png", "wb") as f:
        f.write(heatmap_data)
    print("Heatmap saved as test_heatmap.png - open it to view!")

print("\n===== COMPARE RESULT =====")
compare_req = urllib.request.Request("http://127.0.0.1:5000/compare")
with urllib.request.urlopen(compare_req) as response:
    compare = json.loads(response.read().decode("utf-8"))

print("CNN : " + str(compare["cnn"]) + "%")
print("SVM : " + str(compare["svm"]) + "%")
print("KNN : " + str(compare["knn"]) + "%")
print("RF  : " + str(compare["rf"])  + "%")
print("\nAll endpoints working perfectly!")