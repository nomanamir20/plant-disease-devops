FROM python:3.11-slim
WORKDIR /app
COPY requirements-docker.txt .
RUN pip install --no-cache-dir -r requirements-docker.txt
COPY app.py gradcam.py treatments.py models_accuracy.json ./
COPY model/plant_model.h5 model/plant_model.h5
EXPOSE 5000
CMD ["python", "app.py"]
