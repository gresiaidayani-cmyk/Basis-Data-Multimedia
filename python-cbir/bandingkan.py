# bandingkan.py
import cv2
import numpy as np

def ekstrak_fitur(nama_file):
    gambar = cv2.imread(nama_file)
    if gambar is None:
        print("Gagal membaca", nama_file)
        exit()
    gambar = cv2.resize(gambar, (256, 256))
    hsv = cv2.cvtColor(gambar, cv2.COLOR_BGR2HSV)
    hist = cv2.calcHist([hsv], [0, 1, 2], None, [8, 8, 8], [0, 180, 0, 256, 0, 256])
    fitur = hist.flatten()
    return fitur / fitur.sum()

def cosine_similarity(a, b):
    return float(np.dot(a, b) / (np.linalg.norm(a) * np.linalg.norm(b)))

fitur1 = ekstrak_fitur("gambarsenja.jpg")
fitur2 = ekstrak_fitur("gambarsenja1.jpg")

skor = cosine_similarity(fitur1, fitur2)
print(f"Skor kemiripan gambarsenja vs gambarsenja1: {skor:.4f} ({skor * 100:.2f}%)")

skor_sama = cosine_similarity(fitur1, fitur1)
print(f"Skor kemiripan gambarsenja vs dirinya sendiri: {skor_sama:.4f}")