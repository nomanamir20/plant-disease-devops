import os
import numpy as np
from tensorflow.keras.preprocessing.image import ImageDataGenerator

# CONFIG
DATASET_DIR = "dataset"
IMG_SIZE    = (224, 224)
BATCH_SIZE  = 32
SEED        = 42

# CLASS NAMES - matching your exact folder names
CLASS_NAMES = [
    "Potato___Early_blight",
    "Potato___healthy",
    "Tomato_Early_blight",
    "Tomato_Late_blight",
    "Tomato_healthy"
]

# AUGMENTATION FOR TRAINING SET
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

# NO AUGMENTATION FOR VAL / TEST
test_datagen = ImageDataGenerator(
    rescale          = 1.0 / 255,
    validation_split = 0.30
)

# TRAINING GENERATOR (70%%)
train_generator = train_datagen.flow_from_directory(
    DATASET_DIR,
    target_size  = IMG_SIZE,
    batch_size   = BATCH_SIZE,
    class_mode   = "categorical",
    subset       = "training",
    seed         = SEED,
    classes      = CLASS_NAMES
)

# VALIDATION GENERATOR (15%%)
val_generator = test_datagen.flow_from_directory(
    DATASET_DIR,
    target_size  = IMG_SIZE,
    batch_size   = BATCH_SIZE,
    class_mode   = "categorical",
    subset       = "validation",
    seed         = SEED,
    classes      = CLASS_NAMES
)

# VERIFY
if __name__ == "__main__":
    print("Class indices:", train_generator.class_indices)
    print(f"Training samples   : {train_generator.samples}")
    print(f"Validation samples : {val_generator.samples}")
    print(f"Image size         : {IMG_SIZE}")
    print(f"Batch size         : {BATCH_SIZE}")
    print(f"Number of classes  : {train_generator.num_classes}")
