import base64
import numpy as np
import json
import cv2
import time
import time
from flask import Flask, request, jsonify, Response
from prometheus_client import Counter, Histogram, generate_latest, CONTENT_TYPE_LATEST, Response
from prometheus_client import Counter, Histogram, generate_latest, CONTENT_TYPE_LATEST
from flask_cors import CORS
from tensorflow.keras.models import load_model
from tensorflow.keras.layers import DepthwiseConv2D
from treatments import TREATMENTS
from gradcam import generate_gradcam

app = Flask(__name__)
CORS(app)

# ---- Prometheus metrics ----
REQS = Counter('plant_http_requests_total', 'HTTP requests', ['endpoint', 'status'])
LAT = Histogram('plant_request_seconds', 'Request latency', ['endpoint'])
PRED = Counter('plant_predictions_total', 'Predictions by disease', ['disease'])
REJECTED = Counter('plant_rejected_images_total', 'Rejected uploads', ['reason'])

@app.before_request
def _start_timer():
    request._t = time.time()

@app.after_request
def _record(resp):
    if request.path != '/metrics':
        LAT.labels(request.path).observe(time.time() - getattr(request, '_t', time.time()))
        REQS.labels(request.path, resp.status_code).inc()
    return resp

@app.route('/metrics')
def metrics():
    return Response(generate_latest(), mimetype=CONTENT_TYPE_LATEST)

# ---- Prometheus metrics ----
REQS = Counter('plant_http_requests_total', 'HTTP requests', ['endpoint', 'status'])
LAT = Histogram('plant_request_seconds', 'Request latency', ['endpoint'])
PRED = Counter('plant_predictions_total', 'Predictions by disease', ['disease'])
REJECTED = Counter('plant_rejected_images_total', 'Rejected uploads', ['reason'])

@app.before_request
def _start_timer():
    request._t = time.time()

@app.after_request
def _record(resp):
    if request.path != '/metrics':
        LAT.labels(request.path).observe(time.time() - getattr(request, '_t', time.time()))
        REQS.labels(request.path, resp.status_code).inc()
    return resp

@app.route('/metrics')
def metrics():
    return Response(generate_latest(), mimetype=CONTENT_TYPE_LATEST)


# Compatibility fix: old .h5 files store a 'groups' argument
# that newer Keras versions reject for DepthwiseConv2D
class FixedDepthwiseConv2D(DepthwiseConv2D):
    def __init__(self, **kwargs):
        kwargs.pop("groups", None)
        super().__init__(**kwargs)


# Load CNN model
print("Loading CNN model...")
model = load_model(
    "model/plant_model.h5",
    compile=False,
    custom_objects={"DepthwiseConv2D": FixedDepthwiseConv2D}
)
print("Model loaded!")

# Class names
CLASSES = [
    "Potato___Early_blight",
    "Potato___healthy",
    "Tomato_Early_blight",
    "Tomato_Late_blight",
    "Tomato_healthy"
]

# Load model accuracies
with open("models_accuracy.json", "r") as f:
    MODEL_ACCURACY = json.load(f)

def decode_base64_image(b64_string):
    img_data = base64.b64decode(b64_string)
    np_arr   = np.frombuffer(img_data, np.uint8)
    img      = cv2.imdecode(np_arr, cv2.IMREAD_COLOR)
    img      = cv2.cvtColor(img, cv2.COLOR_BGR2RGB)
    return img

def is_leaf_image(img):
    """
    Validate if image is a plant leaf using:
    1. Color channel dominance
    2. Color depth distribution
    3. Natural leaf color spectrum
    4. Block variance (organic texture)
    5. Brightness check
    """
    img_small = cv2.resize(img, (224, 224))
    img_hsv   = cv2.cvtColor(img_small, cv2.COLOR_RGB2HSV)
    total_pixels = 224 * 224

    r_channel = img_small[:,:,0].astype(float)
    g_channel = img_small[:,:,1].astype(float)
    b_channel = img_small[:,:,2].astype(float)

    # ?????? Check 1: Channel dominance ?????????????????????????????????????????????????????????????????????????????????
    avg_r = np.mean(r_channel)
    avg_g = np.mean(g_channel)
    avg_b = np.mean(b_channel)

    green_dominance = avg_g / (avg_r + avg_g + avg_b + 1e-5)
    red_dominance   = avg_r / (avg_r + avg_g + avg_b + 1e-5)
    blue_dominance  = avg_b / (avg_r + avg_g + avg_b + 1e-5)

    if red_dominance > 0.42 and green_dominance < 0.35:
        return False, "Image appears to be a red/orange object, not a leaf."

    if blue_dominance > 0.40 and green_dominance < 0.32:
        return False, "Image appears to be a blue object, not a leaf."

    # ?????? Check 2: Color depth distribution ????????????????????????????????????????????????????????????
    hue_channel = img_hsv[:,:,0].astype(float)
    sat_channel = img_hsv[:,:,1].astype(float)
    val_channel = img_hsv[:,:,2].astype(float)

    hue_std = np.std(hue_channel)
    sat_std = np.std(sat_channel)
    val_std = np.std(val_channel)

    color_depth = hue_std * 0.4 + sat_std * 0.3 + val_std * 0.3

    if color_depth < 18:
        return False, "Image has insufficient color depth variation."

    # ?????? Check 3: Natural leaf color spectrum ???????????????????????????????????????????????????
    green_mask = cv2.inRange(img_hsv,
        np.array([25, 15, 15]),
        np.array([95, 255, 255]))

    yellow_mask = cv2.inRange(img_hsv,
        np.array([15, 15, 15]),
        np.array([30, 255, 255]))

    brown_mask = cv2.inRange(img_hsv,
        np.array([5, 20, 15]),
        np.array([20, 200, 200]))

    dark_green_mask = cv2.inRange(img_hsv,
        np.array([35, 10, 10]),
        np.array([85, 255, 160]))

    leaf_pixels = (
        cv2.countNonZero(green_mask) +
        cv2.countNonZero(yellow_mask) +
        cv2.countNonZero(brown_mask) +
        cv2.countNonZero(dark_green_mask)
    )
    leaf_color_ratio = leaf_pixels / total_pixels

    if leaf_color_ratio < 0.18:
        return False, "Image does not contain enough natural leaf colors."

    # ?????? Check 4: Organic color variance ??????????????????????????????????????????????????????????????????
    block_size = 32
    variances  = []

    for i in range(0, 224, block_size):
        for j in range(0, 224, block_size):
            block = img_small[i:i+block_size, j:j+block_size]
            var   = np.var(block)
            variances.append(var)

    std_variance = np.std(variances)

    if std_variance < 200:
        return False, "Image lacks the natural texture variation of a leaf."

    # ?????? Check 5: Blank/Dark/Overexposed ??????????????????????????????????????????????????????????????????
    img_gray = cv2.cvtColor(img_small, cv2.COLOR_RGB2GRAY)
    mean_brightness = np.mean(img_gray)

    if mean_brightness < 15:
        return False, "Image is too dark to analyze."
    if mean_brightness > 245:
        return False, "Image is too bright/overexposed."

    return True, "Valid leaf image"

@app.route("/predict", methods=["POST"])
def predict():
    try:
        data = request.json["image"]
        img  = decode_base64_image(data)

        # ?????? Validate if image is a leaf ?????????????????????????????????????????????????????????????????????
        is_valid, reason = is_leaf_image(img)
        if not is_valid:
            REJECTED.labels('not_a_leaf').inc()
            REJECTED.labels('not_a_leaf').inc()
            return jsonify({
                "error"  : "not_a_leaf",
                "message": "???? Invalid image! " + reason +
                           " Please upload a clear photo of a "
                           "tomato or potato leaf."
            })

        # ?????? Run CNN prediction ????????????????????????????????????????????????????????????????????????????????????????????????
        img_r = cv2.resize(img, (224, 224)) / 255.0
        inp   = np.expand_dims(img_r, axis=0).astype(np.float32)

        preds   = model.predict(inp)[0]
        idx     = int(np.argmax(preds))
        disease = CLASSES[idx]
        conf    = round(float(preds[idx]) * 100, 1)

        # ?????? Confidence threshold ??????????????????????????????????????????????????????????????????????????????????????????
        if conf < 55.0:
            REJECTED.labels('low_confidence').inc()
            REJECTED.labels('low_confidence').inc()
            return jsonify({
                "error"     : "low_confidence",
                "confidence": conf,
                "message"   : "?????? Could not confidently identify. "
                              "Please upload a clearer leaf photo."
            })

        PRED.labels(disease).inc()
        PRED.labels(disease).inc()
        heatmap   = generate_gradcam(model, inp, idx)
        treatment = TREATMENTS.get(disease, "No treatment info available.")

        return jsonify({
            "disease"   : disease,
            "confidence": conf,
            "heatmap"   : heatmap,
            "treatment" : treatment
        })

    except Exception as e:
        return jsonify({"error": str(e)}), 500

@app.route("/compare", methods=["GET"])
def compare():
    return jsonify(MODEL_ACCURACY)

@app.route("/health", methods=["GET"])
def health():
    return jsonify({"status": "Flask API is running!"})

if __name__ == "__main__":
    print("Starting Flask API on port 5000...")
    app.run(host="0.0.0.0", port=5000, debug=False)

