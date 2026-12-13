import base64
import json
import urllib.request
import os
import time

# Collect 5 different images
images = []
for folder in os.listdir("dataset"):
    folder_path = os.path.join("dataset", folder)
    if os.path.isdir(folder_path):
        for fname in os.listdir(folder_path):
            if fname.lower().endswith((".jpg",".jpeg",".png")):
                images.append(os.path.join(folder_path, fname))
                break

# Use first 5 images found
test_images = images[:5]
print("Running stability test with " + str(len(test_images)) + " images...\n")

for i, image_path in enumerate(test_images):
    with open(image_path, "rb") as f:
        b64 = base64.b64encode(f.read()).decode("utf-8")

    data = json.dumps({"image": b64}).encode("utf-8")
    req  = urllib.request.Request(
        "http://127.0.0.1:5000/predict",
        data    = data,
        headers = {"Content-Type": "application/json"},
        method  = "POST"
    )

    start = time.time()
    with urllib.request.urlopen(req) as response:
        result = json.loads(response.read().decode("utf-8"))
    elapsed = round(time.time() - start, 2)

    print("Test " + str(i+1) + ":")
    print("  Image     : " + os.path.basename(image_path))
    print("  Disease   : " + result["disease"])
    print("  Confidence: " + str(result["confidence"]) + "%")
    print("  Time      : " + str(elapsed) + "s")
    print("  Heatmap   : " + str(len(result.get("heatmap",""))) + " chars")
    print()

print("Stability test complete! Flask is running stably.")