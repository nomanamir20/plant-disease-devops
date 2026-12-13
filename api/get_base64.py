import base64
import os
import json

# Find any image in dataset
image_path = None
for folder in os.listdir("dataset"):
    folder_path = os.path.join("dataset", folder)
    if os.path.isdir(folder_path):
        for fname in os.listdir(folder_path):
            if fname.lower().endswith((".jpg", ".jpeg", ".png")):
                image_path = os.path.join(folder_path, fname)
                break
    if image_path:
        break

print("Using image: " + image_path)

with open(image_path, "rb") as f:
    b64 = base64.b64encode(f.read()).decode("utf-8")

# Save to a JSON file for easy copy
payload = {"image": b64}
with open("test_payload.json", "w") as f:
    json.dump(payload, f)

print("test_payload.json created!")
print("Base64 length: " + str(len(b64)) + " characters")