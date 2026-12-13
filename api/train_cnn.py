import os
import numpy as np
from tensorflow.keras.applications import MobileNetV2
from tensorflow.keras.models import Model
from tensorflow.keras.layers import GlobalAveragePooling2D, Dense, Dropout
from tensorflow.keras.callbacks import ModelCheckpoint, EarlyStopping
from tensorflow.keras.preprocessing.image import ImageDataGenerator

# CONFIG
DATASET_DIR = "dataset"
IMG_SIZE    = (224, 224)
BATCH_SIZE  = 32
EPOCHS      = 20
SEED        = 42
NUM_CLASSES = 5

CLASS_NAMES = [
    "Potato___Early_blight",
    "Potato___healthy",
    "Tomato_Early_blight",
    "Tomato_Late_blight",
    "Tomato_healthy"
]

# DATA GENERATORS
train_datagen = ImageDataGenerator(
    rescale           = 1.0 / 255,
    validation_split  = 0.30,
    horizontal_flip   = True,
    vertical_flip     = True,
    rotation_range    = 20,
    zoom_range        = 0.15,
    brightness_range  = [0.8, 1.2],
    width_shift_range = 0.10,
    height_shift_range= 0.10
)

val_datagen = ImageDataGenerator(
    rescale          = 1.0 / 255,
    validation_split = 0.30
)

train_generator = train_datagen.flow_from_directory(
    DATASET_DIR,
    target_size = IMG_SIZE,
    batch_size  = BATCH_SIZE,
    class_mode  = "categorical",
    subset      = "training",
    seed        = SEED,
    classes     = CLASS_NAMES
)

val_generator = val_datagen.flow_from_directory(
    DATASET_DIR,
    target_size = IMG_SIZE,
    batch_size  = BATCH_SIZE,
    class_mode  = "categorical",
    subset      = "validation",
    seed        = SEED,
    classes     = CLASS_NAMES
)

# BUILD MODEL
base = MobileNetV2(weights="imagenet", include_top=False, input_shape=(224,224,3))
base.trainable = False

x = GlobalAveragePooling2D()(base.output)
x = Dense(256, activation="relu")(x)
x = Dropout(0.4)(x)
out = Dense(NUM_CLASSES, activation="softmax")(x)

model = Model(base.input, out)
model.compile(
    optimizer = "adam",
    loss      = "categorical_crossentropy",
    metrics   = ["accuracy"]
)

model.summary()

# CALLBACKS
checkpoint = ModelCheckpoint(
    "model/plant_model.h5",
    monitor   = "val_accuracy",
    save_best_only= True,
    verbose   = 1
)

early_stop = EarlyStopping(
    monitor  = "val_accuracy",
    patience = 5,
    verbose  = 1
)

# TRAIN
print("\nStarting training...")
history = model.fit(
    train_generator,
    epochs          = EPOCHS,
    validation_data = val_generator,
    callbacks       = [checkpoint, early_stop]
)

# FINAL RESULT
val_acc = max(history.history["val_accuracy"])
print(f"\nBest Validation Accuracy: {val_acc * 100:.2f}%%")
print("Model saved to model/plant_model.h5")
